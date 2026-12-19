@extends('layout.app')
@section('plugins.Select2', true)

@section('content_header_title', 'Registrasi Akses')
@section('content_header_subtitle', 'Kelola Department, Permission, dan Role')

@section('content_body')
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header card-color-list">
                    <h3 class="card-title">
                        <i class="fas fa-building"></i>
                        <span>Department Register</span>
                    </h3>
                    <button type="button" class="btn btn-tambah btn-sm" id="btn-add-dept">
                        <i class="fas fa-plus mr-1"></i> Tambah
                    </button>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover text-nowrap" id="tb_dept" style="width:100%;">
                            <thead>
                                <tr>
                                    <th style="width: 6%;">ID</th>
                                    <th>Dept</th>
                                    <th>Group</th>
                                    <th>Section</th>
                                    <th style="width: 12%">Action</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header card-color-list">
                    <h3 class="card-title">
                        <i class="fas fa-lock"></i>
                        <span>Permissions Register</span>
                    </h3>
                    <button type="button" class="btn btn-tambah btn-sm" id="btn-add-permit">
                        <i class="fas fa-plus mr-1"></i> Tambah
                    </button>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover text-nowrap" id="tb_permission" style="width:100%;">
                            <thead>
                                <tr>
                                    <th style="width: 8%;">ID</th>
                                    <th>Name</th>
                                    <th style="width: 16%">Action</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card">
                <div class="card-header card-color-list">
                    <h3 class="card-title">
                        <i class="fas fa-user-shield"></i>
                        <span>Role Register</span>
                    </h3>
                    <button type="button" class="btn btn-tambah btn-sm" id="btn-add-role">
                        <i class="fas fa-plus mr-1"></i> Tambah
                    </button>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover text-nowrap" id="tb_role" style="width:100%;">
                            <thead>
                                <tr>
                                    <th style="width: 8%;">ID</th>
                                    <th>Name</th>
                                    <th>Permissions</th>
                                    <th style="width: 16%">Action</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Department -->
    <div class="modal fade" id="deptModal" tabindex="-1" aria-labelledby="deptModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deptModalLabel">Tambah Department</h5>
                    <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="" id="frm-dept">
                    <input type="hidden" name="id_dept" id="id_dept">
                    <div class="modal-body">
                        <div class="form-group">
                            <label class="form-label-strong" for="dept">Departemen</label>
                            <input type="text" name="dept" class="form-control" id="dept"
                                placeholder="Nama Department" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label-strong" for="group">Group</label>
                            <input type="text" name="group" class="form-control" id="group"
                                placeholder="Nama Group" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label-strong" for="section">Section</label>
                            <input type="text" name="section" class="form-control" id="section"
                                placeholder="Nama Section" required>
                        </div>
                        <div class="form-group mb-0">
                            <label class="form-label-strong" for="jenis">Jenis</label>
                            <select name="jenis" id="jenis" class="form-control">
                                <option value="">Pilih...</option>
                                <option value="DIRECT">DIRECT</option>
                                <option value="INDIRECT">INDIRECT</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-keluar" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-update px-4">Save changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Role -->
    <div class="modal fade" id="roleModal" tabindex="-1" aria-labelledby="roleModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="roleModalLabel">Tambah Role</h5>
                    <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="" id="frm-role">
                    <input type="hidden" name="id_role" id="id_role">
                    <div class="modal-body">
                        <div class="form-group">
                            <label class="form-label-strong" for="inputrole">Nama Role</label>
                            <input type="text" name="nama" class="form-control" id="inputrole"
                                placeholder="Nama Role" required>
                        </div>
                        <div class="form-group mb-0">
                            <label class="form-label-strong" for="permit">Permissions</label>
                            <select name="permit[]" id="permit" multiple="multiple"
                                class="select2 select2-hidden-accessible" data-placeholder="Pilih Permission"
                                style="width: 100%;" tabindex="-1" aria-hidden="true">
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-keluar" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-update px-4">Save changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Permission -->
    <div class="modal fade" id="permitModal" tabindex="-1" aria-labelledby="permitModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="permitModalLabel">Tambah Permission</h5>
                    <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="" id="frm-permit">
                    <input type="hidden" name="id_permit" id="id_permit">
                    <div class="modal-body">
                        <div class="form-group mb-0">
                            <label class="form-label-strong" for="inputpermit">Nama Permission</label>
                            <input type="text" name="nama" class="form-control" id="inputpermit"
                                placeholder="Nama Permission" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-keluar" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-update px-4">Save changes</button>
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
    <script src="{{ asset('js/register.js') }}"></script>
@endpush
