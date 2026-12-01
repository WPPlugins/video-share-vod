/* Native links remain the navigation and access boundary. No next-episode preloading. */
(function () {
  'use strict';
  const labels = Object.assign({failed: 'Progress could not be saved. Reload the page to check your sign-in and access.', remembered: 'Watch progress is remembered on your account.', cleared: 'Watch progress is cleared and remembering is off.', reset: 'This series starts from the beginning.', resume: 'Resume at %1$s', saved: 'Your place is saved.', enable: 'Remember my watch progress', disable: 'Stop remembering and clear progress', showEpisodes: 'Show episodes', hideEpisodes: 'Hide episodes', autoplayBlocked: 'Press play to continue watching.'}, window.vwvsDramaLabels || {});
  const interactive = 'a,button,input,select,textarea,[role="slider"],.vjs-control-bar,.vjs-big-play-button,.mejs-controls';
  document.querySelectorAll('.vwvs-drama[data-vwvs-series]').forEach(function (root) {
    const stage = root.querySelector('.vwvs-drama-stage');
    const controls = root.querySelector('[data-vwvs-progress]');
    const frame = root.querySelector('.vwvs-drama-player');
    const panel = root.querySelector('[data-vwvs-episodes]');
    const toggle = root.querySelector('[data-vwvs-episodes-toggle]');
    const playbackControls = root.querySelector('[data-vwvs-playback-controls]');
    const autoplay = root.querySelector('[data-vwvs-autoplay]');
    const autoplayFeedback = root.querySelector('[data-vwvs-autoplay-feedback]');
    const preferenceKey = 'vwvs.autoplay.' + root.dataset.vwvsSeries;
    const handoffKey = preferenceKey + '.next';
    const next = () => root.querySelector('[data-vwvs-next]');
    const previous = () => root.querySelector('[data-vwvs-previous]');
    let video, state, config;
    let chain = Promise.resolve();
    let alive = true, suppress = false, navigating = false;
    let lastSaved = 0, pointer;
    let panelTimer, manualPanel = false, autoPlayArrival = false;
    const expectedSources = new WeakMap();
    const started = new WeakSet();
    const feedback = controls && controls.querySelector('.vwvs-drama-progress-feedback');
    const resume = controls && controls.querySelector('.vwvs-drama-resume');
    try { config = controls && JSON.parse(controls.dataset.vwvsProgress); } catch (_) { config = null; }
    const tell = message => { if (feedback) feedback.textContent = message; };
    function fullMedia() {
      if (!video || video.closest('.vjs-ad-playing,.vjs-ad-loading,.vjs-ad-content-resuming')) return false;
      const wrap = video.closest('.video-js');
      const player = wrap && window.videojs && window.videojs.getPlayer(wrap.id);
      if (player && player.ads && player.ads.isInAdMode && player.ads.isInAdMode()) return false;
      let source = video.currentSrc;
      if (source.startsWith('blob:') && player) source = (player.currentSource() || {}).src || '';
      try { return expectedSources.get(video).has(new URL(source, location.href).href); } catch (_) { return false; }
    }
    function showPanel(open) {
      if (!panel || !toggle) return;
      panel.hidden = !open;
      root.classList.toggle('vwvs-episodes-hidden', !open);
      toggle.setAttribute('aria-expanded', String(open));
      toggle.textContent = open ? labels.hideEpisodes : labels.showEpisodes;
    }
    function resumeAutoplay(current) {
      if (!autoPlayArrival) return;
      autoPlayArrival = false;
      current.play().catch(() => { if (autoplayFeedback) autoplayFeedback.textContent = labels.autoplayBlocked; });
    }
    if (playbackControls && toggle && panel) {
      playbackControls.hidden = false;
      toggle.addEventListener('click', () => {
        manualPanel = !!video && !video.paused;
        clearTimeout(panelTimer);
        showPanel(panel.hidden);
      });
    }
    if (autoplay) {
      try {
        autoplay.checked = sessionStorage.getItem(preferenceKey) === '1';
        const handoff = JSON.parse(sessionStorage.getItem(handoffKey) || 'null');
        sessionStorage.removeItem(handoffKey);
        autoPlayArrival = autoplay.checked && handoff && handoff.url === location.href && Date.now() - handoff.time < 30000;
      } catch (_) {}
      autoplay.addEventListener('change', () => {
        try { sessionStorage.setItem(preferenceKey, autoplay.checked ? '1' : '0'); } catch (_) {}
      });
    }
    function paint() {
      if (!controls || !state) return;
      controls.querySelectorAll('input[name="generation"]').forEach(input => { input.value = state.generation; });
      const form = controls.querySelector('[data-progress-op="preference"]');
      form.querySelector('input[name="enabled"]').value = state.enabled ? '0' : '1';
      form.querySelector('button').textContent = state.enabled ? labels.disable : labels.enable;
      controls.querySelector('[data-progress-op="reset"]').hidden = !state.enabled;
      const p = state.progress;
      resume.hidden = !(state.enabled && p && !p.completed && p.position >= 1 && video);
      if (!resume.hidden) {
        const seconds = Math.floor(p.position); const time = Math.floor(seconds / 60) + ':' + String(seconds % 60).padStart(2, '0');
        resume.textContent = labels.resume.replace('%1$s', time);
      }
    }
    function enqueue(op, values, keepalive) {
      const work = chain.then(async function () {
        if (!alive || !config || (op !== 'state' && !state)) return null;
        const data = new URLSearchParams({action: 'vwvs_drama_progress', op, nonce: config.nonce, series: root.dataset.vwvsSeries, episode: root.dataset.vwvsEpisode});
        if (op !== 'state') data.set('generation', state.generation);
        Object.entries(values || {}).forEach(([key, value]) => data.set(key, String(value)));
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 8000);
        let response, json;
        try {
          response = await fetch(config.url, {method: 'POST', credentials: 'same-origin', body: data, keepalive: !!keepalive, signal: controller.signal});
          json = await response.json();
        } finally { clearTimeout(timeout); }
        if (!alive) return null;
        if (!response.ok || !json.success || json.data.actor_id !== config.actor || json.data.site_id !== config.site) throw new Error('identity-or-access');
        state = json.data; paint(); return state;
      });
      chain = work.catch(function () {
        if (!alive) return;
        state = null; tell(labels.failed); if (resume) resume.hidden = true;
        if (controls) controls.querySelectorAll('button').forEach(button => { button.disabled = true; });
      });
      return chain;
    }
    function saveProgress(force, ended) {
      if (!alive || suppress || !state || !state.enabled || !state.media || !fullMedia() || !started.has(video) || (!force && (video.paused || Date.now() - lastSaved < 10000))) return Promise.resolve();
      const position = ended ? state.media.duration : Math.min(state.media.duration, Math.max(0, video.currentTime));
      if (!Number.isFinite(position)) return Promise.resolve();
      lastSaved = Date.now();
      return enqueue('progress', {position: position.toFixed(2), media_key: state.media.key}, true).then(function (saved) { if (saved && alive) tell(labels.saved); });
    }
    function bind() {
      const current = frame && frame.querySelector('video');
      if (!current || current === video) return;
      video = current; video.setAttribute('playsinline', ''); video.style.objectFit = 'contain';
      const sources = Array.from(video.querySelectorAll('source[src]')).map(source => source.src);
      if (video.getAttribute('src')) sources.push(video.src);
      expectedSources.set(video, new Set(sources.map(source => new URL(source, location.href).href)));
      current.addEventListener('play', () => { if (!suppress && video === current) started.add(current); });
      current.addEventListener('playing', () => {
        if (video !== current || !fullMedia()) return;
        if (autoplayFeedback) autoplayFeedback.textContent = '';
        clearTimeout(panelTimer);
        panelTimer = setTimeout(() => {
          if (panel && !manualPanel && video === current && !current.paused && fullMedia() && !panel.contains(document.activeElement)) showPanel(false);
        }, 4000);
      });
      current.addEventListener('loadedmetadata', () => {
        if (video === current && fullMedia() && current.videoWidth && current.videoHeight) {
          frame.style.setProperty('--vwvs-video-ratio', String(Math.min(5, Math.max(0.2, current.videoWidth / current.videoHeight))));
        }
        paint();
      });
      current.addEventListener('timeupdate', () => { if (video === current) saveProgress(false, false); });
      current.addEventListener('pause', () => {
        if (video !== current || !fullMedia()) return;
        clearTimeout(panelTimer); manualPanel = false; showPanel(true);
        if (!current.ended) saveProgress(true, false);
      });
      current.addEventListener('ended', () => {
        if (video !== current || !fullMedia()) return;
        clearTimeout(panelTimer); manualPanel = false; showPanel(true);
        const link = next();
        if (autoplay && autoplay.checked && link && link.hasAttribute('data-vwvs-next-playable')) navigate(link, true);
        else saveProgress(true, true);
      });
      paint();
      resumeAutoplay(current);
    }
    bind();
    const observer = new MutationObserver(bind);
    if (frame) observer.observe(frame, {childList: true, subtree: true});
    if (config) {
      enqueue('state').then(function (s) { if (s) tell(s.enabled ? labels.remembered : ''); });
      controls.querySelectorAll('form[data-progress-op]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
          event.preventDefault(); if (!state) { tell(labels.failed); return; }
          const op = form.dataset.progressOp, enabled = !state.enabled;
          suppress = true;
          if (op === 'reset' && video) { video.pause(); video.currentTime = 0; started.delete(video); }
          controls.querySelectorAll('button').forEach(button => { button.disabled = true; });
          enqueue(op, op === 'preference' ? {enabled: enabled ? '1' : '0'} : {}).then(function (s) {
            if (!alive) return;
            suppress = false;
            if (s) { controls.querySelectorAll('button').forEach(button => { button.disabled = false; }); tell(op === 'reset' ? labels.reset : (s.enabled ? labels.remembered : labels.cleared)); }
          });
        });
      });
      resume.addEventListener('click', function () {
        if (state && state.progress && !state.progress.completed && fullMedia() && Number.isFinite(video.duration)) {
          video.currentTime = Math.min(state.progress.position, Math.max(0, video.duration - 0.1)); resume.hidden = true;
        }
      });
    }
    async function navigate(link, playNext = false) {
      if (!link || navigating) return;
      const target = new URL(link.href, location.href); if (target.origin !== location.origin) return;
      navigating = true;
      if (playNext) {
        try { sessionStorage.setItem(handoffKey, JSON.stringify({url: target.href, time: Date.now()})); } catch (_) {}
      }
      await Promise.race([saveProgress(true, playNext), new Promise(resolve => setTimeout(resolve, 750))]);
      if (alive) location.assign(target.href);
    }
    root.querySelectorAll('.vwvs-drama-step').forEach(function (link) {
      link.addEventListener('click', function (event) { if (event.button === 0 && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey) { event.preventDefault(); navigate(link); } });
    });
    if (stage) {
      stage.addEventListener('pointerdown', function (event) {
        if (!event.isPrimary || !['touch', 'pen'].includes(event.pointerType)) { pointer = null; return; }
        if (event.target.closest(interactive)) return;
        if (event.target.tagName === 'VIDEO' && event.target.controls && event.clientY > event.target.getBoundingClientRect().bottom - 64) return;
        pointer = {id: event.pointerId, x: event.clientX, y: event.clientY, time: performance.now()};
      });
      stage.addEventListener('pointercancel', () => { pointer = null; });
      stage.addEventListener('pointerup', function (event) {
        const start = pointer; pointer = null;
        if (!start || start.id !== event.pointerId || !event.isPrimary) return;
        const dx = event.clientX - start.x, dy = event.clientY - start.y;
        if (Math.abs(dx) >= 60 && Math.abs(dx) > Math.abs(dy) * 1.5 && performance.now() - start.time < 900) navigate(dx < 0 ? next() : previous());
      });
      stage.querySelector('.vwvs-drama-swipe').addEventListener('keydown', function (event) {
        if (event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;
        if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') { event.preventDefault(); navigate(event.key === 'ArrowRight' ? next() : previous()); }
      });
    }
    window.addEventListener('pagehide', function () {
      // Best-effort final report. It keeps the old generation, so reset/erasure still wins.
      if (config && !suppress && state && state.enabled && state.media && fullMedia() && started.has(video) && Number.isFinite(video.currentTime)) {
        const data = new URLSearchParams({action: 'vwvs_drama_progress', op: 'progress', nonce: config.nonce, series: root.dataset.vwvsSeries, episode: root.dataset.vwvsEpisode, generation: state.generation, media_key: state.media.key, position: Math.min(state.media.duration, Math.max(0, video.currentTime)).toFixed(2)});
        fetch(config.url, {method: 'POST', credentials: 'same-origin', body: data, keepalive: true}).catch(() => {});
      }
      clearTimeout(panelTimer); alive = false; pointer = null; observer.disconnect();
    });
    window.addEventListener('pageshow', function (event) { if (event.persisted) location.reload(); });
  });
}());
