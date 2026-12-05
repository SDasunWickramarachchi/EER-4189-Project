@extends('layouts.admin')

@section('title', 'Inquiries')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-inquiries.css') }}">
@endpush

@section('content')
<div class="inq" id="inq">

    <p class="inq-crumb">CLIENT RELATIONS / INQUIRIES</p>
    <h1 class="inq-title">Inquiries</h1>
    <p class="inq-sub">Review, reply to and track every client inquiry.</p>

    <div class="inq-stats" id="inq-stats">
        <div><span>This week</span><strong data-stat="weekly_inflow">--</strong></div>
        <div><span>Avg. response</span><strong data-stat="avg_response">--</strong></div>
        <div><span>Conversion</span><strong data-stat="conversion">--</strong></div>
    </div>

    <div class="inq-tabs" id="inq-tabs" role="tablist">
        <button type="button" role="tab" class="is-active" data-tab="all">All <span data-count="all">0</span></button>
        <button type="button" role="tab" data-tab="new">New <span data-count="new">0</span></button>
        <button type="button" role="tab" data-tab="replied_review">Replied / In review <span data-count="replied_review">0</span></button>
        <button type="button" role="tab" data-tab="converted">Converted <span data-count="converted">0</span></button>
        <button type="button" role="tab" data-tab="archived">Archived <span data-count="archived">0</span></button>
    </div>

    <div class="inq-toolbar">
        <label class="inq-search">
            <i class="ti ti-search" aria-hidden="true"></i>
            <input type="search" id="inq-search" placeholder="Search name, email, type or location" maxlength="100">
        </label>
        <select id="inq-priority" aria-label="Filter by priority">
            <option value="">All priorities</option>
            <option value="urgent">Urgent</option>
            <option value="normal">Normal</option>
        </select>
    </div>

    <div class="inq-table-wrap">
        <table class="inq-table">
            <thead>
                <tr>
                    <th>Reference</th>
                    <th>Client</th>
                    <th>Type</th>
                    <th>Session date</th>
                    <th>Status</th>
                    <th>Priority</th>
                    <th>Received</th>
                </tr>
            </thead>
            <tbody id="inq-body">
                <tr><td colspan="7" class="inq-empty">Loading...</td></tr>
            </tbody>
        </table>
    </div>

    <div class="inq-pager" id="inq-pager">
        <span id="inq-range"></span>
        <div>
            <button type="button" id="inq-prev">Previous</button>
            <button type="button" id="inq-next">Next</button>
        </div>
    </div>
</div>

{{-- ===== DETAIL PANEL ===== --}}
<div class="drawer-backdrop" id="drawer-backdrop" hidden></div>
<aside class="drawer" id="drawer" aria-label="Inquiry details" hidden>
    <header class="drawer-head">
        <div>
            <p class="drawer-ref" id="d-ref"></p>
            <h2 id="d-name"></h2>
        </div>
        <button type="button" class="drawer-close" id="d-close" aria-label="Close">&times;</button>
    </header>

    <div class="drawer-body">
        <dl class="d-grid">
            <div><dt>Email</dt><dd id="d-email"></dd></div>
            <div><dt>Phone</dt><dd id="d-phone"></dd></div>
            <div><dt>Type</dt><dd id="d-type"></dd></div>
            <div><dt>Location</dt><dd id="d-location"></dd></div>
            <div><dt>Session date</dt><dd id="d-session"></dd></div>
            <div><dt>Received</dt><dd id="d-received"></dd></div>
        </dl>

        <h3>Message</h3>
        <p class="d-message" id="d-message"></p>

        <div class="d-controls">
            <label>Status
                <select id="d-status">
                    <option value="new">New</option>
                    <option value="replied">Replied</option>
                    <option value="in_review">In review</option>
                    <option value="converted">Converted</option>
                    <option value="archived">Archived</option>
                </select>
            </label>
            <label>Priority
                <select id="d-priority">
                    <option value="normal">Normal</option>
                    <option value="urgent">Urgent</option>
                </select>
            </label>
        </div>

        <h3>Add a note</h3>
        <textarea id="d-note" rows="3" maxlength="1000" placeholder="Write an internal note..."></textarea>
        <p class="field-error" id="d-note-error" hidden></p>
        <button type="button" class="btn-primary" id="d-note-add">Add note</button>

        <h3>History</h3>
        <ol class="history" id="d-history"></ol>

        <button type="button" class="btn-danger" id="d-delete">Delete inquiry</button>
    </div>
</aside>

<div class="toast" id="toast" role="status" hidden></div>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin-inquiries.js') }}"></script>
@endpush