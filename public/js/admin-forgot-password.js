import { sendResetEmail } from "./admin-firebase.js";

const RESEND_SECONDS = 45;

const requestView = document.getElementById("request-view");
const sentView = document.getElementById("sent-view");
const form = document.getElementById("forgot-form");
const emailInput = document.getElementById("email");
const emailError = document.getElementById("email-error");
const errorBox = document.getElementById("error-message");
const sendButton = document.getElementById("send-button");

const sentTitle = document.getElementById("sent-title");
const sentEmail = document.getElementById("sent-email");
const sentEmailInput = document.getElementById("sent-email-input");
const resendButton = document.getElementById("resend-button");
const resendError = document.getElementById("resend-error");
const resendStatus = document.getElementById("resend-status");

let currentEmail = "";
let timerId = null;

function showBox(box, message) {
    box.textContent = message;
    box.hidden = false;
}

function hideBox(box) {
    box.textContent = "";
    box.hidden = true;
}

function validateEmail() {
    const value = emailInput.value.trim();
    let msg = "";
    if (value === "") msg = "Please enter your email address.";
    else if (!emailInput.validity.valid) msg = "Please enter a valid email address.";
    emailError.textContent = msg;
    emailInput.classList.toggle("input-error", !!msg);
    return !msg;
}

function firebaseMessage(err) {
    switch (err && err.code) {
        case "auth/invalid-email":
            return "Please enter a valid email address.";
        case "auth/too-many-requests":
            return "Too many requests. Please wait a moment and try again.";
        case "auth/network-request-failed":
            return "Could not reach the server. Please check your connection.";
        default:
            return "Could not send the reset link. Please try again.";
    }
}

async function requestResetLink(email) {
    try {
        await sendResetEmail(email);
    } catch (err) {
        if (err && err.code === "auth/user-not-found") return;
        throw new Error(firebaseMessage(err));
    }
}

function startCountdown() {
    let remaining = RESEND_SECONDS;
    const update = () => { resendButton.textContent = "Resend link (available in " + remaining + "s)"; };

    clearInterval(timerId);
    resendButton.disabled = true;
    update();

    timerId = setInterval(() => {
        remaining -= 1;
        if (remaining <= 0) {
            clearInterval(timerId);
            resendButton.disabled = false;
            resendButton.textContent = "Resend link";
        } else {
            update();
        }
    }, 1000);
}

function showSentView(email) {
    requestView.hidden = true;
    sentView.hidden = false;
    sentEmail.textContent = email;
    sentEmailInput.value = email;
    hideBox(resendError);
    resendStatus.textContent = "";
    startCountdown();
    sentTitle.focus();
}

emailInput.addEventListener("input", () => {
    validateEmail();
    hideBox(errorBox);
});

form.addEventListener("submit", async (event) => {
    event.preventDefault();
    hideBox(errorBox);

    if (!validateEmail()) {
        emailInput.focus();
        return;
    }

    currentEmail = emailInput.value.trim();
    sendButton.disabled = true;
    sendButton.textContent = "Sending...";

    try {
        await requestResetLink(currentEmail);
        showSentView(currentEmail);
    } catch (error) {
        showBox(errorBox, error.message);
    } finally {
        sendButton.disabled = false;
        sendButton.textContent = "Send Reset Link";
    }
});

resendButton.addEventListener("click", async () => {
    hideBox(resendError);
    resendStatus.textContent = "";
    resendButton.disabled = true;
    resendButton.textContent = "Sending...";

    try {
        await requestResetLink(currentEmail);
        resendStatus.textContent = "A new link has been sent.";
        startCountdown();
    } catch (error) {
        showBox(resendError, error.message);
        resendButton.disabled = false;
        resendButton.textContent = "Resend link";
    }
});