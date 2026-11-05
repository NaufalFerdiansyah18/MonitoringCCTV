<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — CCTV Monitoring</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: "Segoe UI", Roboto, Arial, sans-serif;
            background: #f5f7fa;
            color: #1f2937;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }

        .login-card {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06);
            padding: 32px;
            width: 100%;
            max-width: 380px;
        }

        .login-card h1 { font-size: 20px; color: #111827; margin-bottom: 4px; }
        .login-card .subtitle { color: #6b7280; font-size: 13px; margin-bottom: 22px; }

        .form-group { margin-bottom: 16px; }
        label { display: block; font-size: 13px; color: #374151; margin-bottom: 6px; font-weight: 600; }

        input[type="text"], input[type="email"], input[type="password"] {
            width: 100%; padding: 11px 14px; border-radius: 8px;
            border: 1px solid #d1d5db; background: #fff; color: #111827; font-size: 14px;
        }
        input:focus { outline: 2px solid #2563eb; border-color: transparent; }

        .remember { display: flex; align-items: center; gap: 7px; font-size: 13px; color: #374151; margin-bottom: 18px; cursor: pointer; }
        .remember input { width: 15px; height: 15px; }

        button {
            width: 100%; padding: 11px; border: none; border-radius: 8px;
            background: #2563eb; color: #fff; font-size: 14px; font-weight: 600; cursor: pointer;
        }
        button:hover { background: #1d4ed8; }

        .error-text {
            color: #b91c1c; font-size: 13px; margin-bottom: 14px;
            background: #fee2e2; border: 1px solid #fecaca; padding: 10px 14px; border-radius: 8px;
        }

        .warning-text {
            color: #92400e; font-size: 13px; margin-bottom: 14px;
            background: #fef3c7; border: 1px solid #fde68a; padding: 10px 14px; border-radius: 8px;
        }

        .info-text {
            color: #1e40af; font-size: 13px; margin-bottom: 14px;
            background: #dbeafe; border: 1px solid #bfdbfe; padding: 10px 14px; border-radius: 8px;
        }
    </style>
</head>
<body>
    <form class="login-card" method="POST" action="{{ route('login') }}">
        @csrf
        <h1>CCTV Monitoring</h1>
        <p class="subtitle">Masuk untuk mengakses monitoring CCTV.</p>

        @if (session('warning'))
            <div class="warning-text">{{ session('warning') }}</div>
        @endif

        @if (session('info'))
            <div class="info-text">{{ session('info') }}</div>
        @endif

        @if ($errors->has('login') || $errors->has('email'))
            <div class="error-text">{{ $errors->first('login') ?: $errors->first('email') }}</div>
        @endif

        <div class="form-group">
            <label for="login">Email atau Username</label>
            <input type="text" id="login" name="login" value="{{ old('login', old('email')) }}" required autofocus autocomplete="username" placeholder="Masukkan email atau username">
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required autocomplete="current-password">
        </div>

        <label class="remember">
            <input type="checkbox" name="remember" id="remember">
            Ingat saya
        </label>

        <button type="submit">Masuk</button>

        <div style="margin-top: 22px; padding-top: 14px; border-top: 1px solid #f1f5f9; text-align: center; font-size: 11.5px; color: #94a3b8;">
            &copy; {{ date('Y') }} PTPN IV Regional III
        </div>
    </form>
</body>
</html>