@extends('layouts.admin')

@section('title', 'Inquiries')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-inquiries.css') }}">
@endpush

@section('content')
<div class="ci" id="ci">

    {{-- ===== HEADER ===== --}}
    <header class="ci-head">
        <div class="ci-head-text">
            <h1>Client Inquiry</h1>
            <p>Review and manage client inquiries across photography services, including weddings, portraits, events, and commercial projects.</p>
        </div>
        <div class="ci-head-stats">
            <div class="ci-stat">
                <span>AVG<br>RESPONSE</span>
                <strong data-stat="avg_response">--</strong>
            </div>
            <div class="ci-stat">
                <span>CONVERSION</span>
                <strong data-stat="conversion">--</strong>
            </div>
            <button type="button" class="ci-intake-btn" id="intake-open">
                <i class="ti ti-plus" aria-hidden="true"></i>
                <span>Manual<br>Intake</span>
            </button>
        </div>
    </header>

    {{-- ===== TABS + SEARCH ===== --}}
    <div class="ci-bar">
        <div class="ci-tabs" id="ci-tabs" role="tablist">
            <button type="button" role="tab" class="is-active" data-tab="all">All Records <span data-count="all">0</span></button>
            <button type="button" role="tab" data-tab="new">New <span class="c-new" data-count="new">0</span></button>
            <button type="button" role="tab" data-tab="replied_review">Replied &amp; In Review <span class="c-review" data-count="replied_review">0</span></button>
            <button type="button" role="tab" data-tab="converted">Converted <span class="c-review" data-count="converted">0</span></button>
            <button type="button" role="tab" data-tab="archived">Archived <span data-count="archived">0</span></button>
        </div>
        <div class="ci-tools">
            <label class="ci-search">
                <i class="ti ti-search" aria-hidden="true"></i>
                <input type="search" id="ci-search" placeholder="Search by client name, email, type or venue..." maxlength="100" aria-label="Search inquiries">
            </label>
            <div class="ci-filter">
                <button type="button" class="ci-filter-btn" id="ci-filter-btn" aria-expanded="false" aria-controls="ci-filter-menu">
                    <i class="ti ti-filter" aria-hidden="true"></i> <span id="ci-filter-label">Filter</span>
                </button>
                <div class="ci-filter-menu" id="ci-filter-menu" hidden>
                    <p>Priority</p>
                    <label><input type="radio" name="ci-priority" value="" checked> All priorities</label>
                    <label><input type="radio" name="ci-priority" value="urgent"> Urgent only</label>
                    <label><input type="radio" name="ci-priority" value="normal"> Normal only</label>
                </div>
            </div>
        </div>
    </div>

    {{-- ===== INQUIRY CARDS ===== --}}
    <div class="ci-list" id="ci-list" aria-live="polite">
        <p class="ci-empty">Loading inquiries...</p>
    </div>

    <div class="ci-pager" id="ci-pager" hidden>
        <span id="ci-range"></span>
        <div>
            <button type="button" id="ci-prev">Previous</button>
            <button type="button" id="ci-next">Next</button>
        </div>
    </div>

    {{-- ===== INTAKE VELOCITY ===== --}}
    <section class="ci-velocity" aria-labelledby="vel-title">
        <div class="vel-head">
            <h2 id="vel-title">Intake Velocity</h2>
            <span class="vel-tag">ALL RECORDS</span>
        </div>
        <div class="vel-sub">
            <span>Inquiry pipeline<br>allocation</span>
            <strong><span id="vel-pct">0%</span><br>Committed</strong>
        </div>
        <div class="vel-bar" aria-hidden="true">
            <i class="seg-booked" id="vel-booked"></i>
            <i class="seg-nego" id="vel-nego"></i>
            <i class="seg-clear" id="vel-clear"></i>
        </div>
        <ul class="vel-legend">
            <li><i class="dot-booked"></i>Converted (<span id="vel-n-booked">0</span>)</li>
            <li><i class="dot-nego"></i>Negotiating (<span id="vel-n-nego">0</span>)</li>
            <li><i class="dot-clear"></i>Closed (<span id="vel-n-clear">0</span>)</li>
        </ul>
        <div class="vel-inflow">
            <span>WEEKLY INFLOW</span>
            <strong id="vel-inflow">+0 New Briefs</strong>
        </div>
    </section>
</div>

{{-- ===== MANUAL INTAKE POPUP ===== --}}
<div class="ci-modal" id="intake-modal" hidden>
    <div class="ci-modal-card" role="dialog" aria-modal="true" aria-labelledby="intake-title">
        <header>
            <h2 id="intake-title">Manual Intake</h2>
            <button type="button" class="ci-modal-close" id="intake-close" aria-label="Close">&times;</button>
        </header>
        <p class="ci-modal-sub">Log an inquiry that came in by phone, WhatsApp or in person.</p>
        <div id="intake-form">
            <div class="ci-form-error" id="intake-error" role="alert" hidden></div>
            <div class="ci-grid2">
                <label>Client name *<input type="text" name="client_name" maxlength="100" required></label>
                <label>Email *<input type="email" name="client_email" maxlength="150" required></label>
                <label>Phone<input type="tel" name="client_phone" maxlength="20"></label>
                <label>Type<input type="text" name="inquiry_type" maxlength="100" placeholder="e.g. Wedding"></label>
                <label>Location<input type="text" name="location" maxlength="255" placeholder="e.g. Galle Face, Colombo"></label>
                <label>Session date<input type="date" name="session_date"></label>
            </div>
            <label>Message *<textarea name="message" rows="4" maxlength="2000" required placeholder="What the client asked for (at least 10 characters)"></textarea></label>
            <div class="ci-modal-actions">
                <button type="button" class="ci-btn ci-btn-light" id="intake-cancel">Cancel</button>
                <button type="button" class="ci-btn ci-btn-dark" id="intake-save">Save inquiry</button>
            </div>
        </div>
    </div>
</div>

<div class="toast" id="toast" role="status" hidden></div>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin-inquiries.js') }}"></script>
@endpush
