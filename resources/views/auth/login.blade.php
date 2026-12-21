<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Sistem Monitoring CCTV | PTPN IV Regional III</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --ptpn-green: #16804d;
            --ptpn-green-dark: #126c40;
            --ptpn-green-deeper: #0e5834;
            --ptpn-green-light: #e8f5ee;
            --ptpn-green-tint: #d1fae5;
            --ptpn-gold: #d97706;
            --text-heading: #0f291e;
            --text-body: #334155;
            --text-muted: #64748b;
            --border-color: #e2e8f0;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: linear-gradient(135deg, rgba(4, 42, 23, 0.62) 0%, rgba(11, 102, 59, 0.38) 50%, rgba(3, 34, 18, 0.72) 100%),
                        url('{{ asset('images/tesss.jpg') }}') center/cover no-repeat fixed;
            color: var(--text-body);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            position: relative;
        }

        
        .top-brand-pill {
            display: inline-flex;
            align-items: center;
            gap: 16px;
            background: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            padding: 10px 24px;
            border-radius: 9999px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.2), 0 0 0 1px rgba(255, 255, 255, 0.4);
            margin-bottom: 28px;
            animation: fadeInDown 0.6s ease-out;
        }

        .top-brand-pill img.logo-ptpn {
            height: 38px;
            width: auto;
            object-fit: contain;
        }

        .top-brand-pill .pill-divider {
            width: 1px;
            height: 28px;
            background: #cbd5e1;
        }

        .top-brand-pill img.logo-pn {
            height: 32px;
            width: auto;
            object-fit: contain;
        }

        .top-brand-pill .pill-text {
            border-left: 1px solid #cbd5e1;
            padding-left: 14px;
            display: flex;
            flex-direction: column;
        }

        .top-brand-pill .pill-text-title {
            font-size: 13px;
            font-weight: 700;
            color: var(--ptpn-green-dark);
            letter-spacing: -0.2px;
        }

        .top-brand-pill .pill-text-subtitle {
            font-size: 11px;
            font-weight: 500;
            color: var(--text-muted);
        }

        /* Login Card */
        .login-card {
            background: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.8);
            border-radius: 20px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.35), 0 0 0 1px rgba(255, 255, 255, 0.2);
            padding: 38px 34px;
            width: 100%;
            max-width: 420px;
            position: relative;
            animation: fadeInUp 0.6s ease-out;
        }

        .card-header-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: var(--ptpn-green-light);
            color: var(--ptpn-green);
            padding: 4px 12px;
            border-radius: 9999px;
            font-size: 11.5px;
            font-weight: 700;
            letter-spacing: 0.4px;
            text-transform: uppercase;
            margin-bottom: 12px;
            border: 1px solid #bbf7d0;
        }

        .card-header-badge svg {
            width: 12px;
            height: 12px;
        }

        .login-card h1 {
            font-size: 22px;
            font-weight: 800;
            color: var(--text-heading);
            letter-spacing: -0.3px;
            margin-bottom: 6px;
            line-height: 1.25;
        }

        .login-card .subtitle {
            color: var(--text-muted);
            font-size: 13.5px;
            margin-bottom: 24px;
            line-height: 1.45;
        }

        .form-group {
            margin-bottom: 18px;
        }

        label {
            display: block;
            font-size: 13px;
            color: var(--text-heading);
            margin-bottom: 6px;
            font-weight: 600;
        }

        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon {
            position: absolute;
            left: 14px;
            width: 18px;
            height: 18px;
            color: #94a3b8;
            pointer-events: none;
            transition: color 0.15s ease;
        }

        input[type="text"], input[type="password"] {
            width: 100%;
            padding: 12px 14px 12px 42px;
            border-radius: 10px;
            border: 1.5px solid #cbd5e1;
            background: #ffffff;
            color: #0f172a;
            font-size: 14px;
            font-family: inherit;
            transition: all 0.18s ease;
        }

        input[type="text"]:focus, input[type="password"]:focus {
            outline: none;
            border-color: var(--ptpn-green);
            box-shadow: 0 0 0 3.5px rgba(22, 128, 77, 0.18);
            background: #ffffff;
        }

        input:focus + .input-icon,
        .input-wrapper:focus-within .input-icon {
            color: var(--ptpn-green);
        }

        .password-toggle-btn {
            position: absolute;
            right: 10px;
            background: none;
            border: none;
            color: #94a3b8;
            cursor: pointer;
            padding: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 6px;
            transition: color 0.15s ease;
        }

        .password-toggle-btn:hover {
            color: var(--ptpn-green);
        }

        .remember-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 22px;
            font-size: 13px;
        }

        .remember {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #475569;
            cursor: pointer;
            user-select: none;
        }

        .remember input[type="checkbox"] {
            width: 16px;
            height: 16px;
            accent-color: var(--ptpn-green);
            cursor: pointer;
        }

        button.btn-login {
            width: 100%;
            padding: 13px;
            border: none;
            border-radius: 10px;
            background: linear-gradient(135deg, #16804d 0%, #126c40 100%);
            color: #ffffff;
            font-size: 14.5px;
            font-weight: 700;
            font-family: inherit;
            cursor: pointer;
            box-shadow: 0 4px 14px rgba(22, 128, 77, 0.3);
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        button.btn-login:hover {
            background: linear-gradient(135deg, #189358 0%, #147a48 100%);
            box-shadow: 0 6px 18px rgba(22, 128, 77, 0.4);
            transform: translateY(-1px);
        }

        button.btn-login:active {
            transform: translateY(0);
            box-shadow: 0 2px 6px rgba(22, 128, 77, 0.25);
        }

        button.btn-login svg {
            width: 17px;
            height: 17px;
        }

        .error-text {
            color: #991b1b;
            font-size: 13px;
            margin-bottom: 18px;
            background: #fef2f2;
            border: 1px solid #fecaca;
            padding: 11px 14px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            gap: 9px;
            line-height: 1.4;
        }

        .warning-text {
            color: #92400e;
            font-size: 13px;
            margin-bottom: 18px;
            background: #fffbeb;
            border: 1px solid #fde68a;
            padding: 11px 14px;
            border-radius: 10px;
        }

        .info-text {
            color: #065f46;
            font-size: 13px;
            margin-bottom: 18px;
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            padding: 11px 14px;
            border-radius: 10px;
        }

        .card-footer {
            margin-top: 26px;
            padding-top: 18px;
            border-top: 1px solid #f1f5f9;
            text-align: center;
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .footer-company {
            font-size: 12px;
            font-weight: 700;
            color: var(--ptpn-green-dark);
        }

        .footer-copyright {
            font-size: 11px;
            color: #94a3b8;
        }

        @keyframes fadeInDown {
            from { opacity: 0; transform: translateY(-16px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(16px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @media (max-width: 480px) {
            .top-brand-pill {
                padding: 8px 16px;
                gap: 10px;
            }
            .top-brand-pill img.logo-ptpn { height: 30px; }
            .top-brand-pill img.logo-pn { height: 25px; }
            .top-brand-pill .pill-text { display: none; }
            .login-card { padding: 28px 22px; border-radius: 16px; }
        }
    </style>
</head>
<body>

    {{-- Top Pill Bar with Both Logos --}}
    <div class="top-brand-pill">
        <img src="{{ asset('images/logo-ptpn4.png') }}" alt="Logo PTPN IV" class="logo-ptpn">
        <div class="pill-divider"></div>
        <img src="{{ asset('images/logo-perkebunan-nusantara.png') }}" alt="Logo Perkebunan Nusantara" class="logo-pn">
        <div class="pill-text">
            <span class="pill-text-title">PTPN IV Regional III</span>
            <span class="pill-text-subtitle">Monitoring CCTV</span>
        </div>
    </div>

    {{-- Login Form Card --}}
    <form class="login-card" method="POST" action="{{ url('/login') }}">
        @csrf

        <p style = "text-align: center; font-weight: bold; color: #0f291e; margin-bottom: 6px; line-height: 1.25; font-size: 25px">Selamat Datang</p>  
        <p class="subtitle" style="text-align: center;">Silakan masuk menggunakan akun terdaftar untuk memantau liveview kamera operasional.</p>

        @if (session('warning'))
            <div class="warning-text">{{ session('warning') }}</div>
        @endif

        @if (session('info'))
            <div class="info-text">{{ session('info') }}</div>
        @endif

        @if ($errors->has('login') || $errors->has('email'))
            <div class="error-text">
                <svg width="18" height="18" viewBox="0 0 20 20" fill="currentColor" style="flex-shrink:0;">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                </svg>
                <span>{{ $errors->first('login') ?: $errors->first('email') }}</span>
            </div>
        @endif

        <div class="form-group">
            <label for="login">Email atau Username</label>
            <div class="input-wrapper">
                <input type="text" id="login" name="login" value="{{ old('login', old('email')) }}"
                       required autofocus autocomplete="username"
                       placeholder="Contoh: superadmin@gmail.com / superadmin">
                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                    <circle cx="12" cy="7" r="4"></circle>
                </svg>
            </div>
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <div class="input-wrapper">
                <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="Masukkan password akun">
                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                </svg>
                <button type="button" class="password-toggle-btn" onclick="togglePasswordVisibility('password', this)" title="Lihat/Sembunyikan Password">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                    </svg>
                </button>
            </div>
        </div>

        <div class="remember-row">
            <label class="remember">
                <input type="checkbox" name="remember" id="remember">
                Ingat saya di perangkat ini
            </label>
        </div>

        <button type="submit" class="btn-login">
            <span>Masuk ke Sistem</span>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                <line x1="5" y1="12" x2="19" y2="12"></line>
                <polyline points="12 5 19 12 12 19"></polyline>
            </svg>
        </button>

        <div class="card-footer">
            <span class="footer-company">PT Perkebunan Nusantara IV (PTPN IV) Regional III</span>
            <span class="footer-copyright">&copy; {{ date('Y') }} by PTPN IV Regional III</span>
        </div>
    </form>

    <script>
        function togglePasswordVisibility(targetId, btn) {
            var input = document.getElementById(targetId);
            if (!input) return;
            if (input.type === 'password') {
                input.type = 'text';
                btn.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>';
                btn.title = 'Sembunyikan Password';
            } else {
                input.type = 'password';
                btn.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>';
                btn.title = 'Lihat Password';
            }
        }

        // Cegah Page Expired 419: Auto-reload jika tab ditinggalkan lama (> 30 menit)
        var pageLoadTime = Date.now();
        document.addEventListener('visibilitychange', function() {
            if (document.visibilityState === 'visible') {
                if (Date.now() - pageLoadTime > 30 * 60 * 1000) {
                    window.location.reload();
                }
            }
        });
    </script>
</body>
</html>
