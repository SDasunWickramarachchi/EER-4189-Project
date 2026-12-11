(function () {
    'use strict';

    if (!window.adminAuth) {
        return;
    }

    const API = '/api/admin/dashboard';
    const SVG_NS = 'http://www.w3.org/2000/svg';
    const COLORS = ['#1f3a4d', '#7b2d3e', '#4a5d6e', '#b6c9d6', '#d8dee5'];

    function svg(tag, attrs) {
        const node = document.createElementNS(SVG_NS, tag);
        Object.keys(attrs || {}).forEach(function (key) { node.setAttribute(key, attrs[key]); });
        return node;
    }

    function html(tag, className, text) {
        const node = document.createElement(tag);
        if (className) { node.className = className; }
        if (text !== undefined && text !== null) { node.textContent = text; }
        return node;
    }

    async function getData(path, sample, noteBox) {
        try {
            const result = await window.adminAuth.json(API + path);
            noteBox.hidden = true;
            return result.data;
        } catch (e) {
            if (e.status === 404 || e instanceof TypeError) {
                noteBox.textContent = 'Sample numbers: the dashboard API does not exist yet.';
                noteBox.hidden = false;
                return sample;
            }
            noteBox.textContent = 'Could not load the chart.';
            noteBox.hidden = false;
            return null;
        }
    }

    const shareBox = document.getElementById('portfolio-share');

    const SHARE_SAMPLE = {
        total: 142,
        items: [
            { label: 'Weddings', count: 71, percent: 50 },
            { label: 'Events', count: 36, percent: 25 },
            { label: 'Maternity', count: 21, percent: 15 },
            { label: 'Commercial', count: 14, percent: 10 }
        ],
        top: { label: 'Weddings', percent: 50 }
    };

    function renderShare(data) {
        const donut = shareBox.querySelector('.donut');
        const legend = document.getElementById('ps-legend');
        donut.textContent = '';
        legend.textContent = '';

        const radius = 46;
        const circumference = 2 * Math.PI * radius;
        const items = data.items || [];
        const total = items.reduce(function (sum, item) { return sum + item.count; }, 0);

        donut.appendChild(svg('circle', { cx: 60, cy: 60, r: radius, fill: 'none', stroke: '#e8edf3', 'stroke-width': 16 }));

        let offset = 0;
        items.forEach(function (item, index) {
            const color = COLORS[index % COLORS.length];
            const length = total > 0 ? item.count / total * circumference : 0;

            const part = svg('circle', {
                cx: 60, cy: 60, r: radius, fill: 'none',
                stroke: color, 'stroke-width': 16,
                'stroke-dasharray': length + ' ' + (circumference - length),
                'stroke-dashoffset': -offset,
                transform: 'rotate(-90 60 60)'
            });
            const tip = svg('title');
            tip.textContent = item.label + ': ' + item.count;
            part.appendChild(tip);
            donut.appendChild(part);
            offset += length;

            const row = html('li');
            const dot = html('i', 'dot');
            dot.style.background = color;
            row.appendChild(dot);
            row.appendChild(html('span', null, item.label));
            row.appendChild(html('span', 'pct', item.percent + '%'));
            legend.appendChild(row);
        });

        document.getElementById('ps-total').textContent = data.total !== undefined ? data.total : total;
        document.getElementById('ps-top-label').textContent = data.top ? data.top.label : '-';
        document.getElementById('ps-top-tag').textContent = data.top ? data.top.percent + '% SHARE' : 'NO DATA';
    }

    async function loadShare() {
        if (!shareBox) { return; }
        const data = await getData('/portfolio-share', SHARE_SAMPLE, document.getElementById('ps-note'));
        if (data) { renderShare(data); }
    }

    const chartBox = document.getElementById('trajectory');
    let period = 'monthly';

    const TRAJECTORY_SAMPLE = {
        monthly:   { labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul'], inquiries: [18, 22, 19, 27, 31, 29, 36], bookings: [9, 12, 10, 16, 19, 18, 23] },
        weekly:    { labels: ['1 Sep', '8 Sep', '15 Sep', '22 Sep', '29 Sep', '6 Oct', '13 Oct', '20 Oct'], inquiries: [6, 8, 5, 9, 11, 7, 10, 12], bookings: [3, 4, 2, 5, 6, 4, 5, 7] },
        quarterly: { labels: ['Q1', 'Q2', 'Q3', 'Q4'], inquiries: [58, 72, 90, 104], bookings: [29, 41, 52, 61] }
    };

    const SUBTITLES = {
        monthly: 'Monthly inquiry volume vs. confirmed bookings',
        weekly: 'Weekly inquiry volume vs. confirmed bookings',
        quarterly: 'Quarterly inquiry volume vs. confirmed bookings'
    };

    function curve(points) {
        let d = 'M' + points[0][0] + ' ' + points[0][1];
        for (let i = 1; i < points.length; i++) {
            const x0 = points[i - 1][0], y0 = points[i - 1][1];
            const x1 = points[i][0], y1 = points[i][1];
            const mid = (x0 + x1) / 2;
            d += ' C' + mid + ' ' + y0 + ' ' + mid + ' ' + y1 + ' ' + x1 + ' ' + y1;
        }
        return d;
    }

    function renderTrajectory(data) {
        const canvas = document.getElementById('tj-svg');
        const axis = document.getElementById('tj-axis');
        const empty = document.getElementById('tj-empty');
        canvas.textContent = '';
        axis.textContent = '';

        const labels = data.labels || [];
        const seriesA = data.inquiries || [];
        const seriesB = data.bookings || [];
        const count = labels.length;

        document.getElementById('tj-sub').textContent = SUBTITLES[period];

        labels.forEach(function (label) { axis.appendChild(html('span', null, label)); });

        const highest = Math.max.apply(null, seriesA.concat(seriesB).concat([0]));
        empty.hidden = highest > 0;
        if (highest === 0 || count === 0) { return; }

        const width = 800, height = 240, top = 12, bottom = 4;
        const niceMax = Math.ceil(highest * 1.15);

        function point(value, index) {
            const x = (index + 0.5) / count * width;
            const y = height - bottom - (value / niceMax) * (height - top - bottom);
            return [x, y];
        }

        for (let i = 0; i <= 4; i++) {
            const y = top + i * (height - top - bottom) / 4;
            canvas.appendChild(svg('line', { x1: 0, x2: width, y1: y, y2: y, stroke: '#e8edf3', 'stroke-width': 1 }));
        }

        const defs = svg('defs');
        [['tj-fade-a', '#1f3a4d'], ['tj-fade-b', '#7b2d3e']].forEach(function (item) {
            const gradient = svg('linearGradient', { id: item[0], x1: 0, y1: 0, x2: 0, y2: 1 });
            gradient.appendChild(svg('stop', { offset: '0%', 'stop-color': item[1], 'stop-opacity': 0.22 }));
            gradient.appendChild(svg('stop', { offset: '100%', 'stop-color': item[1], 'stop-opacity': 0 }));
            defs.appendChild(gradient);
        });
        canvas.appendChild(defs);

        [[seriesA, '#1f3a4d', 'tj-fade-a'], [seriesB, '#7b2d3e', 'tj-fade-b']].forEach(function (item) {
            const points = item[0].map(point);
            const line = curve(points);
            const last = points[points.length - 1];
            const first = points[0];

            canvas.appendChild(svg('path', {
                d: line + ' L' + last[0] + ' ' + height + ' L' + first[0] + ' ' + height + ' Z',
                fill: 'url(#' + item[2] + ')', stroke: 'none'
            }));
            canvas.appendChild(svg('path', {
                d: line, fill: 'none', stroke: item[1],
                'stroke-width': 2.5, 'stroke-linecap': 'round', 'stroke-linejoin': 'round'
            }));
        });
    }

    async function loadTrajectory() {
        if (!chartBox) { return; }
        const data = await getData('/trajectory?period=' + encodeURIComponent(period), TRAJECTORY_SAMPLE[period], document.getElementById('tj-note'));
        if (data) { renderTrajectory(data); }
    }

    if (chartBox) {
        Array.from(chartBox.querySelectorAll('[data-period]')).forEach(function (tab) {
            tab.addEventListener('click', function () {
                period = tab.dataset.period;
                Array.from(chartBox.querySelectorAll('[data-period]')).forEach(function (other) {
                    const active = other === tab;
                    other.classList.toggle('active', active);
                    other.setAttribute('aria-selected', active ? 'true' : 'false');
                });
                loadTrajectory();
            });
        });
    }

    document.addEventListener('dashboard-changed', function () {
        loadShare();
        loadTrajectory();
    });

    loadShare();
    loadTrajectory();
})();