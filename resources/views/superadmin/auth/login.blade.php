<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login Super Admin — LENSA TJSL INKA</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        [x-cloak] { display: none !important; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: Poppins, sans-serif; }
        .login {
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 28px;
            background: linear-gradient(#0004, #0004), url('/images/admin-login-train.jpg') center / cover;
        }
        .panel {
            width: 396px;
            min-height: 470px;
            padding: 42px 30px 25px;
            border-radius: 16px;
            background: #dcdcdca8;
            box-shadow: 0 4px 18px #0003;
        }
        .inka-mark {
            width: 196px;
            height: 60px;
            margin: 0 auto 20px;
            background-image: url('/images/admin-login-reference.png');
            background-repeat: no-repeat;
            background-size: 1440px 748px;
            background-position: -622px -166px;
        }
        .panel h1 { margin: 0 0 52px; font-size: 27px; text-align: center; }
        .field { display: block; margin: 17px 0; font-size: 13px; text-transform: uppercase; }
        .field input {
            display: block;
            width: 100%;
            height: 45px;
            margin-top: 4px;
            padding: 0 18px;
            border: 1px solid #777;
            border-radius: 999px;
            font: inherit;
        }
        .field-password { position: relative; display: block; margin-top: 4px; }
        .field-password input { margin-top: 0; padding-right: 52px; }
        .field-password button {
            position: absolute;
            top: 50%;
            right: 9px;
            display: grid;
            width: 36px;
            height: 36px;
            place-items: center;
            transform: translateY(-50%);
            border: 0;
            border-radius: 50%;
            background: transparent;
            color: #475569;
            cursor: pointer;
        }
        .field-password button:hover { color: #111827; }
        .field-password svg { width: 20px; height: 20px; }
        .login-button {
            display: block;
            margin: 25px auto 0;
            padding: 10px 28px;
            border: 0;
            border-radius: 999px;
            background: #ffffff66;
            color: #fff;
            cursor: pointer;
            font: inherit;
            font-size: 18px;
        }
        .error { color: #b91c1c; font-size: 12px; text-align: center; }
    </style>
</head>
<body>
    <main class="login">
        <section class="panel">
            <div class="inka-mark" role="img" aria-label="INKA"></div>
            <h1>SuperAdmin Dashboard</h1>

            <form method="POST" action="{{ route('superadmin.login.store') }}">
                @csrf
                <label class="field">
                    Username
                    <input name="username" value="{{ old('username') }}" required autofocus autocomplete="username">
                </label>
                <div class="field">
                    <label for="password">Password</label>
                    <span class="field-password" x-data="{ showPassword: false }">
                        <input id="password" type="password" :type="showPassword ? 'text' : 'password'" name="password" required autocomplete="current-password">
                        <button
                            type="button"
                            data-password-toggle
                            @click="showPassword = !showPassword"
                            :aria-label="showPassword ? 'Sembunyikan password' : 'Lihat password'"
                            :title="showPassword ? 'Sembunyikan password' : 'Lihat password'"
                            :aria-pressed="showPassword"
                        >
                            <svg x-cloak x-show="!showPassword" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.75"/></svg>
                            <svg x-cloak x-show="showPassword" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.2A10.9 10.9 0 0 1 12 5c6 0 9.5 7 9.5 7a16 16 0 0 1-3.2 4.1M6.6 6.6C4.4 8.1 2.9 10.1 2 12c0 0 3.5 7 10 7 1 0 2-.2 2.9-.6"/></svg>
                        </button>
                    </span>
                </div>
                @if ($errors->any())
                    <p class="error">{{ $errors->first() }}</p>
                @endif
                <button class="login-button" type="submit">Login</button>
            </form>
        </section>
    </main>
</body>
</html>
