<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Admin | Ashan Rumaiz Photography</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <style>
        .box { max-width: 380px; margin: 4rem auto; padding: 1.8rem; background: #fff; border-radius: 8px; display: grid; gap: 1rem; }
        .box label { display: grid; gap: .3rem; font-size: .85rem; font-weight: 500; }
        .box input { padding: .6rem .8rem; border: 1px solid #c5b3c8; border-radius: 8px; font: inherit; }
        .err { color: #a33a4a; margin: 0; }
        [hidden] { display: none !important; }
    </style>
</head>
<body>

<form id="login" class="box">
    <h1>Admin Login</h1>
    <p class="err" id="err" hidden></p>
    <label>Email <input type="email" id="email" autocomplete="username" required></label>
    <label>Password <input type="password" id="password" autocomplete="current-password" required></label>
    <button class="btn" type="submit" id="btn">Sign in</button>
</form>

<div id="dash" class="box" hidden>
    <h1>Logged in</h1>
    <p id="who"></p>
    <button class="btn" id="logout" type="button">Sign out</button>
</div>

<script type="module">
import { initializeApp } from "https://www.gstatic.com/firebasejs/10.12.2/firebase-app.js";
import { getAuth, signInWithEmailAndPassword, signOut, onAuthStateChanged }
    from "https://www.gstatic.com/firebasejs/10.12.2/firebase-auth.js";

const auth = getAuth(initializeApp(@json(config('services.firebase.web'))));
const $ = (id) => document.getElementById(id);
const showError = (m) => { $("err").textContent = m; $("err").hidden = !m; };

$("login").addEventListener("submit", async (e) => {
    e.preventDefault();
    showError("");
    $("btn").disabled = true;
    try {
        await signInWithEmailAndPassword(auth, $("email").value, $("password").value);
    } catch (err) {
        showError("Incorrect email or password.");
    } finally {
        $("btn").disabled = false;
    }
});

$("logout").addEventListener("click", () => signOut(auth));

onAuthStateChanged(auth, async (user) => {
    if (!user) {
        $("dash").hidden = true;
        $("login").hidden = false;
        return;
    }
    try {
        const token = await user.getIdToken();
        const res = await fetch("/api/admin/login", {
            method: "POST",
            headers: { "Accept": "application/json", "Authorization": "Bearer " + token },
        });
        const data = await res.json();
        if (!res.ok) throw Object.assign(new Error(data.message), { status: res.status });
        $("who").textContent = "Signed in as " + data.admin.email;
        $("login").hidden = true;
        $("dash").hidden = false;
    } catch (err) {
        await signOut(auth);
        showError(err.status === 403 ? "This account is not an admin." : "Login failed: " + err.message);
    }
});
</script>
</body>
</html>