(function () {
    'use strict';
    document.querySelectorAll('[data-vwvs-player]').forEach(function (root) {
        var cfg;
        try { cfg = JSON.parse(root.dataset.vwvsPlayer); } catch (_) { return; }
        var video = root.querySelector('video'), sent = false, accumulated = 0, previous = null, pending = false;
        if (!video || !cfg) return;
        video.addEventListener('timeupdate', function () {
            var now = performance.now();
            if (previous !== null && !video.paused && !video.seeking && !document.hidden) accumulated += Math.min((now - previous) / 1000, 1);
            previous = now;
            if (sent || pending || accumulated < Number(cfg.threshold || 15) || video.currentTime < Number(cfg.threshold || 15)) return;
            pending = true;
            var body = new URLSearchParams(Object.assign({}, cfg, {action: 'vwvs_library', op: 'play', position: video.currentTime.toFixed(3)}));
            body.delete('url');
            body.delete('threshold');
            fetch(cfg.url, {method: 'POST', credentials: 'same-origin', body: body, cache: 'no-store'})
                .then(function (r) { return r.json(); }).then(function (r) { sent = true; root.dataset.vwvsHistorySaved = r.success ? '1' : '0'; })
                .catch(function () { sent = true; root.dataset.vwvsHistorySaved = '0'; })
                .finally(function () { pending = false; });
        });
        video.addEventListener('pause', function () { previous = null; });
        document.addEventListener('visibilitychange', function () { previous = null; });
        window.addEventListener('pagehide', function () { sent = true; });
    });
}());
