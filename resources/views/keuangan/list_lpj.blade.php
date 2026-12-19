@extends('layout.app')
@section('plugins.Select2', true)

@section('content_header_title', 'List LPJ')
@section('content_header_subtitle', 'Laporan pemasukan dan pengeluaran kas RT 17')

@section('content_body')
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header card-color-list">
                    <h3 class="card-title">
                        <i class="fas fa-balance-scale"></i>
                        <span>List Pemasukan dan Pengeluaran</span>
                    </h3>
                    <button class="btn btn-pdf-export" id="btn_pdf">
                        <i class="fas fa-file-pdf mr-1"></i> Cetak PDF
                    </button>
                </div>

                <div class="rt-filter-bar">
                    <div class="row align-items-end">
                        <div class="col-lg-2 col-md-3 col-sm-6 mb-2 mb-md-0">
                            <label for="tgl_awal">Tanggal Awal</label>
                            <input type="date" class="form-control" id="tgl_awal" value="{{ date('Y-m') . '-01' }}">
                        </div>
                        <div class="col-lg-2 col-md-3 col-sm-6 mb-2 mb-md-0">
                            <label for="tgl_akhir">Tanggal Akhir</label>
                            <input type="date" class="form-control" id="tgl_akhir" value="{{ date('Y-m-d') }}">
                        </div>
                        <div class="col-lg-3 col-md-3 col-sm-6 mb-2 mb-md-0">
                            <label for="jenis">Jenis Transaksi</label>
                            <select name="jenis" id="jenis" class="form-control select2">
                                <option value="All">Semua</option>
                                <option value="Masuk">Masuk</option>
                                <option value="Keluar">Keluar</option>
                            </select>
                        </div>
                        <div class="col-lg-2 col-md-3 col-sm-6">
                            <button class="btn btn-cari w-100" id="btn_reload">
                                <i class="fa fa-search mr-1"></i> Tampilkan
                            </button>
                        </div>
                    </div>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table id="tb_list_lpj" class="table table-bordered table-hover table-striped nowrap"
                            style="width:100%">
                            <thead>
                                <tr>
                                    <th>id</th>
                                    <th>Tanggal</th>
                                    <th>Deskripsi</th>
                                    <th>Jenis</th>
                                    <th>Nominal</th>
                                    <th>PIC</th>
                                    <th>Keterangan</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop

@push('css')
    <link href="{{ asset('css/select2.css') }}" rel="stylesheet">
@endpush

@push('js')
    <script src="{{ asset('js/list_lpj.js') }}"></script>
@endpush
