const { createApp } = Vue;

const FALLBACK_SERVICES = [
    {
        title: "Newborn & Six Months",
        text: "Capturing the delicate first chapters of life with a minimalist and emotive approach. We focus on the pure, unscripted moments between parents and their little ones, using soft natural light to create timeless portraits that feel as gentle as a lullaby.",
        image: "/images/service-newborn.jpg",
        alt: "Newborn baby wrapped in a blanket",
        band: "blue",
        button: "btn-pink",
        buttonText: "Inquire For Full Detail Package",
        link: "/packages",
    },
    {
        title: "Maternity",
        text: "Celebrating the strength and grace of motherhood. Our maternity sessions are designed to be an editorial experience, focusing on elegant silhouettes and the profound emotional connection of this transformative journey.",
        image: "/images/service-maternity.jpg",
        alt: "Expecting mother in a flowing white gown",
        band: "lilac",
        button: "btn-slate",
        buttonText: "Inquire For Full Detail Package",
        link: "/packages",
    },
    {
        title: "Events",
        text: "Documenting life's grandest celebrations with a cinematic eye. From intimate weddings to significant milestones, we capture the atmosphere, the details, and the raw emotions that make your event unforgettable.",
        image: "/images/service-events.jpg",
        alt: "Guests celebrating together at an event",
        band: "blue",
        button: "btn-pink",
        buttonText: "Inquire For Full Detail Package",
        link: "/packages",
    },
];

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
            services: FALLBACK_SERVICES,
        };
    },
    mounted() {
        this.loadServices();
    },
    methods: {
        resolveImage(raw, s) {
            if (!raw) return this.fallbackImage(s);
            return /^(https?:)?\/\//.test(raw) || raw.startsWith("/") ? raw : "/" + raw;
        },
        fallbackImage(s) {
            const text = ((s.name || s.title || "") + " " + (s.slug || "")).toLowerCase();
            if (text.includes("newborn") || text.includes("baby")) return "/images/service-newborn.jpg";
            if (text.includes("maternity")) return "/images/service-maternity.jpg";
            if (text.includes("portrait")) return "/images/portfolio/maternity-1.jpg";
            return "/images/service-events.jpg";
        },
        onImageError(event, s) {
            if (!event.target.dataset.fallbackApplied) {
                event.target.dataset.fallbackApplied = "1";
                event.target.src = this.fallbackImage(s);
            }
        },
        async loadServices() {
            try {
                const res = await fetch("/api/services", { headers: { Accept: "application/json" } });
                if (!res.ok) return;
                const json = await res.json();
                const list = Array.isArray(json.data) ? json.data : [];
                if (!list.length) return;

                this.services = list.map((s, i) => ({
                    title: s.name || "Photography Service",
                    text: s.description || "",
                    image: this.resolveImage(s.image_url || s.image, s),
                    alt: s.name || "Photography Service",
                    band: i % 2 === 0 ? "blue" : "lilac",
                    button: i % 2 === 0 ? "btn-pink" : "btn-slate",
                    buttonText: s.button_text || "Inquire For Full Detail Package",
                    link: s.button_link || "/packages",
                }));
            } catch (e) {
                // Keep fallback services if offline
            }
        },
    },
}).mount("#app");
