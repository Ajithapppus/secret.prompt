/* SECRET.AI - header Admin login panel */
(function () {
    'use strict';
    var modal = document.getElementById('adminLoginModal');
    if (!modal) return;

    var endpoint = modal.getAttribute('data-endpoint');
    var form = document.getElementById('adminLoginForm');
    var userEl = document.getElementById('adminUser');
    var passEl = document.getElementById('adminPass');
    var errEl = document.getElementById('adminLoginError');
    var submit = document.getElementById('adminLoginSubmit');
    var lastFocus = null;
    var csrf = '';
    var dashboard = null;

    function showError(msg) {
        errEl.textContent = msg;
        errEl.hidden = !msg;
    }

    function fetchStatus() {
        return fetch(endpoint, { credentials: 'same-origin', cache: 'no-store' })
            .then(function (r) { return r.json(); })
            .then(function (d) { csrf = d.csrf || ''; dashboard = d.dashboard || null; return d; });
    }

    function open() {
        lastFocus = document.activeElement;
        // Already signed in? Go straight to the dashboard.
        fetchStatus().then(function (d) {
            if (d.loggedIn && d.dashboard) { window.location.href = d.dashboard; }
        }).catch(function () {});
        showError('');
        modal.hidden = false;
        document.body.classList.add('admin-modal-open');
        setTimeout(function () { userEl.focus(); }, 30);
    }

    function close() {
        modal.hidden = true;
        document.body.classList.remove('admin-modal-open');
        passEl.value = '';
        if (lastFocus && lastFocus.focus) lastFocus.focus();
    }

    document.addEventListener('click', function (e) {
        var t = e.target.closest ? e.target.closest('#adminLoginBtn, .js-admin-open') : null;
        if (t) {
            e.preventDefault();
            var nav = document.getElementById('mainNav');
            if (nav) nav.classList.remove('open');
            open();
        }
    });
    document.getElementById('adminLoginClose').addEventListener('click', close);
    modal.addEventListener('mousedown', function (e) { if (e.target === modal) close(); });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !modal.hidden) close();
    });

    var toggle = document.getElementById('adminPwToggle');
    toggle.addEventListener('click', function () {
        var show = passEl.type === 'password';
        passEl.type = show ? 'text' : 'password';
        toggle.textContent = show ? 'Hide' : 'Show';
    });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        showError('');
        if (!userEl.value.trim() || !passEl.value) {
            showError('Please enter both username and password.');
            return;
        }
        submit.disabled = true;
        submit.textContent = 'Signing in...';

        var send = function () {
            var body = new URLSearchParams();
            body.set('username', userEl.value.trim());
            body.set('password', passEl.value);
            body.set('csrf_token', csrf);
            return fetch(endpoint, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: body.toString()
            }).then(function (r) { return r.json(); });
        };

        (csrf ? Promise.resolve() : fetchStatus())
            .then(send)
            .then(function (d) {
                if (d.ok) {
                    window.location.href = d.redirect;
                    return;
                }
                if (d.refresh) { csrf = ''; }
                showError(d.error || 'Login failed.');
                submit.disabled = false;
                submit.textContent = 'Sign In';
            })
            .catch(function () {
                showError('Could not reach the server. Please try again.');
                submit.disabled = false;
                submit.textContent = 'Sign In';
            });
    });
})();
