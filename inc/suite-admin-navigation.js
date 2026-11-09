/* Keep server-rendered context beside its settings, above the WordPress footer. */
(function () {
    'use strict';
    function placeHelp() {
        var help = document.getElementById('vw-suite-help');
        var content = document.getElementById('wpbody-content');
        if (help && content && help.parentElement !== content) { content.appendChild(help); }
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', placeHelp, {once: true}); }
    else { placeHelp(); }
}());
