// Shared Firebase setup for all admin pages (login + guard).
import { initializeApp } from "https://www.gstatic.com/firebasejs/10.12.2/firebase-app.js";
import {
    getAuth,
    signInWithEmailAndPassword,
    signOut,
    onAuthStateChanged,
    setPersistence,
    browserLocalPersistence,
        browserSessionPersistence,
    sendPasswordResetEmail,
} from "https://www.gstatic.com/firebasejs/10.12.2/firebase-auth.js";

export const auth = getAuth(initializeApp(window.FIREBASE_CONFIG || {}));

export const HINT_KEY = "admin_signed_in";

export function setHint(remember) {
    clearHint();
    try { (remember ? localStorage : sessionStorage).setItem(HINT_KEY, "1"); } catch (e) {}
}

export function clearHint() {
    try { localStorage.removeItem(HINT_KEY); } catch (e) {}
    try { sessionStorage.removeItem(HINT_KEY); } catch (e) {}
}

export function currentUser() {
    return new Promise((resolve) => {
        const stop = onAuthStateChanged(auth, (user) => { stop(); resolve(user); });
    });
}

export async function idToken() {
    const user = auth.currentUser || await currentUser();
    return user ? user.getIdToken() : null;
}

export async function verifyAdmin(user) {
    const res = await fetch("/api/admin/login", {
        method: "POST",
        headers: { "Accept": "application/json", "Authorization": "Bearer " + await user.getIdToken() },
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
        throw Object.assign(new Error(data.message || "Login failed."), { status: res.status });
    }
    return data.admin;
}

export async function signIn(email, password, remember) {
    await setPersistence(auth, remember ? browserLocalPersistence : browserSessionPersistence);
    const cred = await signInWithEmailAndPassword(auth, email, password);
    return cred.user;
}

export function sendResetEmail(email) {
    return sendPasswordResetEmail(auth, email);
}

export async function logout() {
    clearHint();
    try { await signOut(auth); } catch (e) {}
}