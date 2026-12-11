# Cross-test: Dilshari's inquiry, admin login and 2FA

Do the tests in order. Write PASS or FAIL next to each one. Use a browser for pages and Thunder Client for APIs.
Before you start: `php artisan config:clear` then `php artisan ashan:check` (fix any red PROBLEM first).

## What exists in the code (checked)
| Feature | Where | Status |
|---|---|---|
| Inquiry form API | `POST /api/inquiries` (Walisignhe's InquiryController, **not** in Dilshari's zip) | exists |
| Admin login (Firebase email + password) | Dilshari: `/admin` page, `POST /api/admin/login`, `GET /api/admin/me` | exists |
| 2FA (second step after the password) | nowhere | **NOT BUILT** (see test C) |

## A. Inquiry
A1. Valid inquiry. POST `http://127.0.0.1:8000/api/inquiries`, header `Accept: application/json`, JSON body:
`{"client_name":"Test User","client_email":"you@gmail.com","message":"I would like a wedding quote please","session_date":"2027-01-20"}`
Expect **201**, `status: success`, a `reference_number`. In Atlas > Browse Collections > `inquiries` a new document with `status: new`.
(If the document is NOT in Atlas, `.env` still says `DB_CONNECTION=sqlite`; set `mongodb`.)
A2. Emails. Within a minute you should receive the customer acknowledgement, and ADMIN_ALERT_EMAIL gets the alert (Hemal's Brevo code).
A3. Bad data. Send an empty body: expect **422** with messages. Send `message` shorter than 10 characters: 422. Send `session_date` in the past: 422. `client_email: "abc"`: 422.
A4. Spam trap. Send a valid body plus `"website":"x"`: expect 201 but NO new document in Atlas (hidden field for bots).
A5. Throttle. Send 6 valid inquiries within one minute: the 6th gives **429**.
A6. Dashboard. Open `GET /api/admin/dashboard-summary` (with `X-Admin-Key`): the new inquiry is counted under new inquiries.
A7. Safety. Send `client_name` = `<script>alert(1)</script>Bob`: it is stored as text; in the admin screens it must show as text, never run.

## B. Admin login (Firebase)
Needs `.env`: `FIREBASE_PROJECT_ID`, the web config keys, `ADMIN_EMAIL` (your email, as Dilshari said), then `php artisan db:seed --class=AdminSeeder`.
B1. `ashan:check` shows FIREBASE_PROJECT_ID and ADMIN_EMAIL set.
B2. Open `/admin`. Sign in with the admin email + correct password: expect "Signed in as <email>".
B3. Wrong password: "Incorrect email or password." and nothing else happens.
B4. A Firebase user that is NOT in the admins collection: "This account is not an admin." (403).
B5. API without token: `GET /api/admin/me` with no header: **401**. With garbage `Bearer abc`: **401**.
B6. With a real token (after login, open browser DevTools > Network, click the `login` request and copy the Authorization header value after "Bearer "):
`GET /api/admin/me` = 200; `GET /api/admin/dashboard-summary` with `Authorization: Bearer <token>` = **200** (Hemal's admin APIs accept real admin logins).
B7. Same dashboard-summary call with a token of a non-admin user: **403/401**, never 200.
B8. Brute force: 11 wrong `POST /api/admin/login` in one minute: **429**.
B9. Logout then press Back: the admin panel must not show.
Update (login is now integrated): `/admin/login` signs in with Firebase and the admin pages send the real Firebase token, so after one login
`/admin/inquiries`, `/admin/chatbot-settings`, `/admin/reviews` etc. open without asking again, and the teammates' admin APIs (`/api/admin/inquiries`, bookings, settings)
are protected by the same login. Test it: B-extra. After login open `/admin/chatbot-settings`: no second login. `GET /api/admin/inquiries` with no token: **401**.
Note: `GET /api/admin/dashboard` is the team's dashboard page API (login only). Hemal's numbers are at `GET /api/admin/dashboard-summary` (login or X-Admin-Key).

## C. 2FA
C1. Open Firebase console > Authentication > Sign-in method > "Multi-factor authentication". If it is OFF, there is nothing to test yet.
C2. Finding: even if turned ON, Dilshari's `/admin` page cannot finish a 2FA login. After the password Firebase throws
`auth/multi-factor-auth-required`; her code catches every error and shows "Incorrect email or password.". So an admin with 2FA is locked out.
C3. Finding: the server (`FirebaseTokenVerifier`) does not check whether the token was issued after a second factor
(the token claim `firebase.sign_in_second_factor`). So the server cannot tell the difference.
C4. What Dilshari needs to add (give her this): in `admin.blade.php` import `getMultiFactorResolver`, `PhoneAuthProvider`, `PhoneMultiFactorGenerator`
(or `TotpMultiFactorGenerator`), catch `auth/multi-factor-auth-required`, ask for the code, call `resolver.resolveSignIn(...)`;
and in `FirebaseTokenVerifier::verify` require `$claims['firebase']['sign_in_second_factor']` to be set when 2FA is switched on.
Mark C as "not implemented" in the report unless she adds this.
