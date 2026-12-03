<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SOP Pengadilan Negeri Yogyakarta</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Modular CSS PN Yogyakarta -->
    <link rel="stylesheet" href="{{ asset('css/global.css') }}">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
</head>
<body class="auth-page">

<div class="login-card">
    <div class="login-header">
        <img src="{{ asset('assets/images/pn.png') }}" alt="Logo PN Yogyakarta" class="logo-login">
        <h5 class="fw-bold text-success mb-1" style="color: var(--pn-primary) !important;">
            SOP PN YOGYAKARTA
        </h5>
        <div class="small text-muted fw-semibold" style="font-size: 0.8rem; letter-spacing: 0.5px;">
            PENGADILAN NEGERI YOGYAKARTA
        </div>
        <p class="text-secondary small mt-1 mb-0" style="font-size: 0.78rem;">
            Otomatisasi Surat dan Monitoring Pegawai
        </p>
    </div>

    <div class="p-4 pt-3">
        @if(session('info'))
            <div class="alert alert-info py-2 small mb-3">
                <i class="bi bi-info-circle me-1"></i> {{ session('info') }}
            </div>
        @endif

        @if($errors->has('login'))
            <div class="alert alert-danger py-2 small mb-3">
                <i class="bi bi-exclamation-circle me-1"></i> {{ $errors->first('login') }}
            </div>
        @endif

        <form action="{{ route('login') }}" method="POST">
            @csrf
            <div class="mb-3">
                <label for="login" class="form-label small fw-semibold text-secondary">Username atau Email</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="bi bi-person text-secondary"></i></span>
                    <input type="text" class="form-control @error('login') is-invalid @enderror" id="login" name="login" value="{{ old('login', 'admin') }}" required autofocus placeholder="admin / admin@pn-yogyakarta.go.id">
                </div>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label small fw-semibold text-secondary">Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="bi bi-lock text-secondary"></i></span>
                    <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" required placeholder="Masukkan password">
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember" checked>
                    <label class="form-check-label small text-secondary" for="remember">
                        Ingat Saya
                    </label>
                </div>
                <small class="text-muted">Local XAMPP Only</small>
            </div>

            <button type="submit" class="btn btn-login w-100 rounded-3 shadow-sm mb-3">
                <i class="bi bi-box-arrow-in-right me-2"></i> Masuk ke Aplikasi
            </button>
        </form>


    </div>
</div>

</body>
</html>
