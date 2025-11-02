<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login — Duta Tunggal ERP</title>
    <link rel="stylesheet" href="/build/css/app.css">
    <style>
        body { font-family: system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial; background:#f7fafc; }
        .container { max-width:420px; margin:4rem auto; padding:2rem; background:#fff; border-radius:8px; box-shadow:0 6px 18px rgba(0,0,0,0.06);} 
        .brand { text-align:center; margin-bottom:1rem }
        label { display:block; font-size:0.9rem; margin-bottom:0.25rem }
        input[type="email"], input[type="password"] { width:100%; padding:0.6rem 0.75rem; border:1px solid #e2e8f0; border-radius:6px; margin-bottom:0.75rem }
        button { display:inline-block; background:#2563eb;color:#fff;padding:0.6rem 1rem;border-radius:6px;border:0 }
        .muted { color:#6b7280; font-size:0.9rem }
    </style>
</head>
<body>
<div class="container">
    <div class="brand">
        <h1>Duta Tunggal ERP</h1>
        <p class="muted">Admin / User login (development)</p>
    </div>

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div>
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>
        </div>

        <div>
            <label for="password">Password</label>
            <input id="password" type="password" name="password" required>
        </div>

        <div style="display:flex;align-items:center;justify-content:space-between;margin-top:0.5rem">
            <div class="muted"><a href="{{ route('password.request') }}">Forgot?</a></div>
            <button type="submit">Sign in</button>
        </div>
    </form>

    <p class="muted" style="margin-top:1rem">This is a minimal login page placeholder used during development. If you want the real Filament admin login, we can remove this file and let Filament register its native routes.</p>
</div>
</body>
</html>
