@extends('layout.app')
@section('plugins.Select2', true)

@section('content_header_title', 'Manajemen User')
@section('content_header_subtitle', 'Daftar akun pengurus dan hak akses')

@section('content_body')
    <div class="card">
        <div class="card-header card-color-list">
            <h3 class="card-title">
                <i class="fas fa-user-friends"></i>
                <span>List User</span>
            </h3>
            <button type="button" class="btn btn-tambah" id="btn-add-user">
                <i class="fas fa-plus mr-1"></i> Tambah User
            </button>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover text-nowrap" id="tb_user" style="width:100%;">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User Name</th>
                            <th>Email</th>
                            <th>NIK</th>
                            <th>Status</th>
                            <th>Role</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="userModal" tabindex="-1" aria-labelledby="userModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="userModalLabel">Tambah User</h5>
                    <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="" id="frm-user">
                    <input type="hidden" name="id_user" id="id_user">
                    <div class="modal-body">
                        <div class="form-group">
                            <label class="form-label-strong" for="inputuser">Nama</label>
                            <input type="text" name="nama" class="form-control" id="inputuser"
                                placeholder="Nama User" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label-strong" for="emailuser">Email</label>
                            <input type="email" name="email" class="form-control" id="emailuser"
                                placeholder="Email User" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label-strong" for="passuser">Password</label>
                            <div class="d-flex" style="gap: 0.5rem;">
                                <input type="password" name="password" class="form-control" id="passuser"
                                    placeholder="Password User" required>
                                <button type="button" class="btn btn-outline-warning font-weight-bold text-nowrap"
                                    id="btn-reset">Reset</button>
                            </div>
                        </div>
                        <div class="form-group">
                            <div class="custom-control custom-switch">
                                <input type="checkbox" name="status" class="custom-control-input" id="customSwitch1">
                                <label class="custom-control-label font-weight-bold" for="customSwitch1">
                                    Status Akun Aktif (ON)
                                </label>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label-strong" for="department">Department / Section</label>
                            <select name="department[]" id="department" multiple="multiple"
                                class="select2 select2-hidden-accessible" data-placeholder="Pilih Department"
                                style="width: 100%;" tabindex="-1" aria-hidden="true" required>
                            </select>
                        </div>
                        <div class="form-group mb-0">
                            <label class="form-label-strong" for="role">Role</label>
                            <select name="role[]" id="role" multiple="multiple"
                                class="select2 select2-hidden-accessible" data-placeholder="Pilih Role"
                                style="width: 100%;" tabindex="-1" aria-hidden="true" required>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-keluar" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-update px-4">
                            <i class="fas fa-save mr-1"></i> Save changes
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
    <script src="{{ asset('js/userlist.js') }}"></script>
@endpush
