@extends(view()->exists('layouts.admin') ? 'layouts.admin' : 'ashan.layout')

@section('title', 'Portfolio')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin-portfolio.css') }}">
@endpush

@section('content')
<div class="pf-page" id="pf-page">

    <p class="pf-crumb">CONTENT / PORTFOLIO</p>

    <div class="pf-head">
        <div>
            <h1>Portfolio</h1>
            <p class="pf-lead">Create albums, add and categorise photos, and choose what visitors can see. Draft albums stay hidden from the website.</p>
        </div>
        <button type="button" class="pf-btn pf-btn-plum" id="pf-new">+ New album</button>
    </div>

    <div id="pf-toast" class="pf-toast" role="status" hidden></div>

    <div class="pf-stats" id="pf-stats" aria-label="Portfolio summary">
        <div class="pf-stat"><span class="pf-stat-label">ALBUMS</span><strong id="pf-stat-total">0</strong></div>
        <div class="pf-stat"><span class="pf-stat-label">PUBLISHED</span><strong id="pf-stat-published">0</strong></div>
        <div class="pf-stat"><span class="pf-stat-label">DRAFTS</span><strong id="pf-stat-draft">0</strong></div>
        <div class="pf-stat"><span class="pf-stat-label">PHOTOS</span><strong id="pf-stat-photos">0</strong></div>
    </div>

    <div class="pf-toolbar">
        <div class="pf-chips" id="pf-chips" role="group" aria-label="Filter by category"></div>
        <div class="pf-filters">
            <input type="search" id="pf-search" placeholder="Search albums" aria-label="Search albums">
            <select id="pf-status" aria-label="Filter by visibility">
                <option value="all">All visibility</option>
                <option value="published">Published</option>
                <option value="draft">Draft</option>
            </select>
        </div>
    </div>

    <p id="pf-state" class="pf-state" hidden></p>
    <div class="pf-grid" id="pf-grid"></div>

    {{-- Create / edit album --}}
    <dialog id="pf-modal" class="pf-modal" aria-labelledby="pf-modal-title">
        <div id="pf-form" class="pf-form" role="group" aria-label="Album details">
            <header class="pf-modal-head">
                <h2 id="pf-modal-title">New album</h2>
                <button type="button" class="pf-x" id="pf-close" aria-label="Close">&times;</button>
            </header>

            <div class="pf-modal-body">
                <p class="pf-error pf-error-box" id="pf-form-error" hidden></p>
                <p class="pf-msg" id="pf-form-msg" role="status" hidden></p>

                <div class="pf-fields">
                    <label class="pf-field pf-wide">
                        <span>Album title *</span>
                        <input type="text" id="pf-title" maxlength="255" autocomplete="off">
                        <em class="pf-error" data-error-for="title"></em>
                    </label>

                    <label class="pf-field">
                        <span>Category *</span>
                        <input type="text" id="pf-category" list="pf-category-list" maxlength="100" autocomplete="off" placeholder="Choose or type a new one">
                        <datalist id="pf-category-list"></datalist>
                        <em class="pf-error" data-error-for="category"></em>
                    </label>

                    <label class="pf-field">
                        <span>Event date</span>
                        <input type="date" id="pf-date">
                        <em class="pf-error" data-error-for="project_date"></em>
                    </label>

                    <label class="pf-field">
                        <span>Client name</span>
                        <input type="text" id="pf-client" maxlength="255" autocomplete="off">
                        <em class="pf-error" data-error-for="client_name"></em>
                    </label>

                    <label class="pf-field">
                        <span>Location</span>
                        <input type="text" id="pf-location" maxlength="255" autocomplete="off">
                        <em class="pf-error" data-error-for="location"></em>
                    </label>

                    <label class="pf-field pf-wide">
                        <span>Description</span>
                        <textarea id="pf-description" rows="3"></textarea>
                        <em class="pf-error" data-error-for="description"></em>
                    </label>

                    <fieldset class="pf-field pf-wide pf-visibility">
                        <legend>Visibility</legend>
                        <label><input type="radio" name="pf-visibility" value="published" checked> <b>Published</b> &ndash; visitors can see it on the website</label>
                        <label><input type="radio" name="pf-visibility" value="draft"> <b>Draft</b> &ndash; hidden, only you can see it here</label>
                    </fieldset>

                    <label class="pf-check pf-wide">
                        <input type="checkbox" id="pf-featured"> Feature this album
                    </label>
                </div>

                <section class="pf-photos" id="pf-photos-section">
                    <h3>Photos</h3>
                    <p class="pf-note" id="pf-photos-note">Save the album first, then you can add photos.</p>

                    <div id="pf-photos-tools" hidden>
                        <label class="pf-drop" id="pf-drop">
                            <input type="file" id="pf-file" accept="image/jpeg,image/png,image/webp" multiple hidden>
                            <strong>Add photos</strong>
                            <span>Click to choose, or drop photos here. JPG, PNG or WebP, up to 20 MB each.</span>
                        </label>
                        <p class="pf-upload-status" id="pf-upload-status" role="status" hidden></p>
                        <ul class="pf-upload-failed" id="pf-upload-failed" hidden></ul>
                    </div>

                    <div class="pf-photo-grid" id="pf-photo-grid"></div>
                </section>
            </div>

            <footer class="pf-modal-foot">
                <button type="button" class="pf-btn pf-btn-danger" id="pf-delete" hidden>Delete album</button>
                <span class="pf-spacer"></span>
                <button type="button" class="pf-btn pf-btn-light" id="pf-cancel">Close</button>
                <button type="button" class="pf-btn pf-btn-light" id="pf-save-draft">Save as draft</button>
                <button type="button" class="pf-btn pf-btn-blue" id="pf-save">Save</button>
            </footer>
        </div>
    </dialog>

    {{-- Confirm delete --}}
    <dialog id="pf-confirm" class="pf-modal pf-modal-small" aria-labelledby="pf-confirm-title">
        <div class="pf-modal-body">
            <h2 id="pf-confirm-title">Are you sure?</h2>
            <p id="pf-confirm-text"></p>
        </div>
        <footer class="pf-modal-foot">
            <span class="pf-spacer"></span>
            <button type="button" class="pf-btn pf-btn-light" id="pf-confirm-no">Cancel</button>
            <button type="button" class="pf-btn pf-btn-danger" id="pf-confirm-yes">Delete</button>
        </footer>
    </dialog>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/admin-portfolio.js') }}"></script>
@endpush
