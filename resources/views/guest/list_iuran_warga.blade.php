@extends('layout.app_guest')
@section('plugins.Select2', true)

@section('content_header_title', 'Iuran Warga')
@section('content_header_subtitle', 'Status pembayaran iuran per blok')

@section('content_body')
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header card-color-list">
                    <h3 class="card-title">
                        <i class="fas fa-receipt"></i>
                        <span>List Iuran Warga</span>
                    </h3>
                    <a href="{{ url('guest') }}" class="btn btn-keluar btn-sm">
                        <i class="fas fa-arrow-left mr-1"></i> Kembali
                    </a>
                </div>

                <div class="rt-filter-bar">
                    <div class="row align-items-end">
                        <div class="col-lg-2 col-md-3 col-sm-6 mb-2 mb-md-0">
                            <label for="periode">Periode Tahun</label>
                            <select class="form-control" id="periode" name="periode">
                                @for ($i = date('Y'); $i >= 2024; $i--)
                                    <option value="{{ $i }}" {{ $i == date('Y') ? 'selected' : '' }}>
                                        {{ $i }}
                                    </option>
                                @endfor
                            </select>
                        </div>

                        <div class="col-lg-3 col-md-4 col-sm-6 mb-2 mb-md-0">
                            <label for="selectblok">Blok</label>
                            <select class="form-control select2" id="selectblok" name="selectblok"></select>
                        </div>

                        <div class="col-lg-3 col-md-4">
                            <button class="btn btn-cari" id="btn_reload">
                                <i class="fa fa-search mr-1"></i> Tampilkan
                            </button>
                        </div>
                    </div>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table id="tb_list_iuran" class="table table-bordered table-hover table-striped nowrap"
                            style="width:100%">
                        </table>
                    </div>
                </div>
                <div class="card-footer text-muted" style="font-size: 0.82rem;">
                    <i class="fas fa-info-circle mr-1 text-teal"></i>
                    Tanda <strong>-</strong> menunjukkan belum ada pembayaran tercatat pada bulan tersebut.
                </div>
            </div>
        </div>
    </div>
@stop

@push('css')
    <link href="{{ asset('css/select2.css') }}" rel="stylesheet">
@endpush

@push('js')
    <script src="{{ asset('js/list_iuran_warga.js') }}"></script>
    <script src="{{ asset('js/selectblok_warga.js') }}"></script>
@endpush
