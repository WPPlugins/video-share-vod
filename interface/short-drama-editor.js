/* The picker edits the unsaved order only. The native POST rechecks every episode. */
(function () {
  'use strict';
  document.querySelectorAll('[data-vwvs-picker]').forEach(function (root) {
    let config;
    try { config = JSON.parse(root.dataset.vwvsPicker); } catch (_) { return; }
    const labels = Object.assign({add: 'Add episode', added: 'Selected', up: 'Move up', down: 'Move down', remove: 'Remove episode', empty: 'No matching editable videos on this page.', limit: 'Choose up to 200 episodes.', failed: 'Search could not be loaded. Your selected episode order is retained. Try again or reload after saving.', previous: 'Previous results', more: 'More results', required: 'Choose at least one episode before saving.', season: 'Start a season here (optional title)'}, config.labels || {});
    const list = root.querySelector('.vwvs-drama-selection');
    const input = root.querySelector('textarea[name="episodes"]');
    const form = root.querySelector('.vwvs-drama-search');
    const results = root.querySelector('.vwvs-drama-results');
    const pages = root.querySelector('.vwvs-drama-result-pages');
    const feedback = root.querySelector('.vwvs-drama-editor-feedback');
    let sequence = 0;
    let controller;
    const titles = new Map();
    const posters = new Map();
    function thumb(url) {
      const wrapper = document.createElement('span'); wrapper.className = 'vwvs-drama-thumb';
      try {
        const safe = new URL(url);
        if (!['http:', 'https:'].includes(safe.protocol)) throw new Error('poster');
        const image = document.createElement('img'); image.src = safe.href; image.alt = ''; image.loading = 'lazy'; wrapper.append(image);
      } catch (_) { const icon = document.createElement('i'); icon.className = 'film icon'; icon.setAttribute('aria-hidden', 'true'); wrapper.append(icon); }
      return wrapper;
    }
    const selected = () => Array.from(list.children).map(li => li.dataset.episodeId);
    const message = text => { feedback.textContent = text; };
    function refresh() {
      input.value = selected().join(',');
      Array.from(list.children).forEach(function (li, index) {
        li.querySelector('[data-order="up"]').disabled = index === 0;
        li.querySelector('[data-order="down"]').disabled = index === list.children.length - 1;
      });
      root.querySelectorAll('[data-add-id]').forEach(function (button) {
        button.hidden = false;
        button.disabled = selected().includes(button.dataset.addId);
        button.textContent = button.disabled ? labels.added : labels.add;
      });
    }
    function row(id, title) {
      const li = document.createElement('li'); li.dataset.episodeId = String(id);
      li.append(thumb(posters.get(String(id))));
      const span = document.createElement('span'); span.className = 'vwvs-drama-episode-title'; span.textContent = title; li.append(span);
      const buttons = document.createElement('div'); buttons.className = 'vwvs-drama-order-buttons';
      ['up', 'down', 'remove'].forEach(function (action) {
        const button = document.createElement('button'); button.type = 'button'; button.className = 'button'; button.dataset.order = action; button.textContent = labels[action]; buttons.append(button);
      });
      li.append(buttons);
      const label = document.createElement('label'); label.className = 'vwvs-drama-season-label'; label.append(document.createTextNode(labels.season + ' '));
      const heading = document.createElement('input'); heading.type = 'text'; heading.name = 'season_titles[' + id + ']'; heading.maxLength = 80; label.append(heading); li.append(label); return li;
    }
    list.querySelectorAll('li').forEach(function (li) {
      titles.set(li.dataset.episodeId, li.querySelector('.vwvs-drama-episode-title').textContent);
      const image = li.querySelector('.vwvs-drama-thumb img'); if (image) posters.set(li.dataset.episodeId, image.src);
      li.querySelector('.vwvs-drama-order-buttons').hidden = false;
    });
    root.querySelectorAll('[data-add-id]').forEach(function (button) { titles.set(button.dataset.addId, button.dataset.addTitle); const image = button.closest('li').querySelector('.vwvs-drama-thumb img'); if (image) posters.set(button.dataset.addId, image.src); });
    input.required = false;
    refresh();
    root.addEventListener('click', function (event) {
      const add = event.target.closest('[data-add-id]');
      if (add && root.contains(add)) {
        const id = add.dataset.addId;
        if (!/^[1-9][0-9]{0,9}$/.test(id) || selected().includes(id)) return;
        if (selected().length >= 200) { message(labels.limit); return; }
        titles.set(id, add.dataset.addTitle);
        list.append(row(id, add.dataset.addTitle)); refresh(); message('');
        list.lastElementChild.querySelector('[data-order="remove"]').focus();
      }
      const button = event.target.closest('[data-order]');
      if (!button || !list.contains(button)) return;
      const li = button.closest('li'); const direction = button.dataset.order;
      let focus = li;
      if (direction === 'up' && li.previousElementSibling) list.insertBefore(li, li.previousElementSibling);
      if (direction === 'down' && li.nextElementSibling) list.insertBefore(li.nextElementSibling, li);
      if (direction === 'remove') { focus = li.nextElementSibling || li.previousElementSibling; li.remove(); }
      refresh();
      if (focus) focus.querySelector('[data-order="remove"]').focus(); else input.closest('details').querySelector('summary').focus();
    });
    input.addEventListener('change', function () {
      const ids = input.value.split(',').map(s => s.trim());
      if (!ids.length || ids.length > 200 || ids.some(id => !/^[1-9][0-9]{0,9}$/.test(id)) || new Set(ids).size !== ids.length) return;
      const headings = new Map(Array.from(list.children).map(li => [li.dataset.episodeId, li.querySelector('.vwvs-drama-season-label input').value]));
      list.replaceChildren(...ids.map(id => { const li = row(id, titles.get(id) || id); li.querySelector('.vwvs-drama-season-label input').value = headings.get(id) || ''; return li; })); refresh();
    });
    root.querySelector('.vwvs-drama-save').addEventListener('submit', function (event) {
      if (!input.value.trim()) { event.preventDefault(); message(labels.required); form.querySelector('input[name="episode_search"]').focus(); }
    });
    async function search(page) {
      if (controller) controller.abort(); controller = new AbortController();
      const current = ++sequence; const query = form.querySelector('[name="episode_search"]').value;
      const data = new URLSearchParams({action: 'vwvs_drama_picker', nonce: config.nonce, series: String(config.series), page: String(page), search: query});
      form.setAttribute('aria-busy', 'true'); message('');
      try {
        const response = await fetch(config.url, {method: 'POST', credentials: 'same-origin', body: data, signal: controller.signal});
        const json = await response.json();
        if (current !== sequence) return;
        if (!response.ok || !json.success || !Array.isArray(json.data.items)) throw new Error('search');
        results.replaceChildren(); pages.replaceChildren();
        json.data.items.forEach(function (item) {
          const li = document.createElement('li'); const span = document.createElement('span'); span.textContent = item.title;
          const small = document.createElement('small'); small.textContent = String(item.id) + ' · ' + item.status; span.append(small);
          const add = document.createElement('button'); add.type = 'button'; add.className = 'button vwvs-drama-add'; add.dataset.addId = String(item.id); add.dataset.addTitle = item.title;
          titles.set(String(item.id), item.title); posters.set(String(item.id), item.poster || ''); li.append(thumb(item.poster), span, add); results.append(li);
        });
        if (!json.data.items.length) { const li = document.createElement('li'); li.textContent = labels.empty; results.append(li); }
        [[page > 1, page - 1, labels.previous], [json.data.has_more, page + 1, labels.more]].forEach(function ([show, number, label]) {
          if (!show) return; const button = document.createElement('button'); button.type = 'button'; button.className = 'button'; button.dataset.resultPage = String(number); button.textContent = label; pages.append(button);
        });
        refresh();
      } catch (error) { if (current === sequence && error.name !== 'AbortError') message(labels.failed); }
      finally { if (current === sequence) form.removeAttribute('aria-busy'); }
    }
    form.addEventListener('submit', function (event) { event.preventDefault(); search(1); });
    pages.addEventListener('click', function (event) { const button = event.target.closest('[data-result-page]'); if (button) { event.preventDefault(); search(Number(button.dataset.resultPage)); } });
    window.addEventListener('pagehide', function () { sequence++; if (controller) controller.abort(); });
  });
}());
