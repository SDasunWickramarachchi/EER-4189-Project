import { signIn, verifyAdmin, logout, setHint, currentUser } from "./admin-firebase.js";

const DASHBOARD_URL = "/admin/dashboard";

function nextUrl() {
    const next = new URLSearchParams(window.location.search).get("next");
    const insideAdmin = next && /^\/admin(\/|\?|$)/.test(next) && next.indexOf("//") === -1;
    const isLoginPage = next && /^\/admin(\/(login|forgot-password))?\/?(\?|$)/.test(next);
    return insideAdmin && !isLoginPage ? next : DASHBOARD_URL;
}

const form = document.getElementById("login-form");
const errorBox = document.getElementById("error-message");
const button = document.getElementById("login-button");
const email = document.getElementById("email");
const password = document.getElementById("password");
const emailError = document.getElementById("email-error");
const passwordError = document.getElementById("password-error");
const rememberBox = form.querySelector('input[name="remember"]');

function showError(message) {
    errorBox.textContent = message;
    errorBox.hidden = false;
}

function clearError() {
    errorBox.textContent = "";
    errorBox.hidden = true;
}

function setBusy(busy, label) {
    button.disabled = busy;
    button.textContent = busy ? label : "Login";
}

function validateEmail() {
    const value = email.value.trim();
    let msg = "";
    if (value === "") msg = "Please enter your email address.";
    else if (!email.validity.valid) msg = "Please enter a valid email address.";
    emailError.textContent = msg;
    email.classList.toggle("input-error", !!msg);
    return !msg;
}

function validatePassword() {
    const msg = password.value.trim() === "" ? "Please enter your password." : "";
    passwordError.textContent = msg;
    password.classList.toggle("input-error", !!msg);
    return !msg;
}

function firebaseMessage(err) {
    switch (err && err.code) {
        case "auth/invalid-credential":
        case "auth/wrong-password":
        case "auth/user-not-found":
        case "auth/invalid-email":
            return "Incorrect email or password.";
        case "auth/too-many-requests":
            return "Too many attempts. Please wait a moment and try again.";
        case "auth/network-request-failed":
            return "Could not reach the server. Please check your connection.";
        case "auth/user-disabled":
            return "This account has been disabled.";
        default:
            return null;
    }
}

async function finishLogin(user, remember) {
    try {
        await verifyAdmin(user);
        setHint(remember);
        window.location.replace(nextUrl());
    } catch (err) {
        await logout();
        showError(err.status === 403 ? "This account is not an admin." : "Login failed: " + err.message);
        setBusy(false);
    }
}

email.addEventListener("input", () => { validateEmail(); clearError(); });
password.addEventListener("input", () => { validatePassword(); clearError(); });

form.addEventListener("submit", async (event) => {
    event.preventDefault();
    clearError();

    const emailOk = validateEmail();
    const passwordOk = validatePassword();
    if (!emailOk || !passwordOk) {
        (emailOk ? password : email).focus();
        return;
    }

    const remember = rememberBox ? rememberBox.checked : false;
    setBusy(true, "Signing in...");

    let user;
    try {
        user = await signIn(email.value.trim(), password.value, remember);
    } catch (err) {
        showError(firebaseMessage(err) || "Login failed. Please try again.");
        setBusy(false);
        return;
    }
    await finishLogin(user, remember);
});

currentUser().then((user) => {
    if (!user || button.disabled) return;
    let remember = false;
    try { remember = !!localStorage.getItem("admin_signed_in"); } catch (e) {}
    setBusy(true, "Signing in...");
    finishLogin(user, remember);
});