@extends('layout.app')
@section('plugins.Select2', true)
@section('plugins.Chartjs', true)

@section('content_header_title', 'Dashboard')

@section('content_body')
    <div class="rt-hero">
        <div class="rt-hero-inner">
            <div class="rt-hero-brand">
                <img src="{{ asset('assets/img/RT17_Logo.png') }}" alt="Logo RT 17 PAS" class="rt-hero-logo">
                <div>
                    <h2 class="rt-hero-title">Halo, {{ Auth::user()->name ?? 'Pengurus' }}!</h2>
                    <p class="rt-hero-subtitle">Ringkasan keuangan &amp; data warga Perum Pasuruan Anggun Sejahtera RT 17.</p>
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
                        <p class="rt-stat-label">Saldo Kas</p>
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
                        <p class="rt-stat-label">Warga Terdaftar</p>
                        <h3 class="rt-stat-value" id="warga_terdaftar">0</h3>
                    </div>
                    <div class="rt-stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
                <a href="{{ url('datas/list_warga') }}" class="rt-stat-link">
                    <span>Kelola Data Warga</span>
                    <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>
    </div>

    <div class="rt-section-title">
        <i class="fas fa-bolt text-teal"></i>
        <span>Akses Cepat</span>
    </div>

    <div class="row">
        <div class="col-xl-3 col-md-6 mb-3">
            <a href="{{ url('keuangan/frm_iuran_warga') }}" class="rt-action-card">
                <div class="rt-action-icon" style="background:#f0fdfa; color:#0f766e;">
                    <i class="fas fa-receipt"></i>
                </div>
                <div>
                    <p class="rt-action-title">Iuran Warga</p>
                    <p class="rt-action-desc">Input &amp; rekap iuran per blok dan cetak PDF.</p>
                </div>
                <i class="fas fa-chevron-right rt-action-arrow"></i>
            </a>
        </div>

        <div class="col-xl-3 col-md-6 mb-3">
            <a href="{{ url('keuangan/frm_lpj') }}" class="rt-action-card">
                <div class="rt-action-icon" style="background:#f0fdf4; color:#16a34a;">
                    <i class="fas fa-file-invoice-dollar"></i>
                </div>
                <div>
                    <p class="rt-action-title">Entry LPJ</p>
                    <p class="rt-action-desc">Catat transaksi pemasukan dan pengeluaran kas.</p>
                </div>
                <i class="fas fa-chevron-right rt-action-arrow"></i>
            </a>
        </div>

        <div class="col-xl-3 col-md-6 mb-3">
            <a href="{{ url('keuangan/closing') }}" class="rt-action-card">
                <div class="rt-action-icon" style="background:#fffbeb; color:#d97706;">
                    <i class="fas fa-lock"></i>
                </div>
                <div>
                    <p class="rt-action-title">Closing Bulanan</p>
                    <p class="rt-action-desc">Tutup buku &amp; simpan saldo ke bulan berikutnya.</p>
                </div>
                <i class="fas fa-chevron-right rt-action-arrow"></i>
            </a>
        </div>

        <div class="col-xl-3 col-md-6 mb-3">
            <a href="{{ url('datas/list_warga') }}" class="rt-action-card">
                <div class="rt-action-icon" style="background:#fff1f2; color:#e11d48;">
                    <i class="fas fa-address-book"></i>
                </div>
                <div>
                    <p class="rt-action-title">Data Warga</p>
                    <p class="rt-action-desc">Lihat, tambah, dan perbarui data warga RT 17.</p>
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
