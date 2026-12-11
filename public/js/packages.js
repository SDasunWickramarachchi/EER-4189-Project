const { createApp } = Vue;

createApp({
    data() {
        return {
            navLinks: [
                { label: "Home",      href: "/" },
                { label: "Portfolio", href: "/portfolio" },
                { label: "Services",  href: "/services" },
                { label: "Packages",  href: "/packages" },
                { label: "About",     href: "/about" },
                { label: "Contact",   href: "/contact" },
            ],

            packages: [],        // filled from GET /api/packages
            loading: true,       // true while waiting for the API
            error: false,        // true if the API call failed
            brokenImages: {},    // remembers images that failed to load
        };
    },

    computed: {
        // Cheapest package first
        sortedPackages() {
            return [...this.packages].sort((a, b) => Number(a.price) - Number(b.price));
        },
    },

    methods: {
        // Ask the Laravel API for the active packages
        async loadPackages() {
            this.loading = true;
            this.error = false;

            try {
                const response = await fetch("/api/packages", {
                    headers: { Accept: "application/json" },
                });

                if (!response.ok) {
                    throw new Error("API answered with status " + response.status);
                }

                const result = await response.json();
                this.packages = Array.isArray(result.data) ? result.data : [];
            } catch (err) {
                console.error("Could not load packages:", err);
                this.packages = [];
                this.error = true;
            } finally {
                this.loading = false;
            }
        },

        // MongoDB ids arrive as "_id"
        keyOf(p) {
            return p._id || p.id || p.slug || p.name;
        },

        formatPrice(value) {
            const n = Number(value);
            return Number.isFinite(n) ? "LKR " + n.toLocaleString("en-US") : "Price on request";
        },

        featuresOf(p) {
            return Array.isArray(p.features) ? p.features : [];
        },

        fallbackImage(p) {
            const text = ((p.name || "") + " " + (p.slug || "") + " " + (p.description || "")).toLowerCase();
            if (text.includes("newborn") || text.includes("baby")) return "/images/service-newborn.jpg";
            if (text.includes("maternity")) return "/images/service-maternity.jpg";
            if (text.includes("event") || text.includes("birthday")) return "/images/service-events.jpg";
            return "/images/portfolio/events-1.jpg";
        },

        // Database stores "images/packages/x.jpg"; the browser needs a leading "/"
        imageUrl(p) {
            if (!p.image) return this.fallbackImage(p);
            return /^(https?:)?\/\//.test(p.image) || p.image.startsWith("/")
                ? p.image
                : "/" + p.image;
        },

        onImageError(event, p) {
            const fallback = this.fallbackImage(p);
            if (!event.target.dataset.fallbackApplied) {
                event.target.dataset.fallbackApplied = "1";
                event.target.src = fallback;
            }
        },

        // The booking page can read ?package=<id> to pre-select the package
        bookingLink(p) {
            return "/booking?package=" + encodeURIComponent(this.keyOf(p));
        },
    },

    mounted() {
        this.loadPackages();
    },
}).mount("#app");
