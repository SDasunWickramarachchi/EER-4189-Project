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

            // ----- list of approved testimonials (GET /api/testimonials) -----
            testimonials: [],
            loading: true,
            loadError: false,

            // ----- submission form (POST /api/testimonials) -----
            form: { customer_name: "", customer_email: "", rating: 0, message: "" },
            errors: {},          // one message per field
            formError: "",       // general message (network error, too many tries...)
            submitting: false,
            submitted: false,
        };
    },

    computed: {
        averageRating() {
            if (!this.testimonials.length) return 0;
            const total = this.testimonials.reduce((sum, t) => sum + Number(t.rating || 0), 0);
            return total / this.testimonials.length;
        },
    },

    methods: {
        async loadTestimonials() {
            this.loading = true;
            this.loadError = false;

            try {
                const response = await fetch("/api/testimonials", {
                    headers: { Accept: "application/json" },
                });
                if (!response.ok) throw new Error("API answered with status " + response.status);

                const result = await response.json();
                this.testimonials = Array.isArray(result.data) ? result.data : [];
            } catch (err) {
                console.error("Could not load testimonials:", err);
                this.testimonials = [];
                this.loadError = true;
            } finally {
                this.loading = false;
            }
        },

        keyOf(t) {
            return t._id || t.id || t.customer_name + t.created_at;
        },

        // "2026-11-05T10:20:30.000000Z" -> "November 2026" ("" if no valid date)
        formatDate(value) {
            const d = new Date(value);
            return isNaN(d) ? "" : d.toLocaleDateString("en-GB", { month: "long", year: "numeric" });
        },

        // Same rules as the Laravel TestimonialController, so most mistakes are caught before sending
        validate() {
            const e = {};
            const name = this.form.customer_name.trim();
            const email = this.form.customer_email.trim();
            const message = this.form.message.trim();
            const rating = Number(this.form.rating);

            if (!name) e.customer_name = "Please enter your name.";
            else if (name.length > 255) e.customer_name = "Your name is too long.";

            if (!email) e.customer_email = "Please enter your email address.";
            else if (!/^\S+@\S+\.\S+$/.test(email)) e.customer_email = "Please enter a valid email address.";
            else if (email.length > 255) e.customer_email = "Your email address is too long.";

            if (!Number.isInteger(rating) || rating < 1 || rating > 5) {
                e.rating = "Please choose a rating from 1 to 5 stars.";
            }

            if (!message) e.message = "Please write your testimonial.";
            else if (message.length > 2000) e.message = "Your testimonial must be 2000 characters or fewer.";

            return e;
        },

        async submit() {
            if (this.submitting) return;

            this.formError = "";
            this.errors = this.validate();

            if (Object.keys(this.errors).length > 0) {
                // Move the keyboard focus to the first field with a problem
                this.$nextTick(() => {
                    const bad = document.querySelector('[aria-invalid="true"], .star-picker input');
                    if (bad) bad.focus();
                });
                return;
            }

            this.submitting = true;

            try {
                const response = await fetch("/api/testimonials", {
                    method: "POST",
                    headers: { "Content-Type": "application/json", Accept: "application/json" },
                    body: JSON.stringify({
                        customer_name: this.form.customer_name.trim(),
                        customer_email: this.form.customer_email.trim(),
                        rating: Number(this.form.rating),
                        message: this.form.message.trim(),
                    }),
                });

                if (response.ok) {
                    this.submitted = true;
                    this.form = { customer_name: "", customer_email: "", rating: 0, message: "" };
                    this.errors = {};
                } else if (response.status === 422) {
                    // Laravel sends { errors: { field: ["message", ...] } }
                    const result = await response.json().catch(() => ({}));
                    const serverErrors = result.errors || {};
                    const mapped = {};
                    for (const field in serverErrors) {
                        mapped[field] = Array.isArray(serverErrors[field]) ? serverErrors[field][0] : String(serverErrors[field]);
                    }
                    this.errors = mapped;
                    if (Object.keys(mapped).length === 0) {
                        this.formError = "Please check your details and try again.";
                    }
                } else if (response.status === 429) {
                    this.formError = "Too many submissions in a short time. Please wait a minute and try again.";
                } else {
                    this.formError = "Sorry, something went wrong on our side. Please try again later.";
                }
            } catch (err) {
                console.error("Could not submit testimonial:", err);
                this.formError = "We could not reach the server. Please check your connection and try again.";
            } finally {
                this.submitting = false;
            }
        },
    },

    mounted() {
        this.loadTestimonials();
    },
}).mount("#app");
