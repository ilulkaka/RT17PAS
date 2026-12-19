@extends('layout.app')

@section('content_header_title', 'Profil Saya')

@section('content_body')
    <div class="row justify-content-center">
        <div class="col-xl-7 col-lg-8 col-md-10">
            <div class="card">
                <div class="rt-profile-hero">
                    <img class="rt-profile-avatar mb-3" src="{{ asset('/assets/img/userweb.png') }}"
                        alt="Foto profil {{ Auth::user()->name }}">
                    <h3 class="font-weight-bold mb-1" style="font-size: 1.45rem;">{{ Auth::user()->name }}</h3>
                    <div class="d-inline-flex align-items-center px-3 py-1"
                        style="background: rgba(255,255,255,0.18); border-radius: 999px; font-size: 0.85rem;">
                        <i class="fas fa-id-card mr-2"></i>NIK: {{ Auth::user()->nik }}
                    </div>
                </div>

                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <div class="rt-info-block">
                                <h6><i class="fas fa-building mr-1 text-teal"></i> Section / Departemen</h6>
                                <div class="d-flex flex-wrap" style="gap: 0.4rem;">
                                    @forelse (Auth::user()->departments as $d)
                                        <span class="rt-badge rt-badge-primary">
                                            <i class="fas fa-circle" style="font-size: 0.45rem;"></i>
                                            {{ $d->section }}
                                        </span>
                                    @empty
                                        <span class="text-muted" style="font-size: 0.85rem;">Belum ada section.</span>
                                    @endforelse
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="rt-info-block">
                                <h6><i class="fas fa-shield-alt mr-1 text-teal"></i> Role &amp; Permission</h6>
                                @forelse (Auth::user()->roles as $r)
                                    <div class="mb-2">
                                        <span class="rt-badge rt-badge-success mb-1">
                                            <i class="fas fa-user-shield"></i> {{ strtoupper($r->name) }}
                                        </span>
                                        <div class="d-flex flex-wrap mt-1" style="gap: 0.35rem;">
                                            @foreach ($r->permissions as $p)
                                                <span class="rt-badge rt-badge-slate">{{ $p->name }}</span>
                                            @endforeach
                                        </div>
                                    </div>
                                @empty
                                    <span class="text-muted" style="font-size: 0.85rem;">Belum ada role.</span>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card-footer d-flex justify-content-end">
                    <button type="button" class="btn btn-update px-4" id="btn-pass">
                        <i class="fas fa-key mr-1"></i> Ganti Password
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Ganti Password -->
    <div class="modal fade" id="gntpass-modal" tabindex="-1" role="dialog" aria-labelledby="gntPassTitle"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="gntPassTitle">
                        <i class="fas fa-key mr-2"></i>Ganti Password
                    </h5>
                    <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="form-gantipassword" method="POST">
                    @csrf
                    <input type="hidden" id="id-user" name="id-user">
                    <div class="modal-body">
                        <div class="mb-3 px-3 py-2" style="background:#f8fafc; border-radius:0.5rem; border:1px solid #e2e8f0;">
                            <small class="text-muted d-block">Akun</small>
                            <strong id="edit-user">{{ Auth::user()->name }}</strong>
                        </div>
                        <div class="form-group">
                            <label class="form-label-strong" for="edit-passlama">Password Lama</label>
                            <input type="password" id="edit-passlama" name="passlama" class="form-control"
                                placeholder="Masukkan password saat ini" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label-strong" for="newpass1">Password Baru</label>
                            <input type="password" name="newpass1" id="newpass1" class="form-control"
                                placeholder="Minimal 6 karakter" required>
                        </div>
                        <div class="form-group mb-0">
                            <label class="form-label-strong" for="newpass2">Ulangi Password Baru</label>
                            <input type="password" name="newpass2" id="newpass2" class="form-control"
                                placeholder="Konfirmasi password baru" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-keluar" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-update px-4" id="btn-save">
                            <i class="fas fa-save mr-1"></i> Update
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@stop

@push('js')
    <script type="text/javascript">
        $(document).ready(function() {
            $("#btn-pass").click(function() {
                $("#gntpass-modal").modal("toggle");
            });
            $("#form-gantipassword").submit(function(e) {
                e.preventDefault();
                var d = $(this).serialize();
                if ($("#newpass1").val() != $("#newpass2").val()) {
                    fireAlert("error", "Password baru tidak sama !");
                } else {
                    Swal.fire({
                        title: "Apakah anda akan merubah password?",
                        type: "info",
                        showCancelButton: true,
                        confirmButtonText: "Update",
                        confirmButtonColor: "#0f766e",
                    }).then((result) => {
                        if (result.value) {
                            $.ajax({
                                url: APP_BACKEND + "user/update-pass",
                                type: 'POST',
                                dataType: 'json',
                                data: d,
                                beforeSend: function(xhr) {
                                    xhr.setRequestHeader("Authorization", "Bearer " + key);
                                },
                            }).done(function(resp) {
                                if (resp.success) {
                                    $("#gntpass-modal").modal("toggle");
                                    fireAlert("success", resp.message).then(function() {
                                        window.location.href = "{{ route('logout') }}";
                                    });
                                } else {
                                    fireAlert("error", resp.message);
                                }
                            });
                        }
                    });
                }
            });
        });
    </script>
@endpush
