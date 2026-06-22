<title>PRISM</title>
<link rel="icon" type="image/svg+xml" href="images/prism-logo.svg">
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<?php
// CSRF token for same-origin fetch/XHR requests. Only emitted when a session is
// already active (these pages start one before output); never starts a session
// here, which would fail after headers are sent.
if (session_status() === PHP_SESSION_ACTIVE) {
    require_once __DIR__ . '/../csrf_helper.php';
    echo '<meta name="csrf-token" content="' . htmlspecialchars(generateCsrfToken()) . '">' . "\n";
}
?>
<link rel="stylesheet" href="css/main.css">
<script>
// Auto-attach the CSRF token to all same-origin fetch/XHR state-changing
// requests, so JSON and FormData endpoints are protected without editing each
// call site. Runs before deferred scripts, so the patch is in place first.
(function () {
    var meta = document.querySelector('meta[name="csrf-token"]');
    if (!meta) return;
    var token = meta.getAttribute('content');
    var SAFE = /^(GET|HEAD|OPTIONS|TRACE)$/i;

    // True only for genuinely same-origin targets. Relative URLs resolve against
    // the current page; absolute and protocol-relative URLs are compared by
    // origin, so the token is never attached to a cross-origin request.
    function sameOrigin(url) {
        try {
            return new URL(url, window.location.href).origin === window.location.origin;
        } catch (e) {
            return false;
        }
    }

    var origFetch = window.fetch;
    if (origFetch) {
        window.fetch = function (input, init) {
            init = init || {};
            var url = (typeof input === 'string') ? input : (input && input.url) || '';
            var method = (init.method || (input && input.method) || 'GET');
            if (!SAFE.test(method) && sameOrigin(url)) {
                var headers = new Headers(init.headers || (input && input.headers) || {});
                if (!headers.has('X-CSRF-Token')) headers.set('X-CSRF-Token', token);
                init.headers = headers;
            }
            return origFetch.call(this, input, init);
        };
    }

    var origOpen = XMLHttpRequest.prototype.open;
    var origSend = XMLHttpRequest.prototype.send;
    XMLHttpRequest.prototype.open = function (method, url) {
        this._csrfAttach = !SAFE.test(method || 'GET') && sameOrigin(url || '');
        return origOpen.apply(this, arguments);
    };
    XMLHttpRequest.prototype.send = function () {
        if (this._csrfAttach) {
            try { this.setRequestHeader('X-CSRF-Token', token); } catch (e) {}
        }
        return origSend.apply(this, arguments);
    };
})();
</script>
<script defer src="js/main.js"></script>