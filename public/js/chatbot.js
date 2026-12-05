const { createApp: createChatApp } = Vue;

const CONTACT = {
    phone: "+94 77 949 0255",
    email: "ashanrumaiz@gmail.com",
    place: "Negombo, Sri Lanka",
};
// The server routes (Hemal's chatbot API) exist, so the widget now uses them:
//   config       -> bot name, greeting and the ACTIVE answers the admin manages
//   availability -> checks a date the visitor types (YYYY-MM-DD)
//   log          -> saves each chat turn for the admin conversations and stats
// If the server cannot be reached the built-in answers below keep working.
const USE_SERVER_ANSWERS = true;
const CONFIG_URL = "/api/chatbot/config";
const AVAILABILITY_URL = "/api/chatbot/availability";
const LOG_URL = "/api/chatbot/log";



createChatApp({
    data() {
        return {
            open: false,
            draft: "",
            botName: "Ashan Rumaiz Photography",
            calendarCheck: false,   // switched on by the server settings
            sessionId: "s" + Date.now().toString(36) + Math.random().toString(36).slice(2, 10),
            messages: [
                { from: "bot", text: "Hi! I'm the Ashan Rumaiz Photography assistant. How can I help you today?" },
            ],

            quickQuestions: ["What services do you offer?", "How do I book?", "How can I contact you?"],

            replies: [
                {
                    keys: ["service", "offer", "what do you do", "shoot"],
                    text: "We photograph weddings and couples, maternity and newborn sessions, portraits and lifestyle, and events and invitations.",
                    link: { label: "See our services", href: "/services" },
                },
                {
                    keys: ["wedding", "couple"],
                    text: "We cover weddings and couples with natural, timeless photos, from the preparation to the last dance.",
                    link: { label: "View the portfolio", href: "/portfolio" },
                },
                {
                    keys: ["maternity", "newborn", "baby", "pregnan"],
                    text: "Our maternity and newborn sessions are gentle and relaxed, using soft natural light to create timeless portraits.",
                    link: { label: "See our services", href: "/services" },
                },
                {
                    keys: ["event", "birthday", "party", "invitation"],
                    text: "We photograph birthdays, celebrations and corporate events, capturing the atmosphere and the details as they unfold.",
                    link: { label: "See our services", href: "/services" },
                },
                {
                    keys: ["inquiry", "inquire", "enquiry", "question", "quote", "message"],
                    text: "You can send us an inquiry with your date, location and the type of session, and we will reply by email.",
                    link: { label: "Send an inquiry", href:"/contact"},
                },
                {
                    keys: ["price", "cost", "package", "rate", "how much", "charge"],
                    text: "Pricing depends on the type of session. Please send an inquiry to get the full details of the package that suits you.",
                    link: { label: "View packages", href: "/packages" },
                },
                {
                    keys: ["book", "deposit", "payment", "pay", "reserve", "date"],
                    text: "A 50% non-refundable deposit is required to secure your date. The remaining balance is due before the final photos are delivered.",
                    link: { label: "Book now", href: "/booking" },
                },
                {
                    keys: ["contact", "phone", "call", "email", "number", "reach"],
                    text: `You can reach us on ${CONTACT.phone} or at ${CONTACT.email}.`,
                    link: { label: "Contact page", href: "/contact" },
                },
                {
                    keys: ["where", "location", "address", "sri lanka", "colombo", "travel"],
                    text: `We are based in ${CONTACT.place}.`,
                },
                {
                    keys: ["about", "who", "experience", "years"],
                    text: "Ashan Rumaiz Photography has spent over ten years telling real stories through photos across Sri Lanka.",
                    link: { label: "Read the story", href: "/about" },
                },
                {
                    keys: ["thank"],
                    text: "You're welcome! Let me know if there is anything else I can help with.",
                },
            ],

            greeting: "Hello! What would you like to know about our photography?",
            fallback: {
                text: "I'm not sure about that one. You can ask about our services, booking or contact details, or send us a message and we will reply.",
                link: { label: "Contact us", href: "/contact" },
            },
        };
    },

    mounted() {
        if (USE_SERVER_ANSWERS) this.loadConfig();
    },

    methods: {
        toggle() { this.open = !this.open; },

        ask(question) {
            this.draft = question;
            this.send();
        },

        async send() {
            const text = this.draft.trim();
            if (!text) return;

            this.messages.push({ from: "user", text });
            this.draft = "";
            this.scrollDown();

            const started = Date.now();
            let reply;
            let event = "message";

            const dateMatch = text.match(/\b(\d{4}-\d{2}-\d{2})\b/);
            if (this.calendarCheck && dateMatch) {
                reply = await this.checkDate(dateMatch[1]);
                event = "availability";
            } else if (this.calendarCheck && /\b(availab\w*|free date|check date)\b/i.test(text)) {
                reply = { text: "Sure! Type the date you have in mind like this: 2027-01-20 and I will check it." };
            } else {
                reply = this.findReply(text);
            }

            await new Promise(resolve => setTimeout(resolve, 400));
            this.messages.push({ from: "bot", ...reply });
            this.scrollDown();

            this.track({ event, user_text: text, bot_text: reply.text, reply_ms: Date.now() - started });
        },

        async checkDate(date) {
            try {
                const response = await fetch(AVAILABILITY_URL + "?date=" + encodeURIComponent(date), {
                    headers: { "Accept": "application/json" },
                });
                const data = await response.json().catch(() => ({}));
                if (response.status === 422) {
                    const msg = data.errors && data.errors.date && data.errors.date[0];
                    return { text: msg || "Please type a date like 2027-01-20 (today or later)." };
                }
                if (!response.ok || !data.message) return this.fallback;
                return data.available
                    ? { text: data.message, link: { label: "Book this date", href: "/booking" } }
                    : { text: data.message };
            } catch (e) {
                return this.fallback;
            }
        },

        // Saves one chat turn. Never blocks or breaks the chat if it fails.
        track(payload) {
            if (!USE_SERVER_ANSWERS) return;
            try {
                fetch(LOG_URL, {
                    method: "POST",
                    headers: { "Accept": "application/json", "Content-Type": "application/json" },
                    body: JSON.stringify({ session_id: this.sessionId, ...payload }),
                    keepalive: true,
                }).catch(() => {});
            } catch (e) {
            }
        },

        async loadConfig() {
            try {
                const response = await fetch(CONFIG_URL, { headers: { "Accept": "application/json" } });
                if (!response.ok) return;

                const result = await response.json();
                const config = result.data || result;
                if (config.bot_name) this.botName = config.bot_name;
                this.calendarCheck = !!config.calendar_check;
                if (config.greeting) {
                    this.greeting = config.greeting;
                    // Only replace the opening line if the visitor has not started chatting yet.
                    if (this.messages.length === 1) this.messages[0].text = config.greeting;
                }
                const answers = (config.answers || []).filter(a => a.is_active !== false);
                if (!answers.length) return;

                this.replies = answers.map(a => ({
                    question: a.question,
                    keys: (a.keywords || []).map(k => String(k).toLowerCase()),
                    text: a.answer,
                    link: a.link_url ? { label: a.link_label || "Learn more", href: a.link_url } : undefined,
                }));
                this.quickQuestions = answers.slice(0, 3).map(a => a.question);
            } catch (e) {
            }
        },

        findReply(text) {
            const t = text.toLowerCase().trim();

            const exact = this.replies.find(r => r.question && r.question.toLowerCase() === t);
            if (exact) return { text: exact.text, link: exact.link };

            if (/\b(hi|hello|hey)\b/.test(t)) return { text: this.greeting };

            for (const r of this.replies) {
                if (r.keys.some(k => t.includes(k))) return { text: r.text, link: r.link };
            }
            return this.fallback;
        },

        scrollDown() {
            this.$nextTick(() => {
                const el = this.$refs.messages;
                if (el) el.scrollTop = el.scrollHeight;
            });
        },
    },
}).mount("#chatbot");