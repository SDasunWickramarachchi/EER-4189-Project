@extends('layouts.admin')

@section('title', 'Dashboard')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-dashboard.css') }}">
@endpush

@section('content')
<div class="dash" id="dash">

    {{-- ===== HEADER ===== --}}
    <div class="dash-head">
        <div>
            <p class="dash-crumb">
                <span class="dot-live" aria-hidden="true"></span>
                EXECUTIVE OPERATIONS DOCKET <span class="sep">STUDIO ACTIVE</span>
                <strong id="dash-date"></strong>
            </p>
            <h1 class="dash-title">Welcome Back, <span id="dash-name">Admin</span></h1>
            <p class="dash-sub">Here&rsquo;s what&rsquo;s happening with your business today</p>
        </div>
        <div class="dash-actions">
            <a class="btn btn-outline" href="/admin/inquiries">Log inquiry</a>
            <a class="btn btn-soft" href="/admin/booking">New booking request</a>
        </div>
    </div>

    <div class="dash-error" id="dash-error" role="alert" hidden>
        <span id="dash-error-text">Some data could not be loaded.</span>
        <button type="button" id="dash-retry">Try again</button>
    </div>

    {{-- ===== SUMMARY CARDS ===== --}}
    <section class="cards" aria-label="Summary">
        <a class="card" href="/admin/inquiries" data-card="new-inquiries">
            <div class="card-top">
                <span class="card-label">NEW INQUIRIES</span>
                <span class="badge badge-blue" data-badge hidden></span>
            </div>
            <strong class="card-value" data-value>--</strong>
            <span class="card-note card-note-caps" data-note>Waiting for a first reply</span>
        </a>

        <a class="card" href="/admin/booking" data-card="confirmed-bookings">
            <div class="card-top"><span class="card-label">CONFIRMED BOOKINGS</span></div>
            <strong class="card-value" data-value>--</strong>
            <span class="card-note" data-note>Sessions locked in</span>
        </a>

        <a class="card" href="/admin/booking" data-card="pending-bookings">
            <div class="card-top"><span class="card-label">PENDING BOOKINGS</span></div>
            <strong class="card-value" data-value>--</strong>
            <span class="card-note" data-note>Need your review</span>
        </a>

        <a class="card" href="/admin/inquiries" data-card="follow-ups">
            <div class="card-top">
                <span class="card-label">FOLLOW-UPS DUE</span>
                <span class="badge badge-red" data-badge hidden></span>
            </div>
            <strong class="card-value" data-value>--</strong>
            <span class="card-note" data-note>Open inquiries older than 24 hours</span>
        </a>
    </section>

    {{-- ===== PRIORITY ACTION QUEUE ===== --}}
    <section class="panel priority" id="priority" hidden>
        <span class="priority-icon"><i class="ti ti-bell" aria-hidden="true"></i></span>
        <div class="priority-text">
            <p><strong>Priority action queue</strong> <span class="chip">High attention</span></p>
            <p id="priority-msg"></p>
        </div>
        <div class="priority-actions">
            <a class="btn btn-soft" href="/admin/booking">Review holds</a>
            <a class="btn btn-soft" href="/admin/inquiries">Send reminders</a>
        </div>
    </section>

    {{-- ===== MAIN GRID ===== --}}
    <div class="grid">

        {{-- Upcoming sessions --}}
        <section class="panel span-2">
            <div class="panel-head">
                <div>
                    <p class="eyebrow">REAL-TIME SCHEDULE</p>
                    <h2>Upcoming Confirmed Sessions</h2>
                </div>
                <div class="seg" role="tablist" id="sched-tabs">
                    <button type="button" role="tab" data-range="today" class="is-active">Today <span>0</span></button>
                    <button type="button" role="tab" data-range="tomorrow">Tomorrow <span>0</span></button>
                    <button type="button" role="tab" data-range="week">This week <span>0</span></button>
                </div>
            </div>
            <table class="tbl">
                <thead><tr><th>SESSION / CLIENT</th><th>TIME / LOCATION</th><th>STATUS</th></tr></thead>
                <tbody id="sched-body"><tr><td colspan="3" class="empty">Loading...</td></tr></tbody>
            </table>
        </section>

        {{-- New inquiries stream --}}
        <section class="panel">
            <div class="panel-head">
                <div>
                    <p class="eyebrow">UNREAD STREAM</p>
                    <h2>New Inquiries Concierge</h2>
                </div>
                <span class="count-pill" id="stream-count">0</span>
            </div>
            <ul class="list" id="stream-list"><li class="empty">Loading...</li></ul>
            <a class="btn btn-outline btn-block" href="/admin/inquiries" id="stream-all">View all inquiries</a>
        </section>

        {{-- Pending ledger --}}
        <section class="panel span-2">
            <div class="panel-head">
                <div>
                    <p class="eyebrow">AWAITING DECISION <span class="chip chip-red" id="ledger-open">0 OPEN</span></p>
                    <h2>Pending Booking Requests Ledger</h2>
                </div>
            </div>
            <div class="filters" id="ledger-tabs">
                <button type="button" data-f="all" class="is-active">All <span>0</span></button>
                <button type="button" data-f="pending">Pending <span>0</span></button>
                <button type="button" data-f="awaiting_retainer">Awaiting retainer <span>0</span></button>
                <button type="button" data-f="clash">Date clash <span>0</span></button>
            </div>
            <table class="tbl">
                <thead><tr><th>CLIENT</th><th>REQUESTED</th><th>STATE</th><th class="right">ACTION</th></tr></thead>
                <tbody id="ledger-body"><tr><td colspan="4" class="empty">Loading...</td></tr></tbody>
            </table>
            <p class="ledger-msg" id="ledger-msg" role="status"></p>
        </section>

        {{-- Recently resolved --}}
        <section class="panel">
            <div class="panel-head">
                <div>
                    <p class="eyebrow">LAST 30 DAYS</p>
                    <h2>Recently Resolved</h2>
                </div>
            </div>
            <ul class="list" id="resolved-list"><li class="empty">Loading...</li></ul>
        </section>

        {{-- Donut --}}
        <section class="panel span-1">
            <div class="panel-head">
                <div>
                    <h2>Bookings Share</h2>
                    <p class="muted">Active bookings by category</p>
                </div>
            </div>
            <div class="donut-wrap">
                <svg viewBox="0 0 42 42" class="donut" id="donut" aria-hidden="true"></svg>
                <div class="donut-center"><strong id="donut-total">0</strong><span>BOOKINGS</span></div>
            </div>
            <ul class="legend" id="donut-legend"></ul>
            <div class="top-yield" id="top-yield" hidden>
                <span>Top category: <strong id="top-yield-name"></strong></span>
                <span class="tag">MOST BOOKED</span>
            </div>
        </section>

        {{-- Trajectory chart --}}
        <section class="panel span-3">
            <div class="panel-head">
                <div>
                    <h2>Booking &amp; Conversion Trajectory</h2>
                    <p class="muted" id="trend-sub">Inquiries received vs. bookings secured</p>
                </div>
                <div class="seg" id="trend-tabs">
                    <button type="button" data-unit="monthly" class="is-active">Monthly</button>
                    <button type="button" data-unit="weekly">Weekly</button>
                </div>
            </div>
            <svg class="chart" id="trend-chart" viewBox="0 0 800 260" preserveAspectRatio="none" role="img" aria-label="Inquiries and bookings over time"></svg>
            <div class="chart-labels" id="trend-labels"></div>
            <ul class="legend legend-row">
                <li><i style="background:#2f4858"></i>Inquiries</li>
                <li><i style="background:#8a2f45"></i>Bookings</li>
            </ul>
        </section>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin-dashboard.js') }}"></script>
@endpush