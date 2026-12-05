@extends(view()->exists('layouts.admin') ? 'layouts.admin' : 'ashan.layout')

@section('title', 'Reviews')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin-reviews.css') }}">
@endpush

@section('content')
<div class="rv-page" id="rv-page">

    <p class="rv-crumb">CONTENT / REVIEWS</p>

    <div class="rv-head">
        <div>
            <h1>Reviews</h1>
            <p class="rv-lead">Approve what clients write about you before it appears on the website. You can also add a review yourself, edit wording, or remove one.</p>
        </div>
        <div class="rv-head-actions">
            <button type="button" class="rv-btn rv-btn-light" id="rv-google">Import from Google</button>
            <button type="button" class="rv-btn rv-btn-plum" id="rv-new">+ Add review</button>
        </div>
    </div>

    <div id="rv-toast" class="rv-toast" role="status" hidden></div>

    <div class="rv-toolbar">
        <div class="rv-tabs" id="rv-tabs" role="group" aria-label="Filter by status"></div>
        <input type="search" id="rv-search" placeholder="Search reviews" aria-label="Search reviews">
    </div>

    <p id="rv-state" class="rv-state" hidden></p>
    <div class="rv-list" id="rv-list"></div>

    {{-- Add / edit review --}}
    <dialog id="rv-modal" class="rv-modal" aria-labelledby="rv-modal-title">
        <div id="rv-form" class="rv-form" role="group" aria-label="Review details">
            <header class="rv-modal-head">
                <h2 id="rv-modal-title">Add review</h2>
                <button type="button" class="rv-x" id="rv-close" aria-label="Close">&times;</button>
            </header>

            <div class="rv-modal-body">
                <p class="rv-error rv-error-box" id="rv-form-error" hidden></p>

                <label class="rv-field">
                    <span>Client name *</span>
                    <input type="text" id="rv-name" maxlength="255" autocomplete="off">
                    <em class="rv-error" data-error-for="customer_name"></em>
                </label>

                <label class="rv-field">
                    <span>Client email <small>(optional, never shown on the website)</small></span>
                    <input type="email" id="rv-email" maxlength="255" autocomplete="off">
                    <em class="rv-error" data-error-for="customer_email"></em>
                </label>

                <div class="rv-row">
                    <label class="rv-field">
                        <span>Rating *</span>
                        <select id="rv-rating">
                            <option value="5">5 stars</option>
                            <option value="4">4 stars</option>
                            <option value="3">3 stars</option>
                            <option value="2">2 stars</option>
                            <option value="1">1 star</option>
                        </select>
                        <em class="rv-error" data-error-for="rating"></em>
                    </label>

                    <label class="rv-field">
                        <span>Status</span>
                        <select id="rv-status">
                            <option value="approved">Approved (shown on the website)</option>
                            <option value="pending">Pending (hidden)</option>
                            <option value="rejected">Rejected (hidden)</option>
                        </select>
                        <em class="rv-error" data-error-for="status"></em>
                    </label>
                </div>

                <label class="rv-field">
                    <span>Review *</span>
                    <textarea id="rv-message" rows="5" maxlength="2000"></textarea>
                    <em class="rv-error" data-error-for="message"></em>
                </label>
            </div>

            <footer class="rv-modal-foot">
                <span class="rv-spacer"></span>
                <button type="button" class="rv-btn rv-btn-light" id="rv-cancel">Cancel</button>
                <button type="button" class="rv-btn rv-btn-blue" id="rv-save">Save</button>
            </footer>
        </div>
    </dialog>

    {{-- Confirm delete --}}
    <dialog id="rv-confirm" class="rv-modal rv-modal-small" aria-labelledby="rv-confirm-title">
        <div class="rv-modal-body">
            <h2 id="rv-confirm-title">Delete this review?</h2>
            <p id="rv-confirm-text"></p>
        </div>
        <footer class="rv-modal-foot">
            <span class="rv-spacer"></span>
            <button type="button" class="rv-btn rv-btn-light" id="rv-confirm-no">Cancel</button>
            <button type="button" class="rv-btn rv-btn-danger" id="rv-confirm-yes">Delete</button>
        </footer>
    </dialog>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/admin-reviews.js') }}"></script>
@endpush
