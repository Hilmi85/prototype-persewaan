<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f6f4f0">
    <title>Masuk Admin - Quin Salon</title>

    <link rel="stylesheet" href="{{ asset('assets/admin/compiled/css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/admin/compiled/css/auth.css') }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}" type="image/x-icon">

    <style>
        :root {
            color-scheme: light;
            --ink: #302a25;
            --muted: #81786f;
            --accent: #795840;
            --accent-dark: #5d402c;
            --paper: #fffefd;
            --canvas: #f6f4f0;
            --line: #e8e2da;
            --danger: #a33c38;
        }

        *,
        *::before,
        *::after {
            box-sizing: border-box;
        }

        body {
            min-width: 320px;
            min-height: 100vh;
            margin: 0;
            color: var(--ink);
            background:
                radial-gradient(ellipse at 8% 8%, rgba(222, 205, 185, 0.25), transparent 34%),
                var(--canvas);
            font-family: Inter, "Segoe UI", Arial, sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        .login-page {
            min-height: 100vh;
            min-height: 100svh;
            display: grid;
            place-items: center;
            padding: clamp(18px, 4vw, 52px);
        }

        .login-shell {
            display: grid;
            grid-template-columns: minmax(0, 1.06fr) minmax(420px, 0.94fr);
            width: min(100%, 1240px);
            min-height: min(760px, calc(100svh - 64px));
            overflow: hidden;
            background: var(--paper);
            border: 1px solid rgba(111, 83, 61, 0.11);
            border-radius: 26px;
            box-shadow: 0 28px 80px rgba(62, 45, 32, 0.12), 0 3px 12px rgba(62, 45, 32, 0.04);
        }

        .login-visual {
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 680px;
            padding: clamp(32px, 5vw, 60px);
            overflow: hidden;
            color: #fffaf2;
            background-image:
                linear-gradient(180deg, rgba(41, 35, 31, 0.12) 0%, rgba(41, 35, 31, 0.08) 30%, rgba(41, 35, 31, 0.88) 100%),
                url("{{ asset('img_item_upload/1778035670.jpg') }}");
            background-position: center 38%;
            background-size: cover;
        }

        .login-visual::after {
            position: absolute;
            inset: 18px;
            border: 1px solid rgba(255, 250, 242, 0.28);
            border-radius: 18px;
            content: "";
            pointer-events: none;
        }

        .brand-lockup,
        .visual-copy {
            position: relative;
            z-index: 1;
        }

        .brand-lockup {
            display: inline-flex;
            align-items: center;
            gap: 13px;
            width: fit-content;
            color: inherit;
            text-decoration: none;
        }

        .brand-mark {
            display: grid;
            width: 44px;
            height: 44px;
            place-items: center;
            border: 1px solid rgba(255, 250, 242, 0.72);
            border-radius: 50%;
            color: #fffaf2;
            font-family: Georgia, "Times New Roman", serif;
            font-size: 1.35rem;
            font-style: italic;
        }

        .brand-name {
            display: block;
            font-family: Georgia, "Times New Roman", serif;
            font-size: 1.2rem;
            letter-spacing: 0.02em;
        }

        .brand-caption {
            display: block;
            margin-top: 3px;
            color: rgba(255, 250, 242, 0.76);
            font-size: 0.64rem;
            letter-spacing: 0.19em;
            text-transform: uppercase;
        }

        .visual-eyebrow,
        .form-eyebrow {
            margin: 0 0 16px;
            font-size: 0.68rem;
            font-weight: 700;
            letter-spacing: 0.2em;
            text-transform: uppercase;
        }

        .visual-eyebrow {
            display: flex;
            align-items: center;
            gap: 11px;
            color: #ead0b0;
        }

        .visual-eyebrow::before {
            width: 28px;
            height: 1px;
            background: #d7b993;
            content: "";
        }

        .visual-title {
            max-width: 480px;
            margin: 0;
            font-family: Georgia, "Times New Roman", serif;
            font-size: clamp(2.5rem, 4.5vw, 4rem);
            font-weight: 400;
            letter-spacing: -0.045em;
            line-height: 1.04;
        }

        .visual-description {
            max-width: 430px;
            margin: 20px 0 0;
            color: rgba(255, 250, 242, 0.84);
            font-size: 0.96rem;
            line-height: 1.8;
        }

        .visual-note {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-top: 30px;
            color: rgba(255, 250, 242, 0.8);
            font-size: 0.77rem;
            letter-spacing: 0.04em;
        }

        .visual-note::before {
            width: 34px;
            height: 1px;
            background: #d7b993;
            content: "";
        }

        .login-panel {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: clamp(34px, 6vw, 76px);
            background: var(--paper);
        }

        .login-card {
            width: 100%;
            max-width: 390px;
        }

        .mobile-brand {
            display: none;
            align-items: center;
            gap: 12px;
            margin-bottom: 42px;
        }

        .mobile-brand .brand-mark {
            border-color: #d6c5b5;
            color: var(--accent);
        }

        .mobile-brand .brand-name {
            color: var(--ink);
        }

        .mobile-brand .brand-caption {
            color: var(--muted);
        }

        .form-eyebrow {
            margin-bottom: 12px;
            color: var(--accent);
        }

        .login-title {
            margin: 0;
            color: var(--ink);
            font-family: Georgia, "Times New Roman", serif;
            font-size: clamp(2.3rem, 3.2vw, 2.9rem);
            font-weight: 400;
            letter-spacing: -0.045em;
            line-height: 1.12;
        }

        .login-subtitle {
            margin: 13px 0 32px;
            color: var(--muted);
            font-size: 0.92rem;
            line-height: 1.75;
        }

        .alert-custom,
        .alert-success-custom {
            margin-bottom: 22px;
            padding: 14px 16px;
            border: 1px solid transparent;
            border-radius: 12px;
            font-size: 0.86rem;
            line-height: 1.55;
        }

        .alert-custom {
            border-color: #f0d4d0;
            background: #fff5f3;
            color: var(--danger);
        }

        .alert-success-custom {
            border-color: #d6e8d8;
            background: #f4faf4;
            color: #3e704b;
        }

        .alert-custom strong,
        .alert-success-custom strong {
            display: block;
            margin-bottom: 2px;
        }

        .field {
            margin-bottom: 21px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            color: #453a32;
            font-size: 0.82rem;
            font-weight: 650;
        }

        .input-wrap {
            position: relative;
        }

        .input-icon {
            position: absolute;
            top: 50%;
            left: 16px;
            z-index: 1;
            color: #9a887a;
            font-size: 1rem;
            transform: translateY(-50%);
            pointer-events: none;
        }

        .form-control-custom {
            display: block;
            width: 100%;
            min-height: 54px;
            padding: 13px 48px 13px 46px;
            border: 1px solid var(--line);
            border-radius: 11px;
            outline: none;
            background: #fdfbf8;
            color: var(--ink);
            font: inherit;
            font-size: 0.9rem;
            transition: border-color 160ms ease, box-shadow 160ms ease, background 160ms ease;
        }

        .form-control-custom::placeholder {
            color: #a99d93;
        }

        .form-control-custom:hover {
            border-color: #d8cabb;
        }

        .form-control-custom:focus {
            border-color: #a97d60;
            outline: none;
            background: #fff;
            box-shadow: 0 0 0 4px rgba(138, 91, 67, 0.1);
        }

        .form-control-custom.is-invalid {
            border-color: #c96861;
        }

        .password-toggle {
            position: absolute;
            top: 50%;
            right: 10px;
            display: grid;
            width: 36px;
            height: 36px;
            place-items: center;
            padding: 0;
            border: 0;
            border-radius: 8px;
            background: transparent;
            color: #8b7a6d;
            font-size: 1rem;
            cursor: pointer;
            transform: translateY(-50%);
        }

        .password-toggle:hover {
            background: #f2ece5;
            color: var(--accent-dark);
        }

        .password-toggle:focus-visible,
        .remember-label input:focus-visible,
        .remember-row a:focus-visible,
        .btn-login:focus-visible {
            outline: 3px solid rgba(138, 91, 67, 0.3);
            outline-offset: 3px;
        }

        .invalid-feedback-custom {
            display: block;
            margin-top: 7px;
            color: var(--danger);
            font-size: 0.79rem;
        }

        .remember-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            margin: 4px 0 26px;
            color: var(--muted);
            font-size: 0.79rem;
        }

        .remember-label {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            cursor: pointer;
        }

        .remember-label input {
            width: 15px;
            height: 15px;
            margin: 0;
            accent-color: var(--accent);
        }

        .remember-row a {
            color: var(--accent-dark);
            font-weight: 650;
            text-decoration: none;
        }

        .remember-row a:hover {
            text-decoration: underline;
            text-underline-offset: 3px;
        }

        .btn-login {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: 100%;
            min-height: 55px;
            border: 1px solid var(--accent-dark);
            border-radius: 11px;
            background: var(--accent-dark);
            color: #fffaf4;
            font: inherit;
            font-size: 0.9rem;
            font-weight: 650;
            letter-spacing: 0.015em;
            cursor: pointer;
            transition: background 160ms ease, border-color 160ms ease, transform 160ms ease;
        }

        .btn-login:hover {
            border-color: #583726;
            background: #583726;
            transform: translateY(-1px);
        }

        .btn-login i {
            font-size: 0.95rem;
        }

        .login-footer {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin-top: 28px;
            padding-top: 20px;
            border-top: 1px solid #eee8e1;
            color: #91867d;
            font-size: 0.76rem;
            line-height: 1.65;
        }

        .login-footer i {
            margin-top: 2px;
            color: #a27c60;
        }

        @media (max-width: 920px) {
            .login-shell {
                grid-template-columns: minmax(0, 1fr);
                width: min(100%, 520px);
                min-height: auto;
                border-radius: 22px;
            }

            .login-visual {
                display: none;
            }

            .login-panel {
                min-height: 660px;
                padding: clamp(32px, 8vw, 58px);
            }

            .mobile-brand {
                display: flex;
            }
        }

        @media (max-width: 480px) {
            .login-page {
                padding: 12px;
            }

            .login-shell {
                border-radius: 18px;
            }

            .login-panel {
                min-height: min(680px, calc(100svh - 24px));
                padding: 30px 22px;
            }

            .mobile-brand {
                margin-bottom: 34px;
            }

            .login-subtitle {
                margin-bottom: 26px;
            }

            .remember-row {
                align-items: flex-start;
                flex-direction: column;
                gap: 13px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                scroll-behavior: auto !important;
                transition-duration: 0.01ms !important;
            }
        }
    </style>
</head>

<body>
    <main class="login-page">
        <section class="login-shell" aria-label="Login admin Quin Salon">
            <aside class="login-visual" aria-label="Quin Salon">
                <a class="brand-lockup" href="{{ url('/') }}" aria-label="Quin Salon">
                    <span class="brand-mark" aria-hidden="true">Q</span>
                    <span>
                        <span class="brand-name">Quin Salon</span>
                        <span class="brand-caption">Busana &amp; rias pilihan</span>
                    </span>
                </a>

                <div class="visual-copy">
                    <p class="visual-eyebrow">PENGELOLAAN YANG TERTATA</p>
                    <h1 class="visual-title">Persiapan yang rapi untuk setiap momen istimewa.</h1>
                    <p class="visual-description">
                        Kelola persewaan busana, jadwal rias, dan pesanan pelanggan dalam satu ruang kerja.
                    </p>
                    <div class="visual-note">Quin Salon &middot; Administrasi</div>
                </div>
            </aside>

            <section class="login-panel" aria-labelledby="login-title">
                <div class="login-card">
                    <div class="mobile-brand" aria-label="Quin Salon">
                        <span class="brand-mark" aria-hidden="true">Q</span>
                        <span>
                            <span class="brand-name">Quin Salon</span>
                            <span class="brand-caption">Panel administrasi</span>
                        </span>
                    </div>

                    <p class="form-eyebrow">Panel administrasi</p>
                    <h2 id="login-title" class="login-title">Selamat datang kembali</h2>
                    <p class="login-subtitle">Masuk untuk mengelola koleksi, penyewaan, dan layanan Quin Salon.</p>

                    @if (session('status'))
                        <div class="alert-success-custom" role="status">{{ session('status') }}</div>
                    @endif

                    @if (session('session_expired'))
                        <div class="alert-custom" role="alert">
                            <strong>Sesi berakhir.</strong>
                            <div>{{ session('session_expired') }}</div>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="alert-custom" role="alert">
                            <strong>Belum berhasil masuk.</strong>
                            <div>Periksa kembali email dan password yang kamu masukkan.</div>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('admin.login.store') }}">
                        @csrf

                        <div class="field">
                            <label for="email" class="form-label">Email admin</label>
                            <div class="input-wrap">
                                <i class="bi bi-envelope input-icon" aria-hidden="true"></i>
                                <input
                                    id="email"
                                    type="email"
                                    class="form-control-custom @error('email') is-invalid @enderror"
                                    placeholder="Masukkan email admin"
                                    name="email"
                                    value="{{ old('email') }}"
                                    required
                                    autofocus
                                    autocomplete="email"
                                    @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                            </div>
                            @error('email')
                                <span id="email-error" class="invalid-feedback-custom">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="field">
                            <label for="password" class="form-label">Password</label>
                            <div class="input-wrap">
                                <i class="bi bi-shield-lock input-icon" aria-hidden="true"></i>
                                <input
                                    id="password"
                                    type="password"
                                    class="form-control-custom @error('password') is-invalid @enderror"
                                    placeholder="Masukkan password"
                                    name="password"
                                    required
                                    autocomplete="current-password"
                                    @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                                <button
                                    class="password-toggle"
                                    type="button"
                                    aria-label="Tampilkan password"
                                    aria-controls="password"
                                    aria-pressed="false"
                                    onclick="togglePassword(this)">
                                    <i id="passwordIcon" class="bi bi-eye" aria-hidden="true"></i>
                                </button>
                            </div>
                            @error('password')
                                <span id="password-error" class="invalid-feedback-custom">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="remember-row">
                            <label for="remember" class="remember-label">
                                <input id="remember" type="checkbox" name="remember" value="1" @checked(old('remember'))>
                                <span>Ingat saya di perangkat ini</span>
                            </label>

                            @if (Route::has('password.request'))
                                <a href="{{ route('password.request') }}">Lupa password?</a>
                            @endif
                        </div>

                        <button type="submit" class="btn-login">
                            <span>Masuk ke dashboard</span>
                            <i class="bi bi-arrow-right" aria-hidden="true"></i>
                        </button>
                    </form>

                    <div class="login-footer">
                        <i class="bi bi-shield-lock" aria-hidden="true"></i>
                        <span>Akses terbatas untuk administrator Quin Salon. Jaga kerahasiaan akun kamu.</span>
                    </div>
                </div>
            </section>
        </section>
    </main>

    <script>
        function togglePassword(button) {
            const passwordInput = document.getElementById('password');
            const passwordIcon = document.getElementById('passwordIcon');
            const isVisible = passwordInput.type === 'password';

            passwordInput.type = isVisible ? 'text' : 'password';
            passwordIcon.classList.toggle('bi-eye', !isVisible);
            passwordIcon.classList.toggle('bi-eye-slash', isVisible);
            button.setAttribute('aria-pressed', String(isVisible));
            button.setAttribute('aria-label', isVisible ? 'Sembunyikan password' : 'Tampilkan password');
        }
    </script>
</body>
</html>
