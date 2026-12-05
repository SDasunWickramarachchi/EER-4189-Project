// Contact form
(function () {
    'use strict';
    const overlay = document.getElementById('sent-overlay');
    const form = document.getElementById('contact-form');

    if (!form) {
        return;
    }

    const sentCard = document.getElementById('sent-card');
    const sendButton = document.getElementById('send-button');
    const formError = document.getElementById('form-error');
    const sendAnother = document.getElementById('send-another');

    const fields = {
        client_name: {
            input: document.getElementById('name'),
            error: document.getElementById('name-error')
        },
        client_email: {
            input: document.getElementById('email'),
            error: document.getElementById('email-error')
        },
        inquiry_type: {
            input: document.getElementById('subject'),
            error: document.getElementById('subject-error')
        },
        message: {
            input: document.getElementById('message'),
            error: document.getElementById('message-error')
        }
    };

    const requiredFields = [
        'client_name',
        'client_email',
        'message'
    ];

    // Display validation errors
    function setError(name, message) {
        const field = fields[name];

        if (!field) {
            return;
        }

        field.error.textContent = message || '';

        const fieldContainer = field.input.closest('.field');

        if (message) {
            fieldContainer.classList.add('has-error');
            field.input.setAttribute('aria-invalid', 'true');
        } else {
            fieldContainer.classList.remove('has-error');
            field.input.setAttribute('aria-invalid', 'false');
        }
    }

    // Validate form fields
    function validateField(name) {
        const value = fields[name].input.value.trim();
        let errorMessage = '';

        if (name === 'client_name') {
            if (value === '') {
                errorMessage = 'Please enter your full name.';
            } else if (value.length < 2) {
                errorMessage = 'Please enter at least 2 characters.';
            }
        }

        if (name === 'client_email') {
            const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

            if (value === '') {
                errorMessage = 'Please enter your email address.';
            } else if (!emailPattern.test(value)) {
                errorMessage = 'Please enter a valid email address.';
            }
        }

        if (name === 'message') {
            if (value === '') {
                errorMessage = 'Please write your message.';
            } else if (value.length < 10) {
                errorMessage = 'Please write at least 10 characters.';
            }
        }

        setError(name, errorMessage);

        return errorMessage === '';
    }

    // Resize the message box while typing
    const messageBox = fields.message.input;

    function resizeMessageBox() {
        messageBox.style.height = 'auto';
        messageBox.style.height = messageBox.scrollHeight + 'px';
    }

    messageBox.addEventListener('input', resizeMessageBox);

    // Check fields when the user enters information
    Object.keys(fields).forEach(function (name) {
        const input = fields[name].input;

        input.addEventListener('blur', function () {
            if (input.value.trim() !== '') {
                validateField(name);
            }
        });

        input.addEventListener('input', function () {
            const fieldContainer = input.closest('.field');

            if (fieldContainer.classList.contains('has-error')) {
                validateField(name);
            }

            formError.hidden = true;
        });
    });

      // Clear the form (it stays visible behind the popup)
    function resetForm() {
        form.reset();

        Object.keys(fields).forEach(function (name) {
            setError(name, '');
        });

        formError.hidden = true;
        resizeMessageBox();
    }

    // Open the "Message Sent" popup
    function showSuccessMessage() {
        resetForm();
        overlay.hidden = false;
        document.body.classList.add('modal-open');
        sentCard.focus();
        document.addEventListener('keydown', onPopupKey);
    }

    // Close the popup
    function closePopup() {
        overlay.hidden = true;
        document.body.classList.remove('modal-open');
        document.removeEventListener('keydown', onPopupKey);
        fields.client_name.input.focus();
    }

    // Esc closes the popup; Tab stays inside it
    function onPopupKey(event) {
        if (event.key === 'Escape') {
            closePopup();
            return;
        }

        if (event.key !== 'Tab') {
            return;
        }

        const buttons = sentCard.querySelectorAll('button');
        const first = buttons[0];
        const last = buttons[buttons.length - 1];

        if (event.shiftKey && (document.activeElement === first || document.activeElement === sentCard)) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    }

    // Close with ✕, "Send another message", or by clicking the dark background
    document.getElementById('sent-close').addEventListener('click', closePopup);
    sendAnother.addEventListener('click', closePopup);

    overlay.addEventListener('click', function (event) {
        if (event.target === overlay) {
            closePopup();
        }
    });

    // Submit the contact form
    form.addEventListener('submit', async function (event) {
        event.preventDefault();

        formError.hidden = true;

        let isValid = true;
        let firstInvalidField = null;

        for (const name of requiredFields) {
            if (!validateField(name)) {
                isValid = false;

                if (firstInvalidField === null) {
                    firstInvalidField = fields[name].input;
                }
            }
        }

        if (!isValid) {
            firstInvalidField.focus();
            return;
        }

        const csrfMeta = document.querySelector(
            'meta[name="csrf-token"]'
        );

        const csrfToken = csrfMeta ? csrfMeta.content : '';

        const formData = {
            client_name: fields.client_name.input.value.trim(),
            client_email: fields.client_email.input.value.trim(),
            inquiry_type: fields.inquiry_type.input.value.trim()
                || 'General Inquiry',
            message: fields.message.input.value.trim(),
            website: document.getElementById('website').value
        };

        sendButton.disabled = true;
        sendButton.textContent = 'Sending...';

        try {
            const response = await fetch('/api/inquiries', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify(formData)
            });

            let data = {};

            try {
                data = await response.json();
            } catch (error) {
                data = {};
            }

            if (response.ok) {
                showSuccessMessage();
                return;
            }

            // Handle server validation errors
            if (response.status === 422 && data.errors) {
                let firstInvalid = null;

                Object.keys(data.errors).forEach(function (name) {
                    const messages = data.errors[name];

                    const message = Array.isArray(messages)
                        ? messages[0]
                        : messages;

                    setError(name, message);

                    if (fields[name] && firstInvalid === null) {
                        firstInvalid = fields[name].input;
                    }
                });

                if (firstInvalid !== null) {
                    firstInvalid.focus();
                }

                return;
            }

            if (response.status === 429) {
                throw new Error(
                    'Too many messages sent. Please wait a minute and try again.'
                );
            }

            throw new Error(
                data.message ||
                'Your message could not be sent. Please try again.'
            );

        } catch (error) {
            if (error.message && error.message !== 'Failed to fetch') {
                formError.textContent = error.message;
            } else {
                formError.textContent =
                    'Could not reach the server. Please check your connection and try again.';
            }

            formError.hidden = false;

        } finally {
            sendButton.disabled = false;
            sendButton.textContent = 'Send Message';
        }
    });
})();