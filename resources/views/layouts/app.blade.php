@php
    /** @var \App\Models\User|null $authUser */
    $authUser = \Illuminate\Support\Facades\Auth::user();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sistem Otomatisasi Surat') - PN Yogyakarta</title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- DataTables Bootstrap 5 CSS -->
    <link href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css" rel="stylesheet">
    <!-- Select2 CSS & Bootstrap 5 Theme -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
    <!-- SweetAlert2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">

    <!-- Modular CSS PN Yogyakarta -->
    <link rel="stylesheet" href="{{ asset('css/global.css') }}">
    <link rel="stylesheet" href="{{ asset('css/layout.css') }}">
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('css/surat.css') }}">
    <link rel="stylesheet" href="{{ asset('css/print.css') }}" media="print">
    @stack('styles')
</head>
<body>

    <!-- Header / Top Navbar -->
    <nav class="navbar top-navbar px-3 d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center">
            <button class="btn btn-outline-light btn-sm d-lg-none me-2" id="sidebarToggle">
                <i class="bi bi-list fs-5"></i>
            </button>
            <a href="{{ route('dashboard') }}" class="d-flex align-items-center text-decoration-none">
                <img src="{{ asset('assets/images/pn.png') }}" alt="Logo PN Yogyakarta" class="brand-logo me-2">
                <div>
                    <div class="text-white fw-bold lh-1 fs-6">SIP-SURAT PN YOGYAKARTA</div>
                    <small style="color: var(--pn-gold-light); font-size: 0.72rem; letter-spacing: 0.5px;">
                        PENGADILAN NEGERI YOGYAKARTA
                    </small>
                </div>
            </a>
        </div>

        <div class="d-flex align-items-center gap-3">
            <div class="d-none d-md-block text-end">
                <div class="text-white fw-semibold small">{{ $authUser->name ?? 'User PN' }}</div>
                <span class="badge bg-warning text-dark text-uppercase px-2 py-0" style="font-size: 0.65rem;">
                    {{ $authUser->role ?? 'Admin' }}
                </span>
            </div>
            <div class="dropdown">
                <button class="btn btn-sm btn-outline-light rounded-circle p-1" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-person-circle fs-4"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                    <li class="px-3 py-2 border-bottom">
                        <div class="fw-bold small">{{ $authUser->name ?? 'User' }}</div>
                        <small class="text-muted">{{ $authUser->email ?? '' }}</small>
                    </li>
                    <li>
                        <form action="{{ route('logout') }}" method="POST" id="logoutForm">
                            @csrf
                            <button type="submit" class="dropdown-item text-danger small py-2">
                                <i class="bi bi-box-arrow-right me-2"></i> Keluar (Logout)
                            </button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Sidebar Navigasi Kiri -->
    <aside class="sidebar" id="sidebar">
        <ul class="nav flex-column py-3">
            <li class="sidebar-header">Utama</li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('dashboard') || request()->routeIs('home') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                    <i class="bi bi-speedometer2"></i> Dashboard
                </a>
            </li>

            <li class="sidebar-header">Master Data</li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('pegawai.*') ? 'active' : '' }}" href="{{ route('pegawai.index') }}">
                    <i class="bi bi-people-fill"></i> Administrasi Pegawai
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('gaji.*') ? 'active' : '' }}" href="{{ route('gaji.index') }}">
                    <i class="bi bi-cash-stack"></i> Gaji PNS (PP 5/2024)
                </a>
            </li>

            <li class="sidebar-header">Monitoring System</li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('monitoring.kgb*') ? 'active' : '' }}" href="{{ route('monitoring.kgb') }}">
                    <i class="bi bi-graph-up-arrow"></i> Monitoring KGB
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('monitoring.pensiun*') ? 'active' : '' }}" href="{{ route('monitoring.pensiun') }}">
                    <i class="bi bi-hourglass-bottom"></i> Monitoring Pensiun
                </a>
            </li>

            <li class="sidebar-header">Otomatisasi Surat</li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('surat.kgb.*') ? 'active' : '' }}" href="{{ route('surat.kgb.create') }}">
                    <i class="bi bi-file-earmark-ruled-fill"></i> Kenaikan Gaji Berkala
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('surat.tugas.*') ? 'active' : '' }}" href="{{ route('surat.tugas.create') }}">
                    <i class="bi bi-briefcase-fill"></i> Surat Tugas
                </a>
            </li>

            <li class="sidebar-header">Kenaikan Pangkat (KPPI)</li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('kppi.index') || request()->routeIs('kppi.show') || request()->routeIs('kppi.review') ? 'active' : '' }}" href="{{ route('kppi.index') }}">
                    <i class="bi bi-mortarboard-fill"></i> Daftar & Monitoring KPPI
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('kppi.create') ? 'active' : '' }}" href="{{ route('kppi.create') }}">
                    <i class="bi bi-file-earmark-plus-fill"></i> Ajukan / Cek KPPI
                </a>
            </li>
            @if($authUser && $authUser->isKppiStaff())
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('kppi.approval.*') ? 'active' : '' }}" href="{{ route('kppi.approval.index') }}">
                    <i class="bi bi-patch-check-fill"></i> Antrean & Tracking KPPI
                </a>
            </li>
            @endif

            <li class="sidebar-header">Layanan Pensiun PNS</li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('pensiun.index') || request()->routeIs('pensiun.show') || request()->routeIs('pensiun.review') ? 'active' : '' }}" href="{{ route('pensiun.index') }}">
                    <i class="bi bi-person-walking"></i> Daftar Pengajuan Pensiun
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('pensiun.create') ? 'active' : '' }}" href="{{ route('pensiun.create') }}">
                    <i class="bi bi-file-earmark-plus"></i> Ajukan / Inisiasi Pensiun
                </a>
            </li>
            @if($authUser && $authUser->isPensiunStaff())
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('pensiun.approval.*') ? 'active' : '' }}" href="{{ route('pensiun.approval.index') }}">
                    <i class="bi bi-shield-fill-check"></i> Antrean & Tracking Pensiun
                </a>
            </li>
            @endif

            <li class="sidebar-header">Dokumentasi</li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('arsip.*') ? 'active' : '' }}" href="{{ route('arsip.index') }}">
                    <i class="bi bi-archive-fill"></i> Arsip Surat
                </a>
            </li>
        </ul>
    </aside>

    <!-- Main Content Area -->
    <div class="main-wrapper">
        <main class="content-body">
            @yield('content')
        </main>

        <footer class="footer d-flex flex-wrap justify-content-between align-items-center">
            <div>
                <strong>Pengadilan Negeri Yogyakarta Kelas I A Khusus</strong> &bull; Jl. Kapas No. 10 Semaki Umbulharjo
            </div>
            <div>
                SIP-SURAT v1.0 (PP No. 5 Tahun 2024) &bull; Sistem Internal XAMPP
            </div>
        </footer>
    </div>

    <!-- Core Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- DataTables JS -->
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
    <!-- Select2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <div id="appFlashData"
        class="d-none"
        data-success="{{ session('success') ?? '' }}"
        data-error="{{ session('error') ?? '' }}"
        data-info="{{ session('info') ?? '' }}"
        data-errors="{{ json_encode($errors->all()) }}"></div>

    <script>
        // Sidebar toggle for mobile view
        document.getElementById('sidebarToggle')?.addEventListener('click', function () {
            document.getElementById('sidebar').classList.toggle('show');
        });

        // Flash message handling using SweetAlert2
        (function () {
            const flashEl = document.getElementById('appFlashData');
            if (!flashEl) return;

            const successMsg = flashEl.dataset.success;
            const errorMsg = flashEl.dataset.error;
            const infoMsg = flashEl.dataset.info;
            let validationErrors = [];
            try {
                validationErrors = JSON.parse(flashEl.dataset.errors || '[]');
            } catch (e) {
                validationErrors = [];
            }

            if (successMsg) {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: successMsg,
                    confirmButtonColor: '#004d20',
                    timer: 3500
                });
            }

            if (errorMsg) {
                Swal.fire({
                    icon: 'error',
                    title: 'Terjadi Kesalahan!',
                    text: errorMsg,
                    confirmButtonColor: '#d33'
                });
            }

            if (infoMsg) {
                Swal.fire({
                    icon: 'info',
                    title: 'Informasi',
                    text: infoMsg,
                    confirmButtonColor: '#004d20'
                });
            }

            if (Array.isArray(validationErrors) && validationErrors.length > 0) {
                const listEl = document.createElement('ul');
                listEl.className = 'text-start mb-0';
                validationErrors.forEach(function (err) {
                    const li = document.createElement('li');
                    li.textContent = err;
                    listEl.appendChild(li);
                });
                Swal.fire({
                    icon: 'warning',
                    title: 'Perhatian Form Input!',
                    html: listEl.outerHTML,
                    confirmButtonColor: '#004d20'
                });
            }
        })();

        // Helper konfirmasi hapus data
        function confirmDelete(formId, itemName) {
            Swal.fire({
                title: 'Konfirmasi Hapus',
                text: `Apakah Anda yakin ingin menghapus data "${itemName}"? Tindakan ini tidak dapat dibatalkan.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<i class="bi bi-trash"></i> Ya, Hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById(formId)?.submit();
                }
            });
        }

        document.addEventListener('click', function (event) {
            const btn = event.target.closest('[data-delete-form]');
            if (!btn) return;
            confirmDelete(btn.getAttribute('data-delete-form'), btn.getAttribute('data-delete-name') || '');
        });
    </script>
    @stack('scripts')
</body>
</html>
