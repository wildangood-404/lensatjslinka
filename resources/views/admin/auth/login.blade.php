<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login Admin — LENSA TJSL INKA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        [x-cloak] { display: none !important; }
        * { box-sizing: border-box; }
        html, body { margin: 0; min-height: 100%; font-family: Poppins, sans-serif; }
        .admin-login {
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 30px;
            background: url('/images/admin-login-train.jpg') center / cover no-repeat;
        }
        .login-panel {
            width: 400px;
            min-height: 468px;
            padding: 43px 30px 25px;
            border-radius: 18px;
            background: rgba(220, 220, 220, .63);
            box-shadow: 0 3px 14px rgba(0, 0, 0, .14);
        }
        .inka-mark {
            width: 196px;
            height: 60px;
            margin: 0 auto 25px;
            background-image: url('/images/admin-login-reference.png');
            background-repeat: no-repeat;
            background-size: 1440px 748px;
            background-position: -622px -166px;
        }
        .login-panel h1 {
            margin: 0 0 56px;
            color: #050505;
            font-size: 32px;
            font-weight: 700;
            line-height: 1;
            text-align: center;
        }
        .field { margin-bottom: 17px; }
        .field label {
            display: block;
            margin-bottom: 2px;
            font-size: 14px;
            font-weight: 500;
            text-transform: uppercase;
        }
        .field input {
            width: 100%;
            height: 45px;
            padding: 0 18px;
            border: 1px solid #777;
            border-radius: 999px;
            outline: none;
            background: #fff;
            font: 500 15px Poppins, sans-serif;
        }
        .field-password { position: relative; }
        .field-password input { padding-right: 52px; }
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
        .field input:focus {
            border-color: #111;
            box-shadow: 0 0 0 3px rgba(255, 255, 255, .55);
        }
        .login-btn {
            display: block;
            margin: 23px auto 0;
            padding: 10px 27px;
            border: 0;
            border-radius: 999px;
            background: rgba(255, 255, 255, .34);
            box-shadow: 0 2px 7px rgba(0, 0, 0, .13);
            color: #fff;
            cursor: pointer;
            font: 500 19px Poppins, sans-serif;
        }
        .login-btn:hover { background: rgba(255, 255, 255, .48); }
        .login-error {
            margin: 8px 0 -8px;
            color: #b91c1c;
            font-size: 12px;
            font-weight: 600;
            text-align: center;
        }
        @media (max-width: 520px) {
            .admin-login { padding: 18px; }
            .login-panel { width: 100%; min-height: auto; padding: 34px 24px; }
            .login-panel h1 { margin-bottom: 36px; font-size: 27px; }
            .inka-mark { transform: scale(.9); }
        }
    </style>
</head>
<body>
    <main class="admin-login">
        <section class="login-panel">
            <div class="inka-mark" role="img" aria-label="INKA"></div>
            <h1>Admin Dashboard</h1>

            <form method="POST" action="{{ route('admin.login.store') }}">
                @csrf
                <div class="field">
                    <label for="username">Username</label>
                    <input id="username" name="username" value="{{ old('username') }}" required autofocus autocomplete="username">
                </div>
                <div class="field">
                    <label for="password">Password</label>
                    <div class="field-password" x-data="{ showPassword: false }">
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
                    </div>
                </div>
                @error('username')
                    <p class="login-error">{{ $message }}</p>
                @enderror
                <button class="login-btn" type="submit">Login</button>
            </form>
        </section>
    </main>
</body>
</html>
