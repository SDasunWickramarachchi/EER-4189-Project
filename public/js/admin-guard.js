(function () {
    'use strict';

    var HINT_KEY = 'admin_signed_in';
    var LOGIN_URL = '/admin/login';

    function hasHint() {
        try {
            return !!(localStorage.getItem(HINT_KEY) || sessionStorage.getItem(HINT_KEY));
        } catch (e) {
            return false;
        }
    }

    function goToLogin() {
        var here = window.location.pathname + window.location.search;
        window.location.replace(LOGIN_URL + '?next=' + encodeURIComponent(here));
    }

    if (!hasHint()) {
        document.documentElement.style.display = 'none';
        goToLogin();
        return;
    }

    var firebaseReady = import('/js/admin-firebase.js');

    var ready = firebaseReady.then(function (fb) {
        return fb.currentUser().then(function (user) {
            if (!user) {
                fb.clearHint();
                goToLogin();
                throw new Error('Not signed in');
            }
            return user;
        });
    });
    ready.catch(function () {});

    window.addEventListener('pageshow', function (event) {
        if (event.persisted && !hasHint()) {
            goToLogin();
        }
    });

    function getToken() {
        return firebaseReady.then(function (fb) { return fb.idToken(); });
    }

    function adminFetch(url, options) {
        options = options || {};

        return ready.then(getToken).then(function (token) {
            if (!token) {
                goToLogin();
                throw new Error('Not signed in');
            }

            var headers = Object.assign({ 'Accept': 'application/json' }, options.headers || {});
            headers['Authorization'] = 'Bearer ' + token;

            var body = options.body;
            var isPlainObject = body && typeof body === 'object' && !(body instanceof FormData);
            if (isPlainObject) {
                body = JSON.stringify(body);
                headers['Content-Type'] = 'application/json';
            }

            return fetch(url, Object.assign({}, options, { headers: headers, body: body }));
        }).then(function (response) {
            if (response.status === 401 || response.status === 403) {
                logout();
                throw new Error('Session expired');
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

    function logout() {
        return firebaseReady
            .then(function (fb) { return fb.logout(); })
            .catch(function () {})
            .then(function () { window.location.replace(LOGIN_URL); });
    }

    window.adminAuth = {
        token: getToken,
        fetch: adminFetch,
        json: adminJson,
        logout: logout,
        ready: ready
    };

    document.addEventListener('click', function (event) {
        var button = event.target.closest('[data-admin-logout], .btn-sidebar-logout');
        if (button) {
            event.preventDefault();
            logout();
        }
    });
})();