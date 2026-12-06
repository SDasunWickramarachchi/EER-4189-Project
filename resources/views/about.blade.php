
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ashan Rumaiz Photography | About</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;700&family=Poppins:wght@300;400;500&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('css/about.css') }}">
    <link rel="stylesheet" href="{{ asset('css/chatbot.css') }}">
</head>
<body>

@verbatim
<div id="app">

    <<header class="site-header">
        <a href="/" class="logo">
            <img src="/images/logo.png" alt="Ashan Rumaiz Photography">
        </a>

        <nav class="main-nav">
            <a v-for="link in navLinks" :key="link.label" :href="link.href"
               :class="{ active: link.label === 'About' }">{{ link.label }}</a>
            <a href="/booking" class="btn btn-small">Book Now</a>
        </nav>
    </header>

    <main class="about-main">
        <section class="about-story">

            <div class="about-story-copy">
                <h1>
                    <span class="about-ten">10</span>
                    Years of Telling Real Stories!
                </h1>

                <p>
                    I'm Ashan, the person behind Ashan Rumaiz
                    Photography. I'm a photographer specializing in
                    weddings, events, maternity, newborns, and family
                    portraits across Sri Lanka.
                </p>

                <p>
                    Photography has been part of my life for over a
                    decade, and it's carried me through some of the most
                    meaningful moments - my own and the people I've had
                    the honor of photographing. I started out working
                    solo, learning to read light, people, and the small,
                    unguarded moments that make a photograph feel true.
                    Over the years, that solo work grew into a small
                    studio, but the way I approach every session
                    hasn't changed.
                </p>

                <p>
                    My approach is grounded in patience, honesty, and
                    making people feel comfortable in front of the
                    camera. Whether I'm photographing a wedding,
                    documenting the quiet anticipation of a maternity
                    session, or capturing the first sleepy days of a
                    newborn, my goal is always the same - to create
                    space for you to feel like yourself, so the moments
                    that unfold are real, not staged.
                </p>

                <p>
                    It's an honor to be trusted with these milestones,
                    and to preserve them as they actually happened.
                    Let's capture a moment in time, together.
                </p>

                <p class="about-signature">- Ashan Rumaiz</p>
            </div>

            <div class="about-photo-stack">
                <img
                    class="about-portrait"
                    src="/images/aboutFeaturedImage.jpeg"
                    alt="Ashan Rumaiz portrait"
                >

                <img
                    class="about-camera"
                    src="/images/aboutFeaturedImage2.jpeg"
                    alt="Photographer holding a camera"
                >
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
<script src="{{ asset('js/app.js') }}"></script>
<script src="{{ asset('js/chatbot.js') }}"></script>

</body>
</html>
