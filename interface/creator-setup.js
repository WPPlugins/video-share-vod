/* Presets change visible fields only. Preview and saving are explicit native forms. */
(function () {
    'use strict';
    function mount() {
        const form = document.getElementById('vwvsCreatorSetup');
        if (!form) { return; }
        form.addEventListener('click', event => {
            const button = event.target.closest('[data-vwvs-preset]');
            if (!button || !form.contains(button)) { return; }
            form.elements['vwvs_creator[creatorPublishMode]'].value = 'review';
            form.elements['vwvs_creator[catalogLayout]'].value = button.dataset.layout;
            form.elements['vwvs_creator[showLayoutSelector]'].value = button.dataset.selector;
        });
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', mount); } else { mount(); }
})();
