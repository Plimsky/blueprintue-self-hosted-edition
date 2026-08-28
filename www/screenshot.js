(function () {
    'use strict';

    var target = document.getElementById('blueprint-render-playground')
        || (document.getElementsByClassName('playground')[0] || null);
    var downloadBtn = document.getElementById('screenshot-download');
    var copyBtn = document.getElementById('screenshot-copy');
    var statusEl = document.getElementById('screenshot-status');

    if (!target || typeof html2canvas !== 'function') {
        return;
    }

    function setStatus(message) {
        if (!statusEl) {
            return;
        }
        statusEl.hidden = !message;
        statusEl.textContent = message || '';
    }

    function capture(done) {
        setStatus('Capturing…');
        html2canvas(target, {
            backgroundColor: '#1a1c1f',
            logging: false,
            scale: window.devicePixelRatio > 1 ? 2 : 1,
            useCORS: true
        }).then(done).catch(function () {
            setStatus('Could not capture the graph');
        });
    }

    function downloadCanvas(canvas) {
        var link = document.createElement('a');
        link.download = 'blueprint.png';
        link.href = canvas.toDataURL('image/png');
        link.click();
        setStatus('Downloaded PNG');
    }

    if (downloadBtn) {
        downloadBtn.addEventListener('click', function () {
            capture(downloadCanvas);
        });
    }

    if (copyBtn) {
        copyBtn.addEventListener('click', function () {
            var canCopy = window.isSecureContext
                && navigator.clipboard
                && typeof ClipboardItem === 'function';

            if (!canCopy) {
                capture(function (canvas) {
                    downloadCanvas(canvas);
                    setStatus('Copy needs HTTPS — downloaded PNG instead');
                });
                return;
            }

            capture(function (canvas) {
                canvas.toBlob(function (blob) {
                    if (!blob) {
                        downloadCanvas(canvas);
                        setStatus('Copy failed — downloaded PNG instead');
                        return;
                    }
                    navigator.clipboard.write([new ClipboardItem({ 'image/png': blob })]).then(function () {
                        setStatus('Copied image');
                    }).catch(function () {
                        downloadCanvas(canvas);
                        setStatus('Copy failed — downloaded PNG instead');
                    });
                }, 'image/png');
            });
        });
    }
})();
