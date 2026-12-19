<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login &mdash; RT 17 PAS</title>

    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('/assets/img/RT17_Logo.png') }}">
    <link href="{{ asset('/assets/plugins/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('/assets/plugins/fontawesome-free/css/all.min.css') }}">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.25rem;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background:
                radial-gradient(circle at 12% 20%, rgba(20, 184, 166, 0.28) 0%, transparent 45%),
                radial-gradient(circle at 88% 82%, rgba(14, 165, 233, 0.22) 0%, transparent 45%),
                linear-gradient(135deg, #0b2e2c 0%, #0f4c46 50%, #134e4a 100%);
        }

        .login-shell {
            width: 100%;
            max-width: 880px;
            background: #fff;
            border-radius: 1.25rem;
            overflow: hidden;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.35);
            display: flex;
            flex-direction: row;
        }

        .login-brand {
            flex: 0 0 44%;
            background: linear-gradient(160deg, #0f766e 0%, #115e59 55%, #0d3b38 100%);
            color: #fff;
            padding: 2.75rem 2.25rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
        }

        .login-brand::after {
            content: "";
            position: absolute;
            width: 240px;
            height: 240px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.06);
            right: -70px;
            bottom: -70px;
        }

        .login-brand::before {
            content: "";
            position: absolute;
            width: 160px;
            height: 160px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.05);
            left: -50px;
            top: -50px;
        }

        .brand-content {
            position: relative;
            z-index: 1;
        }

        .brand-logo-wrap {
            width: 92px;
            height: 92px;
            border-radius: 50%;
            background: #fff;
            padding: 8px;
            box-shadow: 0 10px 24px rgba(0, 0, 0, 0.22);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1.5rem;
        }

        .brand-logo-wrap img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .brand-title {
            font-size: 1.6rem;
            font-weight: 800;
            letter-spacing: -0.02em;
            margin: 0 0 0.35rem;
        }

        .brand-subtitle {
            font-size: 0.92rem;
            color: rgba(255, 255, 255, 0.85);
            margin: 0 0 1.75rem;
            line-height: 1.5;
        }

        .brand-features {
            list-style: none;
            padding: 0;
            margin: 0;
            display: grid;
            gap: 0.7rem;
            font-size: 0.86rem;
            color: rgba(255, 255, 255, 0.9);
        }

        .brand-features li {
            display: flex;
            align-items: center;
            gap: 0.65rem;
        }

        .brand-features i {
            width: 24px;
            height: 24px;
            border-radius: 6px;
            background: rgba(255, 255, 255, 0.14);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
        }

        .brand-footer {
            position: relative;
            z-index: 1;
            font-size: 0.78rem;
            color: rgba(255, 255, 255, 0.65);
            margin-top: 2rem;
        }

        .login-form-panel {
            flex: 1;
            padding: 2.75rem 2.5rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
            background: #fff;
        }

        .mobile-brand {
            display: none;
            text-align: center;
            margin-bottom: 1.5rem;
        }

        .mobile-brand img {
            width: 72px;
            height: 72px;
            object-fit: contain;
            margin-bottom: 0.5rem;
        }

        .form-heading {
            font-size: 1.5rem;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: -0.02em;
            margin: 0 0 0.35rem;
        }

        .form-subheading {
            font-size: 0.9rem;
            color: #64748b;
            margin: 0 0 1.75rem;
        }

        .input-label {
            font-size: 0.82rem;
            font-weight: 700;
            color: #334155;
            margin-bottom: 0.4rem;
            display: block;
        }

        .input-icon-group {
            position: relative;
        }

        .input-icon-group .input-icon {
            position: absolute;
            left: 0.95rem;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 0.9rem;
            pointer-events: none;
        }

        .input-icon-group .form-control {
            height: 46px;
            padding-left: 2.6rem;
            padding-right: 2.6rem;
            border-radius: 0.6rem;
            border: 1px solid #cbd5e1;
            font-size: 0.94rem;
            color: #0f172a;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .input-icon-group .form-control:focus {
            border-color: #0f766e;
            box-shadow: 0 0 0 3px rgba(15, 118, 110, 0.15);
            outline: none;
        }

        .toggle-pass {
            position: absolute;
            right: 0.65rem;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #94a3b8;
            cursor: pointer;
            padding: 0.25rem 0.4rem;
        }

        .toggle-pass:hover {
            color: #0f766e;
        }

        .btn-rt-login {
            height: 46px;
            border-radius: 0.6rem;
            background: linear-gradient(135deg, #0f766e 0%, #0d9488 100%);
            border: none;
            color: #fff;
            font-weight: 700;
            font-size: 0.95rem;
            box-shadow: 0 6px 16px rgba(15, 118, 110, 0.28);
            transition: transform 0.15s ease, box-shadow 0.15s ease, opacity 0.15s ease;
            width: 100%;
        }

        .btn-rt-login:hover {
            color: #fff;
            transform: translateY(-1px);
            box-shadow: 0 8px 20px rgba(15, 118, 110, 0.35);
        }

        .btn-rt-login:disabled {
            opacity: 0.75;
            transform: none;
        }

        .divider-or {
            display: flex;
            align-items: center;
            text-align: center;
            margin: 1.15rem 0;
            color: #94a3b8;
            font-size: 0.78rem;
            text-transform: uppercase;
            letter-spacing: 0.06em;
        }

        .divider-or::before,
        .divider-or::after {
            content: "";
            flex: 1;
            border-bottom: 1px solid #e2e8f0;
        }

        .divider-or span {
            padding: 0 0.75rem;
        }

        .btn-rt-guest {
            height: 44px;
            border-radius: 0.6rem;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            color: #334155;
            font-weight: 600;
            font-size: 0.9rem;
            width: 100%;
            transition: all 0.15s ease;
        }

        .btn-rt-guest:hover {
            background: #f0fdfa;
            border-color: #0f766e;
            color: #0f766e;
        }

        @media (max-width: 767px) {
            .login-brand {
                display: none;
            }

            .mobile-brand {
                display: block;
            }

            .login-form-panel {
                padding: 2rem 1.5rem;
            }
        }
    </style>
</head>

<body>
    <div class="login-shell">
        <div class="login-brand">
            <div class="brand-content">
                <div class="brand-logo-wrap">
                    <img src="{{ asset('/assets/img/RT17_Logo.png') }}" alt="Logo RT 17 PAS">
                </div>
                <h1 class="brand-title">RT 17 PAS</h1>
                <p class="brand-subtitle">
                    Sistem Informasi Warga &amp; Keuangan<br>
                    Perum Pasuruan Anggun Sejahtera
                </p>
                <ul class="brand-features">
                    <li><i class="fas fa-wallet"></i><span>Transparansi Kas &amp; Laporan LPJ</span></li>
                    <li><i class="fas fa-receipt"></i><span>Rekap Iuran Warga per Blok</span></li>
                    <li><i class="fas fa-users"></i><span>Pendataan Warga Terpadu</span></li>
                </ul>
            </div>
            <div class="brand-footer">
                &copy; 2025&ndash;{{ date('Y') }} RT 17 RW 10 PAS
            </div>
        </div>

        <div class="login-form-panel">
            <div class="mobile-brand">
                <img src="{{ asset('/assets/img/RT17_Logo.png') }}" alt="Logo RT 17 PAS">
                <div class="font-weight-bold" style="color:#0f766e; font-size:1.1rem;">RT 17 PAS</div>
                <div class="text-muted" style="font-size:0.82rem;">Perum Pasuruan Anggun Sejahtera</div>
            </div>

            <h2 class="form-heading">Selamat Datang</h2>
            <p class="form-subheading">Masuk menggunakan akun pengurus atau lanjutkan sebagai guest.</p>

            <div id="error"></div>
            @if (Session::has('alert'))
                <div class="alert alert-danger" style="border-radius: 0.6rem; font-size: 0.88rem;">
                    {{ Session::get('alert') }}
                </div>
            @endif

            <form role="form" id="login-form" method="post">
                @csrf
                <div class="mb-3">
                    <label for="nik" class="input-label">NIK</label>
                    <div class="input-icon-group">
                        <i class="fas fa-id-card input-icon"></i>
                        <input class="form-control @error('nik') is-invalid @enderror"
                            placeholder="Masukkan NIK" name="nik" type="text" id="nik"
                            value="{{ old('nik') }}" autofocus required>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="pass" class="input-label">Password</label>
                    <div class="input-icon-group">
                        <i class="fas fa-lock input-icon"></i>
                        <input class="form-control @error('password') is-invalid @enderror"
                            placeholder="Masukkan Password" name="password" type="password" id="pass" required>
                        <button type="button" class="toggle-pass" id="toggle-pass" aria-label="Tampilkan password">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-rt-login" id="btn-login">
                    <i class="fas fa-sign-in-alt me-1"></i> Login
                </button>

                <div class="divider-or"><span>atau</span></div>

                <button type="button" class="btn btn-rt-guest" id="btn-guest" name="btn-guest">
                    <i class="fas fa-user me-1"></i> Masuk sebagai Guest
                </button>
            </form>
        </div>
    </div>

    <script src="{{ asset('/assets/plugins/jquery/jquery.min.js') }}"></script>
    <script src="{{ asset('/assets/plugins/bootstrap/js/bootstrap.min.js') }}"></script>
    <script type="text/javascript">
        var APP_URL = {!! json_encode(url('/')) !!};
        document.getElementById('toggle-pass').addEventListener('click', function () {
            const input = document.getElementById('pass');
            const icon = this.querySelector('i');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        });
    </script>
    <script src="{{ asset('js/login.js') }}"></script>
</body>

</html>
