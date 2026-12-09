<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Login pengguna LENSA TJSL INKA">
    <title>Login — LENSA TJSL INKA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        [x-cloak]{display:none!important}
        *{box-sizing:border-box}
        body{margin:0;background:#fff;font-family:Poppins,sans-serif}
        .public-login{display:grid;min-height:100vh;place-items:center;padding:28px;background-image:url("{{ asset('images/Backgrpund Login2.jpeg') }}");background-size:cover;background-position:center;background-repeat:no-repeat}
        .public-login-card{width:min(100%,495px);border:1px solid rgba(226,232,240,.8);border-radius:18px;background:rgba(255,255,255,.95);padding:28px 34px 26px;box-shadow:0 20px 25px -5px rgba(148,163,184,.6),0 8px 10px -6px rgba(148,163,184,.6)}
        .public-login-field{display:block;margin-top:15px;color:#111827;font-size:16px;font-weight:500}
        .public-login-field input{display:block;width:100%;height:57px;margin-top:8px;border:1px solid #cbd5e1;border-radius:999px;background:#f8fafc;padding:9px 22px;color:#111827;font:inherit;outline:none}
        .public-login-password{position:relative;display:block;margin-top:8px}.public-login-password input{margin-top:0;padding-right:60px}.public-login-password button{position:absolute;top:50%;right:9px;display:grid;place-items:center;width:38px;height:38px;transform:translateY(-50%);border:0;border-radius:50%;background:transparent;padding:8px;color:#111827;cursor:pointer}.public-login-password svg{width:20px;height:20px}
        .public-login-field input:focus{border-color:#17233f;box-shadow:0 0 0 3px rgba(23,35,63,.14)}
        .public-login-submit{display:block;min-width:137px;margin:27px auto 0;border:0;border-radius:999px;background:#17233f;padding:12px 28px;color:#fff;font:500 21px Poppins,sans-serif;cursor:pointer}
        .public-login-submit:hover{background:#243451}
        .public-login-error{margin:15px 0 0;color:#c81e1e;font-size:13px;font-weight:500;text-align:center}

        @media(max-width:600px){
            .public-login{padding:18px}
            .public-login-card{padding:25px 22px}
            .public-login-field{font-size:14px}
            .public-login-field input{height:50px}
            .public-login-submit{font-size:18px}
        }
    </style>
</head>
<body>
    <main class="public-login">
        <form method="POST" action="{{ route('login.store') }}" class="public-login-card">
            @csrf

            <video
                src="{{ asset('images/logo/1203.mp4') }}"
                autoplay
                loop
                muted
                playsinline
                preload="auto"
                aria-label="LENSA TJSL INKA"
                class="mx-auto mb-5 block h-16 w-auto rounded-lg object-contain mix-blend-multiply md:h-20"
            >
                <img
                    src="{{ asset('images/logo/lensa-tjsl-inka.png') }}"
                    alt="LENSA TJSL INKA"
                    class="mx-auto h-16 w-auto object-contain md:h-20"
                >
            </video>

            <label class="public-login-field" for="username">
                USERNAME
                <input
                    id="username"
                    name="username"
                    value="{{ old('username') }}"
                    required
                    autofocus
                    autocomplete="username"
                >
            </label>

            <div class="public-login-field" x-data="{ showPassword: false }">
                <label for="password">PASSWORD</label>
                <span class="public-login-password">
                    <input id="password" name="password" type="password" :type="showPassword ? 'text' : 'password'" required autocomplete="current-password">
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

            @error('username')
                <p class="public-login-error">{{ $message }}</p>
            @enderror

            <button type="submit" class="public-login-submit">Login</button>
        </form>
    </main>
</body>
</html>
