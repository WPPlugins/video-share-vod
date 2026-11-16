/* Progressive tabs retain unsaved forms. All sections remain available without JS. */
(function () {
  'use strict';
  document.querySelectorAll('[data-vwvs-tabs]').forEach(function (root) {
    const nav = root.querySelector('.vwvs-workflow-tabs');
    if (!nav) return;
    const links = Array.from(nav.querySelectorAll('[data-vwvs-tab]'));
    const panels = links.map(link => root.querySelector('#vwvs-panel-' + link.dataset.vwvsTab));
    if (panels.some(panel => !panel)) return;
    nav.setAttribute('role', 'tablist');
    function select(index, focus) {
      links.forEach(function (link, n) {
        link.setAttribute('aria-selected', String(n === index));
        link.tabIndex = n === index ? 0 : -1;
        panels[n].hidden = n !== index;
      });
      if (focus) links[index].focus();
    }
    links.forEach(function (link, n) {
      link.id = 'vwvs-tab-' + link.dataset.vwvsTab;
      link.setAttribute('role', 'tab'); link.setAttribute('aria-controls', panels[n].id);
      panels[n].setAttribute('role', 'tabpanel'); panels[n].setAttribute('aria-labelledby', link.id);
      link.addEventListener('click', function (event) { event.preventDefault(); select(n, false); });
      link.addEventListener('keydown', function (event) {
        let next;
        if (event.key === 'ArrowRight') next = (n + 1) % links.length;
        if (event.key === 'ArrowLeft') next = (n + links.length - 1) % links.length;
        if (event.key === 'Home') next = 0;
        if (event.key === 'End') next = links.length - 1;
        if (next !== undefined) { event.preventDefault(); select(next, true); }
      });
    });
    const requested = location.hash.replace('#vwvs-panel-', '');
    const selected = links.findIndex(link => link.dataset.vwvsTab === requested);
    const initial = links.findIndex(link => link.dataset.vwvsTab === root.dataset.vwvsInitial);
    select(selected >= 0 ? selected : Math.max(0, initial), false);
  });
  document.querySelectorAll('.vwvs-recipe-choice input').forEach(input => {
    input.addEventListener('change', function () {
      document.querySelectorAll('.vwvs-recipe-choice').forEach(card => card.classList.toggle('is-selected', card.contains(input)));
    });
  });
  document.querySelectorAll('[data-vwvs-free-preset]').forEach(function (button) {
    button.hidden = false;
    button.addEventListener('click', function () {
      const input = button.closest('form').querySelector('[name="first"]');
      input.value = button.dataset.vwvsFreePreset;
      input.focus();
    });
  });
}());
