@extends('layout.app')
@section('plugins.Select2', true)

@section('content_header_title', 'Entry Laporan Keuangan')
@section('content_header_subtitle', 'Pencatatan pemasukan & pengeluaran kas RT 17')

@section('content_body')
    <div class="row justify-content-center">
        <div class="col-xl-7 col-lg-8 col-md-10">
            <div class="card">
                <div class="card-header rt-header-primary">
                    <h4 class="card-title">
                        <i class="fas fa-file-invoice-dollar"></i>
                        <span>Form Entry Laporan Keuangan (LPJ)</span>
                    </h4>
                </div>
                <form id="frm_felk">
                    @csrf
                    <div class="card-body">
                        <div class="row">
                            <div class="form-group col-md-6">
                                <label class="form-label-strong" for="tgl_transaksi">Tanggal Transaksi</label>
                                <input type="date" class="form-control" name="tgl_transaksi" id="tgl_transaksi"
                                    value="{{ date('Y-m-d') }}" required>
                            </div>

                            <div class="form-group col-md-6">
                                <label class="form-label-strong" for="jenis">Jenis Transaksi</label>
                                <select name="jenis" id="jenis" class="form-control" required>
                                    <option value="">Pilih Jenis...</option>
                                    <option value="Masuk">Masuk</option>
                                    <option value="Keluar">Keluar</option>
                                </select>
                            </div>

                            <div class="form-group col-md-12">
                                <label class="form-label-strong" for="deskripsi">Deskripsi</label>
                                <input class="form-control" list="list_deskripsi" id="deskripsi" name="deskripsi"
                                    placeholder="Ketik atau pilih deskripsi transaksi..." required>
                                <datalist id="list_deskripsi">
                                    <option value="Iuran Warga">
                                    <option value="Gaji Penarik Sampah">
                                    <option value="Ongkos Potong Rumput">
                                </datalist>
                            </div>

                            <div class="form-group col-md-6">
                                <label class="form-label-strong" for="nominal">Nominal (Rp)</label>
                                <input type="number" class="form-control" name="nominal" id="nominal"
                                    placeholder="Contoh: 150000" min="0" required>
                            </div>

                            <div class="form-group col-md-6">
                                <label class="form-label-strong" for="pic">PIC</label>
                                <input type="text" class="form-control" name="pic" id="pic"
                                    placeholder="Penanggung jawab (opsional)">
                            </div>

                            <div class="form-group col-md-12 mb-0">
                                <label class="form-label-strong" for="keterangan">Keterangan</label>
                                <textarea name="keterangan" id="keterangan" rows="3" class="form-control"
                                    placeholder="Tambahkan catatan atau rincian transaksi jika ada..."></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.75rem;">
                        <button type="button" class="btn btn-keluar" id="btn_list_lpj">
                            <i class="fas fa-list mr-1"></i> Lihat List LPJ
                        </button>
                        <button type="submit" class="btn btn-update px-4" id="btn_submit">
                            <i class="fas fa-save mr-1"></i> Save
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@stop

@push('css')
    <link href="{{ asset('css/select2.css') }}" rel="stylesheet">
@endpush

@push('js')
    <script src="{{ asset('js/frm_lpj.js') }}"></script>
@endpush
