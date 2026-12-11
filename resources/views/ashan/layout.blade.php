<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin') | Ashan Rumaiz Photography</title>

    {{--
        FALLBACK admin layout, used only when the team's layout (layouts.admin, Walisignhe) is not in the project.
        The admin pages choose automatically: team layout if it exists, this one if not.
    --}}
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Source+Serif+4:wght@400;500&display=swap">
    <link rel="stylesheet" href="{{ asset('css/ashan-admin.css') }}">
    @stack('styles')
</head>
<body class="ashan-body">
    <header class="ashan-top">
        <strong class="ashan-brand">Ashan Rumaiz Photography <span>Admin</span></strong>
        <nav aria-label="Admin pages">
            <a href="/admin/portfolio" class="{{ request()->is('admin/portfolio*') ? 'active' : '' }}">Portfolio</a>
            <a href="/admin/reviews" class="{{ request()->is('admin/reviews*') ? 'active' : '' }}">Reviews</a>
        </nav>
        <button type="button" class="ashan-signout" id="ashan-signout">Sign out</button>
    </header>

    <p class="ashan-banner">Temporary layout. When the team's admin layout is added to this project, these pages use it automatically.</p>

    <main class="ashan-main">
        @yield('content')
    </main>

    {{-- Shown when there is no admin key yet --}}
    <dialog id="ashan-key-dialog" class="ashan-key">
        <div class="ashan-key-box" id="ashan-key-box" role="group" aria-labelledby="ashan-key-title">
            <h2 id="ashan-key-title">Admin key</h2>
            <p>Paste the <b>ADMIN_API_KEY</b> from your <code>.env</code> file. This is a temporary sign-in until the real admin login is connected.</p>
            <input type="password" id="ashan-key-input" autocomplete="off" aria-label="Admin key">
            <p class="ashan-key-error" id="ashan-key-error" hidden></p>
            <button type="button" id="ashan-key-save">Continue</button>
        </div>
    </dialog>

    <script src="{{ asset('js/ashan-admin-auth.js') }}"></script>
    @stack('scripts')
</body>
</html>
