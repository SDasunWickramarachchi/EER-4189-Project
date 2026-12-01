<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Testimonials | Ashan Rumaiz Photography</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;700&family=Poppins:wght@300;400;500&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('css/testimonials.css') }}">
    <link rel="stylesheet" href="{{ asset('css/chatbot.css') }}">
</head>
<body class="testimonials-page">

@verbatim
<div id="app">

    <header class="site-header">
        <a href="/" class="logo">
            <img src="/images/logo.png" alt="Ashan Rumaiz Photography">
        </a>

        <nav class="main-nav">
            <a v-for="link in navLinks" :key="link.label" :href="link.href">{{ link.label }}</a>
            <a href="/booking" class="btn btn-small">Book Now</a>
        </nav>
    </header>

    <main>

        <section class="testi-title">
            <h1>Kind Words</h1>
            <p>Real moments, real emotions. Read what our clients say about their experience, and share your own.</p>

            <p class="testi-summary" v-if="!loading && !loadError && testimonials.length">
                <span class="stars" aria-hidden="true">
                    <span v-for="n in 5" :key="n" :class="{ on: n <= Math.round(averageRating) }">&#9733;</span>
                </span>
                <strong>{{ averageRating.toFixed(1) }}</strong> out of 5
                &middot; {{ testimonials.length }} {{ testimonials.length === 1 ? 'review' : 'reviews' }}
            </p>
        </section>

        <!-- ===== List of approved testimonials ===== -->
        <section class="testi-section" aria-live="polite">

            <div v-if="loading" class="review-grid" aria-busy="true">
                <div class="review skeleton" v-for="n in 3" :key="n">
                    <div class="sk-line sk-title"></div>
                    <div class="sk-line"></div>
                    <div class="sk-line"></div>
                    <div class="sk-line short"></div>
                </div>
            </div>

            <div v-else-if="loadError" class="testi-message" role="alert">
                <h2>We could not load the testimonials</h2>
                <p>Something went wrong while contacting the server. Please try again.</p>
                <button type="button" class="btn" @click="loadTestimonials">Try Again</button>
            </div>

            <div v-else-if="testimonials.length === 0" class="testi-message">
                <h2>No testimonials yet</h2>
                <p>Be the first to share your experience with Ashan Rumaiz Photography.</p>
                <a href="#share" class="btn">Share Your Experience</a>
            </div>

            <div v-else class="review-grid">
                <figure class="review" v-for="t in testimonials" :key="keyOf(t)">
                    <span class="stars" role="img" :aria-label="t.rating + ' out of 5 stars'">
                        <span v-for="n in 5" :key="n" :class="{ on: n <= t.rating }">&#9733;</span>
                    </span>
                    <blockquote>{{ t.message }}</blockquote>
                    <figcaption>
                        {{ t.customer_name }}
                        <small v-if="formatDate(t.created_at)">{{ formatDate(t.created_at) }}</small>
                    </figcaption>
                </figure>
            </div>
        </section>

        <!-- ===== Submission form ===== -->
        <section class="share-section" id="share">
            <div class="share-card">

                <!-- Success message -->
                <div v-if="submitted" class="share-success" role="status">
                    <h2>Thank you!</h2>
                    <p>Your testimonial has been submitted. It will appear on this page once the photographer has approved it.</p>
                    <button type="button" class="btn" @click="submitted = false">Write Another</button>
                </div>

                <form v-else @submit.prevent="submit" novalidate>
                    <h2>Share Your Experience</h2>
                    <p class="share-sub">Worked with us before? We would love to hear from you. Reviews are checked by the photographer before they are published.</p>

                    <p v-if="formError" class="form-alert" role="alert">{{ formError }}</p>

                    <div class="field">
                        <label for="t-name">Your name</label>
                        <input id="t-name" type="text" v-model="form.customer_name" maxlength="255"
                               autocomplete="name"
                               :aria-invalid="errors.customer_name ? 'true' : 'false'"
                               aria-describedby="t-name-err">
                        <p class="field-error" id="t-name-err" v-if="errors.customer_name">{{ errors.customer_name }}</p>
                    </div>

                    <div class="field">
                        <label for="t-email">Your email</label>
                        <input id="t-email" type="email" v-model="form.customer_email" maxlength="255"
                               autocomplete="email"
                               :aria-invalid="errors.customer_email ? 'true' : 'false'"
                               aria-describedby="t-email-help t-email-err">
                        <p class="field-help" id="t-email-help">Only the photographer sees your email. It is never shown on the website.</p>
                        <p class="field-error" id="t-email-err" v-if="errors.customer_email">{{ errors.customer_email }}</p>
                    </div>

                    <fieldset class="field star-picker">
                        <legend>Your rating</legend>
                        <div class="star-row">
                            <template v-for="n in 5" :key="n">
                                <input type="radio" name="rating" :id="'star-' + n" :value="n" v-model.number="form.rating">
                                <label :for="'star-' + n" :class="{ on: n <= form.rating }"
                                       :title="n + (n === 1 ? ' star' : ' stars')">
                                    <span aria-hidden="true">&#9733;</span>
                                    <span class="sr-only">{{ n }} {{ n === 1 ? 'star' : 'stars' }}</span>
                                </label>
                            </template>
                        </div>
                        <p class="field-error" v-if="errors.rating">{{ errors.rating }}</p>
                    </fieldset>

                    <div class="field">
                        <label for="t-message">Your testimonial</label>
                        <textarea id="t-message" rows="5" v-model="form.message" maxlength="2000"
                                  :aria-invalid="errors.message ? 'true' : 'false'"
                                  aria-describedby="t-message-count t-message-err"></textarea>
                        <p class="field-help" id="t-message-count">{{ form.message.length }} / 2000</p>
                        <p class="field-error" id="t-message-err" v-if="errors.message">{{ errors.message }}</p>
                    </div>

                    <button type="submit" class="btn share-btn" :disabled="submitting">
                        {{ submitting ? 'Sending...' : 'Submit Testimonial' }}
                    </button>
                </form>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="footer-brand">
            <a href="/" class="logo">
                <img src="/images/logo.png" alt="Ashan Rumaiz Photography">
            </a>
        </div>

        <div class="footer-about">
            <h4>Ashan Rumaiz Photography</h4>
            <p>Ashan Rumaiz Photography provides professional photography services in Sri Lanka. We capture every moment with warmth, precision, and a personal touch from first frame to lifetime.</p>
        </div>

        <div class="footer-links">
            <h4>Explore</h4>
            <a href="/portfolio">Portfolio</a>
            <a href="/services">Services</a>
            <a href="/packages">Packages</a>
            <a href="/testimonials">Testimonials</a>
            <a href="/about">About Us</a>
            <a href="/contact">Contact</a>
        </div>

        <div class="footer-contact">
            <h4>Contact Us</h4>
            <p>+94 77 123 4567</p>
            <p>info@ashanrumaiz.lk</p>
            <p>Colombo, Sri Lanka</p>
        </div>
    </footer>

</div>
@endverbatim

<script src="https://unpkg.com/vue@3.4.38/dist/vue.global.prod.js"></script>
<script src="{{ asset('js/testimonials.js') }}"></script>
<script src="{{ asset('js/chatbot.js') }}"></script>
</body>
</html>
