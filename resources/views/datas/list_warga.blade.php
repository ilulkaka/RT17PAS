@extends('layout.app')
@section('plugins.Select2', true)

@section('content_header_title', 'Data Warga')
@section('content_header_subtitle', 'Kelola daftar warga Perum Pasuruan Anggun Sejahtera RT 17')

@section('content_body')
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header card-color-list">
                    <h3 class="card-title">
                        <i class="fas fa-users"></i>
                        <span>List Warga</span>
                    </h3>
                    <button type="button" class="btn btn-tambah" id="btn_tambah" name="btn_tambah">
                        <i class="fas fa-user-plus mr-1"></i> Tambah Warga
                    </button>
                </div>

                <div class="rt-filter-bar">
                    <div class="row align-items-end">
                        <div class="col-lg-3 col-md-4 col-sm-7 mb-2 mb-sm-0">
                            <label for="filter_status_tinggal">Status Tinggal</label>
                            <select name="filter_status_tinggal" id="filter_status_tinggal" class="form-control select2">
                                <option value="Stay">Stay</option>
                                <option value="Kontrak">Kontrak</option>
                                <option value="Singgah">Singgah</option>
                                <option value="Kos">Kos</option>
                                <option value="All">Semua Status</option>
                            </select>
                        </div>
                        <div class="col-lg-2 col-md-3 col-sm-5">
                            <button class="btn btn-cari w-100" id="btn_reload">
                                <i class="fa fa-search mr-1"></i> Tampilkan
                            </button>
                        </div>
                    </div>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table id="tb_list_warga" class="table table-hover table-striped nowrap" style="width:100%">
                            <thead>
                                <tr>
                                    <th>id</th>
                                    <th>No KK</th>
                                    <th>No KTP</th>
                                    <th>Nama</th>
                                    <th>Alamat</th>
                                    <th>Blok</th>
                                    <th>JK</th>
                                    <th>Status Tinggal</th>
                                    <th>No Telp</th>
                                    <th>Keterangan</th>
                                    <th style="width: 10%">Action</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Tambah Warga -->
    <div class="modal fade" id="modal_tw" tabindex="-1" aria-labelledby="modalTwTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-info">
                    <h4 class="modal-title" id="modalTwTitle">
                        <i class="fas fa-user-plus mr-2"></i>Form Entry Data Warga
                    </h4>
                    <button type="button" class="close" data-bs-dismiss="modal" aria-label="Tutup">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="frm_fedw">
                    @csrf
                    <div class="modal-body">
                        <div class="row">
                            <div class="form-group col-md-6">
                                <label class="form-label-strong" for="no_kk">No KK</label>
                                <input type="text" class="form-control" name="no_kk" id="no_kk"
                                    placeholder="Nomor Kartu Keluarga" required pattern="\d+"
                                    title="Hanya angka yang diperbolehkan">
                            </div>
                            <div class="form-group col-md-6">
                                <label class="form-label-strong" for="no_ktp">No KTP</label>
                                <input type="text" class="form-control" name="no_ktp" id="no_ktp"
                                    placeholder="Nomor Kartu Tanda Penduduk" required pattern="\d+"
                                    title="Hanya angka yang diperbolehkan">
                            </div>
                            <div class="form-group col-md-8">
                                <label class="form-label-strong" for="nama">Nama Warga</label>
                                <input type="text" class="form-control" name="nama" id="nama"
                                    placeholder="Nama lengkap warga" required>
                            </div>
                            <div class="form-group col-md-4">
                                <label class="form-label-strong" for="blok">Blok Rumah</label>
                                <input type="text" class="form-control" name="blok" id="blok"
                                    placeholder="A00/00" maxlength="6" required>
                            </div>
                            <div class="form-group col-md-12">
                                <label class="form-label-strong" for="alamat">Alamat Sesuai KTP</label>
                                <textarea name="alamat" id="alamat" rows="2" class="form-control"
                                    placeholder="Alamat lengkap sesuai KTP" required></textarea>
                            </div>
                            <div class="form-group col-md-4">
                                <label class="form-label-strong" for="jk">Jenis Kelamin</label>
                                <select name="jk" id="jk" class="form-control" required>
                                    <option value="">Pilih...</option>
                                    <option value="L">Laki-laki</option>
                                    <option value="P">Perempuan</option>
                                </select>
                            </div>
                            <div class="form-group col-md-4">
                                <label class="form-label-strong" for="status_tinggal">Status Tinggal</label>
                                <select name="status_tinggal" id="status_tinggal" class="form-control" required>
                                    <option value="">Pilih...</option>
                                    <option value="Stay">Stay</option>
                                    <option value="Kontrak">Kontrak</option>
                                    <option value="Kos">Kos</option>
                                    <option value="Singgah">Singgah</option>
                                </select>
                            </div>
                            <div class="form-group col-md-4">
                                <label class="form-label-strong" for="no_telp">No Telp / WA</label>
                                <input type="text" class="form-control" name="no_telp" id="no_telp"
                                    placeholder="08xxxxxxxxxx">
                            </div>
                            <div class="form-group col-md-12 mb-0">
                                <label class="form-label-strong" for="keterangan">Keterangan</label>
                                <textarea name="keterangan" id="keterangan" rows="2" class="form-control"
                                    placeholder="Isi keterangan jika ada..."></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-keluar" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-update px-4" id="btn_submit">
                            <i class="fas fa-save mr-1"></i> Save
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Edit Warga -->
    <div class="modal fade" id="modal_ew" tabindex="-1" aria-labelledby="modalEwTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header bg-success">
                    <h4 class="modal-title" id="modalEwTitle">
                        <i class="fas fa-user-edit mr-2"></i>Edit Data Warga
                    </h4>
                    <button type="button" class="close" data-bs-dismiss="modal" aria-label="Tutup">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="frm_edw">
                    @csrf
                    <input type="hidden" name="e_id_warga" id="e_id_warga">
                    <div class="modal-body">
                        <div class="row">
                            <div class="form-group col-md-6">
                                <label class="form-label-strong" for="e_no_kk">No KK</label>
                                <input type="text" class="form-control" name="e_no_kk" id="e_no_kk"
                                    placeholder="Nomor Kartu Keluarga" required pattern="\d+"
                                    title="Hanya angka yang diperbolehkan">
                            </div>
                            <div class="form-group col-md-6">
                                <label class="form-label-strong" for="e_no_ktp">No KTP</label>
                                <input type="text" class="form-control" name="e_no_ktp" id="e_no_ktp"
                                    placeholder="Nomor Kartu Tanda Penduduk" required pattern="\d+"
                                    title="Hanya angka yang diperbolehkan">
                            </div>
                            <div class="form-group col-md-8">
                                <label class="form-label-strong" for="e_nama">Nama Warga</label>
                                <input type="text" class="form-control" name="e_nama" id="e_nama"
                                    placeholder="Nama lengkap warga" required>
                            </div>
                            <div class="form-group col-md-4">
                                <label class="form-label-strong" for="e_blok">Blok Rumah</label>
                                <input type="text" class="form-control" name="e_blok" id="e_blok"
                                    placeholder="A00/00" maxlength="6" required>
                            </div>
                            <div class="form-group col-md-12">
                                <label class="form-label-strong" for="e_alamat">Alamat Sesuai KTP</label>
                                <textarea name="e_alamat" id="e_alamat" rows="2" class="form-control"
                                    placeholder="Alamat lengkap sesuai KTP" required></textarea>
                            </div>
                            <div class="form-group col-md-3">
                                <label class="form-label-strong" for="e_jk">Jenis Kelamin</label>
                                <select name="e_jk" id="e_jk" class="form-control" required>
                                    <option value="">Pilih...</option>
                                    <option value="L">Laki-laki</option>
                                    <option value="P">Perempuan</option>
                                </select>
                            </div>
                            <div class="form-group col-md-3">
                                <label class="form-label-strong" for="e_status_tinggal">Status Tinggal</label>
                                <select name="e_status_tinggal" id="e_status_tinggal" class="form-control" required>
                                    <option value="">Pilih...</option>
                                    <option value="Stay">Stay</option>
                                    <option value="Kontrak">Kontrak</option>
                                    <option value="Kos">Kos</option>
                                    <option value="Singgah">Singgah</option>
                                </select>
                            </div>
                            <div class="form-group col-md-3">
                                <label class="form-label-strong" for="e_no_telp">No Telp / WA</label>
                                <input type="text" class="form-control" name="e_no_telp" id="e_no_telp"
                                    placeholder="08xxxxxxxxxx">
                            </div>
                            <div class="form-group col-md-3">
                                <label class="form-label-strong" for="e_status_warga">Status Warga</label>
                                <select name="e_status_warga" id="e_status_warga" class="form-control" required>
                                    <option value="Terdaftar">Terdaftar</option>
                                    <option value="Pindah">Pindah</option>
                                </select>
                            </div>
                            <div class="form-group col-md-12 mb-0">
                                <label class="form-label-strong" for="e_keterangan">Keterangan</label>
                                <textarea name="e_keterangan" id="e_keterangan" rows="2" class="form-control"
                                    placeholder="Isi keterangan jika ada..."></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-keluar" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-update px-4" id="e_btn_submit">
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
    <script src="{{ asset('js/list_warga.js') }}"></script>
@endpush
