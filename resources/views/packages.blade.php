<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Packages | Ashan Rumaiz Photography</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;700&family=Poppins:wght@300;400;500&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('css/packages.css') }}">
    <link rel="stylesheet" href="{{ asset('css/chatbot.css') }}">
</head>
<body>

@verbatim
<div id="app">

    <header class="site-header">
        <a href="/" class="logo">
            <img src="/images/logo.png" alt="Ashan Rumaiz Photography">
        </a>

        <nav class="main-nav">
            <a v-for="link in navLinks" :key="link.label" :href="link.href"
               :class="{ active: link.label === 'Packages' }">{{ link.label }}</a>
            <a href="/booking" class="btn btn-small">Book Now</a>
        </nav>
    </header>

    <main>

        <section class="pkg-title">
            <h1>Our Packages</h1>
            <p>Simple, transparent photography packages for every story. Choose the one that fits your moment, then send us a booking request.</p>
        </section>

        <section class="pkg-section" aria-live="polite">

            <!-- 1. Loading: placeholder cards while the API answers -->
            <div v-if="loading" class="pkg-grid" aria-busy="true">
                <div class="pkg-card skeleton" v-for="n in 3" :key="n">
                    <div class="pkg-image"></div>
                    <div class="pkg-body">
                        <div class="sk-line sk-title"></div>
                        <div class="sk-line"></div>
                        <div class="sk-line"></div>
                        <div class="sk-line short"></div>
                    </div>
                </div>
            </div>

            <!-- 2. Error: the API could not be reached -->
            <div v-else-if="error" class="pkg-message" role="alert">
                <h2>We could not load the packages</h2>
                <p>Something went wrong while contacting the server. Please check your connection and try again.</p>
                <button type="button" class="btn" @click="loadPackages">Try Again</button>
            </div>

            <!-- 3. Empty: the API worked but there are no active packages -->
            <div v-else-if="packages.length === 0" class="pkg-message">
                <h2>No packages available yet</h2>
                <p>We are preparing our packages. Please contact us and we will be happy to help you directly.</p>
                <a href="/contact" class="btn">Contact Us</a>
            </div>

            <!-- 4. Packages from the API -->
            <div v-else class="pkg-grid">
                <article class="pkg-card" v-for="p in sortedPackages" :key="keyOf(p)"
                         :class="{ featured: p.is_featured }">

                    <div class="pkg-image">
                        <img v-if="imageUrl(p) && !brokenImages[keyOf(p)]"
                             :src="imageUrl(p)" :alt="p.name" loading="lazy"
                             @error="brokenImages[keyOf(p)] = true">
                        <span v-else class="pkg-placeholder" aria-hidden="true">&#10022;</span>
                        <span v-if="p.is_featured" class="pkg-badge">Most Popular</span>
                    </div>

                    <div class="pkg-body">
                        <h2>{{ p.name }}</h2>
                        <p class="pkg-duration" v-if="p.duration">{{ p.duration }}</p>
                        <p class="pkg-price">{{ formatPrice(p.price) }}</p>
                        <p class="pkg-desc" v-if="p.description">{{ p.description }}</p>

                        <ul class="pkg-features" v-if="featuresOf(p).length">
                            <li v-for="f in featuresOf(p)" :key="f">{{ f }}</li>
                        </ul>

                        <a :href="bookingLink(p)" class="btn pkg-btn">Book This Package</a>
                    </div>
                </article>
            </div>
        </section>

        <section class="booking-note">
            <h2>Booking Details</h2>
            <p>A 50% non-refundable deposit is required to secure your requested dates. The remaining balance is due prior to the delivery of final assets. Every booking request is reviewed and confirmed personally by the photographer.</p>
            <a href="/booking" class="btn btn-slate">Check Availability &amp; Book</a>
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

@include('partials.chatbot')

<script src="https://unpkg.com/vue@3.4.38/dist/vue.global.prod.js"></script>
<script src="{{ asset('js/packages.js') }}"></script>
<script src="{{ asset('js/chatbot.js') }}"></script>
</body>
</html>
