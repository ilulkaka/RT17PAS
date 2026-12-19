@extends('layout.app')
@section('plugins.Select2', true)

@section('content_header_title', 'Iuran Warga')
@section('content_header_subtitle', 'Rekap & input pembayaran iuran per blok')

@section('content_body')
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header card-color-list">
                    <h3 class="card-title">
                        <i class="fas fa-receipt"></i>
                        <span>List Iuran Warga</span>
                    </h3>
                    <button type="button" class="btn btn-tambah" id="add_iuran" name="add_iuran">
                        <i class="fas fa-plus mr-1"></i> Tambah Iuran
                    </button>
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

                        <div class="col-lg-4 col-md-5 d-flex gap-2">
                            <button class="btn btn-cari mr-2" id="btn_reload">
                                <i class="fa fa-search mr-1"></i> Tampilkan
                            </button>
                            <button class="btn btn-pdf-export" id="btn_pdf">
                                <i class="fas fa-file-pdf mr-1"></i> Cetak PDF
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

    <!-- Modal Add Iuran -->
    <div class="modal fade" id="modal_add_iuran" tabindex="-1" role="dialog" aria-labelledby="periodeModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <form id="frmAddIuran" class="w-100">
                @csrf
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="periodeModalLabel">
                            <i class="fas fa-plus-circle mr-2"></i>Tambah Pembayaran Iuran
                        </h5>
                        <button type="button" class="close" data-bs-dismiss="modal" aria-label="Tutup">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>

                    <div class="modal-body">
                        <div class="row">
                            <div class="form-group col-md-7">
                                <label class="form-label-strong" for="tgl_bayar">Tanggal Bayar</label>
                                <input type="date" class="form-control" name="tgl_bayar" id="tgl_bayar"
                                    value="{{ date('Y-m-d') }}" required>
                            </div>
                            <div class="form-group col-md-5">
                                <label class="form-label-strong" for="blok">Blok Rumah</label>
                                <input type="text" class="form-control" name="blok" id="blok"
                                    placeholder="A00/00" maxlength="6" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="form-group col-md-6">
                                <label class="form-label-strong" for="periode_awal">Periode Awal</label>
                                <input type="month" class="form-control" name="periode_awal" id="periode_awal" required>
                            </div>
                            <div class="form-group col-md-6">
                                <label class="form-label-strong" for="periode_akhir">Periode Akhir</label>
                                <input type="month" class="form-control" name="periode_akhir" id="periode_akhir" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="form-group col-md-6 mb-0">
                                <label class="form-label-strong" for="nominal">Nominal / Bulan (Rp)</label>
                                <input type="number" class="form-control" name="nominal" id="nominal" value="15000"
                                    min="0" required>
                            </div>
                            <div class="form-group col-md-6 mb-0">
                                <label class="form-label-strong" for="i_total">
                                    Total (Rp) <span id="cou" class="rt-badge rt-badge-primary ml-1"></span>
                                </label>
                                <input type="text" class="form-control font-weight-bold" name="i_total" id="i_total"
                                    style="background:#f0fdfa;" readonly>
                            </div>
                        </div>
                        <input type="hidden" class="form-control" name="jml_bulan" id="jml_bulan">
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-keluar" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-update" id="btn_submit">
                            <i class="fas fa-save mr-1"></i> Simpan
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Detail Iuran Warga -->
    <div class="modal fade" id="modal_detail_iuran_warga" tabindex="-1" role="dialog"
        aria-labelledby="modalShikakariLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalShikakariLabel">
                        <i class="fas fa-list-ul mr-2"></i>Detail Iuran Blok <b id="diw_blok"></b> &mdash; <b
                            id="diw_periode"></b>
                    </h5>
                    <button type="button" class="close" data-bs-dismiss="modal" aria-label="Tutup">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <div class="modal-body p-0">
                    <div class="table-responsive">
                        <table id="tb_detail_iuran_warga" class="table table-striped table-hover text-nowrap align-middle"
                            width="100%">
                            <thead>
                                <tr class="text-center">
                                    <th>Id</th>
                                    <th>Tgl Bayar</th>
                                    <th>Jumlah</th>
                                    <th>Periode</th>
                                    <th>Petugas</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-keluar" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@stop

@push('css')
    <link href="{{ asset('css/select2.css') }}" rel="stylesheet">
@endpush

@push('js')
    <script src="{{ asset('js/frm_iuran_warga.js') }}"></script>
    <script src="{{ asset('js/selectblok.js') }}"></script>
@endpush
