@extends('layout.app')

@section('content_header_title', 'Closing Bulanan')
@section('content_header_subtitle', 'Tutup buku bulanan dari tb_lpj ke tb_beginning')

@section('content_body')
    <div class="row">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-header rt-header-primary">
                    <h3 class="card-title">
                        <i class="fas fa-lock"></i>
                        <span>Proses Closing Keuangan</span>
                    </h3>
                </div>

                <div class="rt-filter-bar">
                    <div class="row align-items-end">
                        <div class="col-lg-3 col-md-4 col-sm-7 mb-2 mb-sm-0">
                            <label for="closing_periode">Pilih Bulan Closing</label>
                            <input type="month" class="form-control" id="closing_periode" value="{{ date('Y-m') }}">
                        </div>
                        <div class="col-lg-2 col-md-3 col-sm-5">
                            <button type="button" class="btn btn-cari w-100" id="btn_preview">
                                <i class="fas fa-sync-alt mr-1"></i> Cek Saldo
                            </button>
                        </div>
                        <div class="col-lg-7 col-md-5 mt-2 mt-md-0 text-md-right text-muted" style="font-size: 0.84rem;">
                            <i class="fas fa-info-circle text-teal mr-1"></i>
                            Contoh: closing <strong>Desember 2026</strong> menyimpan saldo akhir ke beginning <strong>Januari 2027</strong> (<code>2027-01-01</code>).
                        </div>
                    </div>
                </div>

                <div class="card-body">
                    <div id="closing_alert" class="d-none mb-3"></div>

                    <div class="row mb-3">
                        <div class="col-xl-3 col-md-6 mb-3 mb-xl-0">
                            <div class="rt-info-block">
                                <h6>
                                    <i class="fas fa-flag mr-1 text-teal"></i>
                                    Saldo Awal (<span id="lbl_periode_awal">-</span>)
                                </h6>
                                <div class="font-weight-bold" id="val_saldo_awal"
                                    style="font-size: 1.3rem; font-variant-numeric: tabular-nums; color: #0f172a;">
                                    Rp 0
                                </div>
                                <small id="badge_beginning_awal" class="d-inline-block mt-1"></small>
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6 mb-3 mb-xl-0">
                            <div class="rt-info-block">
                                <h6>
                                    <i class="fas fa-arrow-down mr-1 text-success"></i>
                                    Total Pemasukan (tb_lpj)
                                </h6>
                                <div class="font-weight-bold text-success" id="val_total_masuk"
                                    style="font-size: 1.3rem; font-variant-numeric: tabular-nums;">
                                    Rp 0
                                </div>
                                <small class="text-muted">Jenis: Masuk</small>
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6 mb-3 mb-xl-0">
                            <div class="rt-info-block">
                                <h6>
                                    <i class="fas fa-arrow-up mr-1 text-danger"></i>
                                    Total Pengeluaran (tb_lpj)
                                </h6>
                                <div class="font-weight-bold text-danger" id="val_total_keluar"
                                    style="font-size: 1.3rem; font-variant-numeric: tabular-nums;">
                                    Rp 0
                                </div>
                                <small class="text-muted">Jenis: Keluar</small>
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6">
                            <div class="rt-info-block" style="background: #f0fdfa; border-color: #99f6e4;">
                                <h6 style="color: #0f766e;">
                                    <i class="fas fa-wallet mr-1"></i>
                                    Saldo Akhir &rarr; Beginning
                                </h6>
                                <div class="font-weight-bold" id="val_saldo_akhir"
                                    style="font-size: 1.35rem; font-variant-numeric: tabular-nums; color: #0f766e;">
                                    Rp 0
                                </div>
                                <small class="text-muted">
                                    <span id="val_jml_transaksi">0</span> transaksi tercatat
                                </small>
                            </div>
                        </div>
                    </div>

                    <div class="p-3 d-flex justify-content-between align-items-center flex-wrap"
                        style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 0.65rem; gap: 1rem;">
                        <div>
                            <div class="font-weight-bold" style="color: #0f172a; font-size: 0.95rem;">
                                Target Penyimpanan (<code>tb_beginning</code>):
                                <span id="lbl_next_periode" class="rt-badge rt-badge-primary ml-1">-</span>
                            </div>
                            <small class="text-muted d-block mt-1">
                                Rentang perhitungan LPJ: <strong id="lbl_rentang_tgl">-</strong>
                            </small>
                            <div class="custom-control custom-checkbox mt-2 d-none" id="wrap_overwrite">
                                <input type="checkbox" class="custom-control-input" id="overwrite_beginning">
                                <label class="custom-control-label font-weight-bold text-warning" for="overwrite_beginning"
                                    style="color: #b45309 !important;">
                                    Timpa / perbarui nilai beginning yang sudah ada
                                </label>
                            </div>
                        </div>

                        <button type="button" class="btn btn-update px-4" id="btn_proses_closing" disabled>
                            <i class="fas fa-lock mr-1"></i> Proses Closing
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-header card-color-list">
                    <h3 class="card-title">
                        <i class="fas fa-history"></i>
                        <span>Riwayat Saldo Awal (<code>tb_beginning</code>)</span>
                    </h3>
                    <button type="button" class="btn btn-keluar btn-sm" id="btn_reload_beginning">
                        <i class="fas fa-sync-alt mr-1"></i> Muat Ulang
                    </button>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table id="tb_beginning" class="table table-bordered table-hover table-striped nowrap"
                            style="width:100%">
                            <thead>
                                <tr>
                                    <th>Seq</th>
                                    <th>Periode</th>
                                    <th class="text-right">Nominal Beginning</th>
                                    <th>Diinput Oleh</th>
                                    <th>Terakhir Diperbarui</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop

@push('js')
    <script src="{{ asset('js/closing.js') }}"></script>
@endpush
