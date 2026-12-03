(function () {
    'use strict';

    const API = '/api/admin/inquiries/velocity';

    const panel = document.getElementById('intake-velocity');
    if (!panel || !window.adminAuth) {
        return;
    }

    const note = document.getElementById('velocity-note');

    const DEMO = { capacity: 25, booked: 13, negotiating: 6, clear: 6, committed_percent: 78, weekly_inflow: 14 };

    function render(data) {
        Array.from(panel.querySelectorAll('[data-velocity]')).forEach(function (node) {
            const value = data[node.dataset.velocity];
            node.textContent = value === undefined || value === null ? '0' : value;
        });

        const booked = Number(data.booked) || 0;
        const negotiating = Number(data.negotiating) || 0;
        const clear = Number(data.clear) || 0;
        const total = booked + negotiating + clear;

        Array.from(panel.querySelectorAll('[data-seg]')).forEach(function (segment) {
            const value = Number(data[segment.dataset.seg]) || 0;
            segment.style.width = total > 0 ? (value / total * 100) + '%' : '0%';
        });

        document.getElementById('velocity-bar').setAttribute(
            'aria-label',
            'Capacity: ' + booked + ' booked, ' + negotiating + ' negotiating, ' + clear + ' clear'
        );
    }

    function showNote(text) {
        note.textContent = text;
        note.hidden = !text;
    }

    async function load() {
        try {
            const result = await window.adminAuth.json(API);
            render(result.data || {});
            showNote('');
        } catch (e) {
            if (e.status === 404 || e instanceof TypeError) {
                render(DEMO);
                showNote('Sample numbers: the velocity API does not exist yet.');
            } else {
                showNote('Could not load the numbers.');
            }
        }
    }

    document.addEventListener('inquiries-changed', load);
    load();
})();