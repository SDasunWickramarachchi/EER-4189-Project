@extends('layouts.app')

@section('title', 'Contact')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/contact.css') }}">
@endpush

@section('content')
<main class="contact-page">
    <div class="contact-grid">

        {{-- ===== LEFT: form / success ===== --}}
        <section class="contact-left" aria-labelledby="contact-title">
            <p class="contact-eyebrow">GET IN TOUCH</p>
            <h1 class="contact-title" id="contact-title">CONTACT</h1>

            <form class="contact-form" id="contact-form" novalidate>
                <div class="form-error" id="form-error" role="alert" hidden></div>

                <div class="field">
                    <label for="name">Full name</label>
                    <input type="text" id="name" name="client_name" placeholder="Your Name" autocomplete="name" maxlength="100" required>
                    <p class="field-error" id="name-error" aria-live="polite"></p>
                </div>

                <div class="field">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="client_email" placeholder="you@gmail.com" autocomplete="email" maxlength="150" required>
                    <p class="field-error" id="email-error" aria-live="polite"></p>
                </div>

                <div class="field">
                    <label for="subject">Subject</label>
                    <input type="text" id="subject" name="inquiry_type" placeholder="Wedding Inquiry" maxlength="100">
                    <p class="field-error" id="subject-error" aria-live="polite"></p>
                </div>

                <div class="field">
                    <label for="message">Message</label>
                    <textarea id="message" name="message" rows="1" placeholder="Tell us a little about what you’re looking for...." maxlength="2000" required></textarea>
                    <p class="field-error" id="message-error" aria-live="polite"></p>
                </div>

                {{-- Spam trap: real people never see or fill this --}}
                <div class="hp" aria-hidden="true">
                    <label for="website">Website</label>
                    <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
                </div>

                <div class="form-actions">
                    <button type="submit" class="contact-btn" id="send-button">Send Message</button>
                </div>
            </form>

           
        </section>

        {{-- ===== RIGHT: map + details ===== --}}
        <aside class="contact-right" aria-label="Studio details">
            <div class="map">
                <iframe
                    title="Map showing Ashan Rumaiz Photography studio in Mahahunupitiya, Negombo"
                    src="https://maps.google.com/maps?q=Ashan%20Rumaiz%20Photography%2C%20No%3A207%2F16%2C%20Rainbow%20village%2C%20Mahahunupitiya%2C%20Negombo%2011500%2C%20Sri%20Lanka&z=16&output=embed"
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade"
                    allowfullscreen></iframe>
            </div>

            <dl class="details">
                <dt>Studio</dt>
                <dd>No:207/16, Rainbow village<br>Mahahunupitiya, Negombo</dd>

                <dt>Email</dt>
                <dd><a href="mailto:ashanrumaiz@gmail.com">ashanrumaiz@gmail.com</a></dd>

                <dt>Phone</dt>
                <dd><a href="tel:+94779490255">077 9490 255</a></dd>

                <dt>Follow</dt>
                <dd><a href="https://www.facebook.com/AshanRumaizPhotography" target="_blank" rel="noopener">https://www.facebook.com/<br>AshanRumaizPhotography</a></dd>
            </dl>
        </aside>
    </div>
</main>

{{-- ===== "Message Sent" popup ===== --}}
<div class="sent-overlay" id="sent-overlay" hidden>
    <div class="sent-card" id="sent-card" role="dialog" aria-modal="true" aria-labelledby="sent-title" tabindex="-1">
        <button type="button" class="sent-close" id="sent-close" aria-label="Close">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
        </button>
        <span class="sent-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
        </span>
        <h2 id="sent-title">Message Sent</h2>
        <p>Thank you for reaching out. Ashan has received your message and will reply to your email within 24 hours.</p>
        <button type="button" class="contact-btn contact-btn-grey" id="send-another">Send another message</button>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/contact.js') }}"></script>
@endpush