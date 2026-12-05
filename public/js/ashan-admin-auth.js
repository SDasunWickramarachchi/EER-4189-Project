/*
 * Temporary sign-in for the FALLBACK admin layout only.
 * It provides the same window.adminAuth that the team's admin-guard.js provides
 * (fetch, json, token, logout), reading the same "admin_token" storage key.
 * Here the token is simply the ADMIN_API_KEY from .env, typed once into a box.
 */
(function () {
    'use strict';

    if (window.adminAuth) { return; } // the team's guard is already loaded

    var TOKEN_KEY = 'admin_token';

    function getToken() {
        try { return localStorage.getItem(TOKEN_KEY) || sessionStorage.getItem(TOKEN_KEY); } catch (e) { return null; }
    }
    function setToken(value) { try { localStorage.setItem(TOKEN_KEY, value); } catch (e) { /* ignore */ } }
    function clearToken() {
        try { localStorage.removeItem(TOKEN_KEY); } catch (e) { /* ignore */ }
        try { sessionStorage.removeItem(TOKEN_KEY); } catch (e) { /* ignore */ }
    }

    var dialog, input, errorBox;

    function askForKey(message) {
        dialog = dialog || document.getElementById('ashan-key-dialog');
        if (!dialog) { return; }
        input = document.getElementById('ashan-key-input');
        errorBox = document.getElementById('ashan-key-error');
        errorBox.hidden = !message;
        errorBox.textContent = message || '';
        input.value = '';
        if (!dialog.open) { dialog.showModal(); }
        input.focus();
    }

    function saveKey() {
        var value = input.value.trim();
        if (!value) { errorBox.textContent = 'Please paste the key.'; errorBox.hidden = false; return; }
        setToken(value);
        window.location.reload();
    }

    function adminFetch(url, options) {
        options = options || {};
        var token = getToken();
        if (!token) {
            askForKey();
            return Promise.reject(new Error('Not signed in'));
        }

        var headers = Object.assign({ 'Accept': 'application/json' }, options.headers || {});
        headers['Authorization'] = 'Bearer ' + token;

        var body = options.body;
        if (body && typeof body === 'object' && !(body instanceof FormData)) {
            body = JSON.stringify(body);
            headers['Content-Type'] = 'application/json';
        }

        return fetch(url, Object.assign({}, options, { headers: headers, body: body })).then(function (response) {
            if (response.status === 401) {
                clearToken();
                askForKey('That key was not accepted. Check ADMIN_API_KEY in .env (and run php artisan config:clear).');
                throw new Error('Not signed in');
            }
            return response;
        });
    }

    function adminJson(url, options) {
        return adminFetch(url, options).then(function (response) {
            return response.json().catch(function () { return {}; }).then(function (data) {
                if (!response.ok) {
                    var error = new Error(data.message || 'Request failed (' + response.status + ')');
                    error.status = response.status;
                    error.errors = data.errors || {};
                    throw error;
                }
                return data;
            });
        });
    }

    window.adminAuth = {
        token: getToken,
        fetch: adminFetch,
        json: adminJson,
        logout: function () { clearToken(); window.location.reload(); }
    };

    document.addEventListener('DOMContentLoaded', function () {
        var save = document.getElementById('ashan-key-save');
        var field = document.getElementById('ashan-key-input');
        var signout = document.getElementById('ashan-signout');
        if (save) { save.addEventListener('click', function () { input = field; errorBox = document.getElementById('ashan-key-error'); saveKey(); }); }
        if (field) { field.addEventListener('keydown', function (e) { if (e.key === 'Enter') { input = field; errorBox = document.getElementById('ashan-key-error'); saveKey(); } }); }
        if (signout) { signout.addEventListener('click', function () { window.adminAuth.logout(); }); }
        if (!getToken()) { askForKey(); }
    });
})();
