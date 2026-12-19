@extends('layout.app_guest')
@section('plugins.Select2', true)

@section('content_header_title', 'Portal Warga RT 17 PAS')

@section('content_body')
    <div class="rt-hero">
        <div class="rt-hero-inner">
            <div class="rt-hero-brand">
                <img src="{{ asset('assets/img/RT17_Logo.png') }}" alt="Logo RT 17 PAS" class="rt-hero-logo">
                <div>
                    <h2 class="rt-hero-title">Selamat Datang di RT 17 PAS</h2>
                    <p class="rt-hero-subtitle">Informasi transparansi keuangan &amp; status iuran Perum Pasuruan Anggun Sejahtera.</p>
                </div>
            </div>
            <div class="rt-hero-date">
                <i class="far fa-calendar-alt"></i>
                <span>{{ date('d F Y') }}</span>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="rt-stat-card stat-teal">
                <div class="rt-stat-top">
                    <div>
                        <p class="rt-stat-label">Saldo Akhir</p>
                        <h3 class="rt-stat-value" id="saldo">Rp 0</h3>
                    </div>
                    <div class="rt-stat-icon">
                        <i class="fas fa-wallet"></i>
                    </div>
                </div>
                <a href="{{ url('keuangan/rpt/list_lpj') }}" class="rt-stat-link">
                    <span>Lihat Laporan LPJ</span>
                    <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-3">
            <div class="rt-stat-card stat-green">
                <div class="rt-stat-top">
                    <div>
                        <p class="rt-stat-label">Pemasukan Bulan Ini</p>
                        <h3 class="rt-stat-value" id="pemasukan_bulan_ini">Rp 0</h3>
                    </div>
                    <div class="rt-stat-icon">
                        <i class="fas fa-arrow-circle-down"></i>
                    </div>
                </div>
                <a href="{{ url('keuangan/rpt/list_lpj') }}" class="rt-stat-link">
                    <span>Detail Pemasukan</span>
                    <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-3">
            <div class="rt-stat-card stat-amber">
                <div class="rt-stat-top">
                    <div>
                        <p class="rt-stat-label">Pengeluaran Bulan Ini</p>
                        <h3 class="rt-stat-value" id="pengeluaran_bulan_ini">Rp 0</h3>
                    </div>
                    <div class="rt-stat-icon">
                        <i class="fas fa-arrow-circle-up"></i>
                    </div>
                </div>
                <a href="{{ url('keuangan/rpt/list_lpj') }}" class="rt-stat-link">
                    <span>Detail Pengeluaran</span>
                    <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-3">
            <div class="rt-stat-card stat-rose">
                <div class="rt-stat-top">
                    <div>
                        <p class="rt-stat-label">Total Warga Terdaftar</p>
                        <h3 class="rt-stat-value" id="warga_terdaftar">0</h3>
                    </div>
                    <div class="rt-stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
                <span class="rt-stat-link" style="color:#64748b;">
                    <i class="fas fa-home"></i>
                    <span>Warga Aktif RT 17</span>
                </span>
            </div>
        </div>
    </div>

    <div class="rt-section-title">
        <i class="fas fa-compass"></i>
        <span>Layanan Informasi Warga</span>
    </div>

    <div class="row">
        <div class="col-md-6 mb-3">
            <a href="{{ url('guest/list_iuran_warga') }}" class="rt-action-card">
                <div class="rt-action-icon" style="background:#f0fdfa; color:#0f766e;">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
                <div>
                    <p class="rt-action-title">List Iuran Warga</p>
                    <p class="rt-action-desc">Cek status pembayaran iuran bulanan berdasarkan blok &amp; tahun.</p>
                </div>
                <i class="fas fa-chevron-right rt-action-arrow"></i>
            </a>
        </div>

        <div class="col-md-6 mb-3">
            <a href="{{ url('keuangan/rpt/list_lpj') }}" class="rt-action-card">
                <div class="rt-action-icon" style="background:#f0fdf4; color:#16a34a;">
                    <i class="fas fa-file-alt"></i>
                </div>
                <div>
                    <p class="rt-action-title">Laporan Keuangan (LPJ)</p>
                    <p class="rt-action-desc">Transparansi daftar pemasukan dan pengeluaran kas RT 17.</p>
                </div>
                <i class="fas fa-chevron-right rt-action-arrow"></i>
            </a>
        </div>
    </div>
@stop

@push('css')
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
@endpush

@push('js')
    <script src="{{ asset('js/dashboard.js') }}"></script>
@endpush
