<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">

        <title>Admin Login | Ashan Rumaiz Photography</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https:/fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
        
        <link rel="stylesheet" href="{{ asset('css/admin-login.css') }}">
    </head>
<body>
    
    <main class="login-page">
        
        <section class="login-image">
            <img src="{{ asset('images/admin-login.jpg') }}" alt="Photogrpher">
        </section>

        <section class="login-panel">
            <div class="login-content"> 

                <header class="login-header">
                    <h1>Admin Login</h1>
                    <p>Enter your studio credentials to manage bookings, portfolio and client enquiries.</p>
                </header>

                <div id="error-message" class="error-message"role="alert" hidden></div>

                <form id="login-form" novalidate>
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" placeholder="name@exmaple.com" autocomplete="username" required>
                        <small class="field-error" id="email-error"></small>
                    </div>

                    <div class="form-group">
                        <label forr="passowrd">Password</label>
                        <input type="password" id="password" name="password" placeholder="Enter your password" autocomplete="current-password" required>
                        <small class="field-error" id="password-error"></small>
                    </div>


                    <div class="form-options">
                       <label class="remember-option">
    <input type="checkbox" name="remember" value="1">
    <span>Remember me</span>
</label>
                        <a href="{{ url('/admin/forgot-password') }}" class="forgot-link">Forgot Password?</a>
                    </div>

                    <button type="submit" id="login-button" class="login-button">Login</button>
                </form>

            </div>
        </section>

    </main>

   <script>window.FIREBASE_CONFIG = @json(config('services.firebase.web'));</script>
<script type="module" src="{{ asset('js/admin-login.js') }}"></script>
    

</body>
</html>

