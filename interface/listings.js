/* Local progressive enhancement for listing geometry and explicitly rendered preview clips. */
(function () {
    'use strict';
    const active = new Map();
    function mount() {
        active.forEach((state, root) => { if (!root.isConnected) { state.observer?.disconnect(); cancelAnimationFrame(state.frame); root.querySelectorAll('video').forEach(video => video.pause()); active.delete(root); } });
        document.querySelectorAll('[data-vwvs-listing]').forEach(root => {
            if (active.has(root)) { return; }
            const state = {observer:null, frame:0}; active.set(root,state);
            function layout() {
                if (!root.classList.contains('vwvs-layout-justified')) { return; }
                const width = root.clientWidth, gap = 4, target = 180;
                if (width < 1) { return; }
                const cards = [...root.querySelectorAll('.videowhisperVideo')];
                for (let start = 0; start < cards.length;) {
                    const row = []; let sum = 0;
                    while (start + row.length < cards.length && row.length < 8) {
                        const card = cards[start + row.length], ratio = Math.max(.25, Math.min(4, Number(card.dataset.vwvsRatio) || 16 / 9));
                        row.push({card,ratio}); sum += ratio;
                        if (sum * target + gap * (row.length - 1) >= width) { break; }
                    }
                    let height = Math.max(1, width - gap * (row.length - 1)) / sum;
                    if (start + row.length === cards.length) { height = Math.min(target,height); }
                    row.forEach(({card,ratio}) => { card.style.flex = '0 0 ' + height * ratio + 'px'; card.style.height = height + 'px'; });
                    start += row.length;
                }
            }
            const schedule = () => { cancelAnimationFrame(state.frame); state.frame = requestAnimationFrame(layout); };
            if (typeof ResizeObserver === 'function') { state.observer = new ResizeObserver(schedule); state.observer.observe(root); }
            schedule();
            root.addEventListener('pointerover', event => {
                if (navigator.connection?.saveData || !matchMedia('(hover:hover) and (pointer:fine)').matches || matchMedia('(prefers-reduced-motion:reduce)').matches) { return; }
                const card = event.target.closest('.videowhisperVideo');
                if (!card || !root.contains(card) || card.contains(event.relatedTarget)) { return; }
                const video = card.querySelector('video.videowhisperPreviewVideo');
                if (video) { video.muted = true; video.play()?.catch(() => {}); }
            });
            root.addEventListener('pointerout', event => {
                const card = event.target.closest('.videowhisperVideo');
                if (!card || card.contains(event.relatedTarget)) { return; }
                const video = card.querySelector('video.videowhisperPreviewVideo'); if (video) { video.pause(); }
            });
        });
    }
    document.addEventListener('vwvs:listings',mount);
    document.addEventListener('visibilitychange',() => { if (document.hidden) { document.querySelectorAll('[data-vwvs-listing] video').forEach(video => video.pause()); } });
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded',mount); } else { mount(); }
})();
