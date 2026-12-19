$(document).ready(function() {

    $('.select2').select2({
        theme: 'bootstrap-5'
    });

    const blokInput = document.getElementById('blok');
    if (blokInput) {
        blokInput.addEventListener('input', function (e) {
            let value = e.target.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
            if (value.length > 3) {
                value = value.slice(0, 3) + '/' + value.slice(3, 5);
            }
            e.target.value = value;
        });
    }

    $("#btn_tambah").on("click", function() {
        var myModal = new bootstrap.Modal(document.getElementById('modal_tw'));
        myModal.show();
    });

    getListWarga();

    $("#btn_reload").on("click", function() {
        getListWarga();
    });

    $('#modal_tw').on('hidden.bs.modal', function () {
        $('.modal-backdrop').remove();
        $('body').removeClass('modal-open');
    });


    $("#frm_fedw").on("submit", function(e) {
        e.preventDefault();
        var datas = $(this).serialize();
        $("#btn_submit").prop("disabled", true).text("Processing...");
        $.ajax({
            type: "POST",
            url: APP_BACKEND + "datas/ins_warga",
            beforeSend: function(xhr) {
                xhr.setRequestHeader("Authorization", "Bearer " + key);
            },
            data: datas,
        })
            .done(function(resp) {
                if (resp.success) {
                    fireAlert("success", resp.message);
                    formReset();
                    listWarga.ajax.reload(null, false);
                } else {
                    infoFireAlert("error", resp.message);
                }
            })
            .fail(function() {
                infoFireAlert("error", "Tidak dapat terhubung ke server!");
            })
            .always(function() {
                $("#btn_submit").prop("disabled", false).text("Save");
            });
    });

    $("#tb_list_warga").on('click', '.edtWarga', function(e) {
        e.preventDefault();
        var datas = listWarga.row($(this).parents('tr')).data();

        $("#e_id_warga").val(datas.id_warga);
        $("#e_no_kk").val(datas.no_kk);
        $("#e_no_ktp").val(datas.no_ktp);
        $("#e_nama").val(datas.nama);
        $("#e_alamat").val(datas.alamat_ktp);
        $("#e_blok").val(datas.blok);
        $("#e_jk").val(datas.jenis_kelamin);
        $("#e_status_tinggal").val(datas.status_tinggal);
        $("#e_no_telp").val(datas.no_telp);
        $("#e_status_warga").val(datas.status_warga);
        $("#e_keterangan").val(datas.keterangan);

        $("#modal_ew").modal("show");
    });

    $("#frm_edw").on("submit", function(e) {
        e.preventDefault();
        var datas = $(this).serialize();
        $("#e_btn_submit").prop("disabled", true).text("Processing...");
        $.ajax({
            type: "PATCH",
            url: APP_BACKEND + "datas/edt_warga",
            beforeSend: function(xhr) {
                xhr.setRequestHeader("Authorization", "Bearer " + key);
            },
            data: datas,
        })
            .done(function(resp) {
                if (resp.success) {
                    fireAlert("success", resp.message);
                    $("#modal_ew").modal("toggle");
                    listWarga.ajax.reload(null, false);
                } else {
                    infoFireAlert("error", resp.message);
                }
            })
            .fail(function() {
                infoFireAlert("error", "Tidak dapat terhubung ke server!");
            })
            .always(function() {
                $("#e_btn_submit").prop("disabled", false).text("Save");
            });
    });

    $("#tb_list_warga").on('click', '.delWarga', function(e) {
        e.preventDefault();
        var datas = listWarga.row($(this).parents('tr')).data();

        infoFireAlert("info", "Under Development");
    });

});


var listWarga;
function getListWarga (){
    if ($.fn.DataTable.isDataTable('#tb_list_warga')) {
        listWarga.ajax.reload();
    } else {
        listWarga = $('#tb_list_warga').DataTable({
            responsive: true,
            processing: true,
            serverSide: true,
            searching: false,
            ordering: false,
            ajax: {
                url: APP_BACKEND + 'datas/list_warga',
                type: "GET",
                beforeSend: function(xhr) {
                    $("#btn_reload").attr("disabled", true);
                    xhr.setRequestHeader("Authorization", "Bearer " + key);
                },
                data: function(d) {
                    d.status_tinggal = $("#filter_status_tinggal").val();
                },
                complete: function() {
                    $("#btn_reload").attr("disabled", false);
                },
                error: function() {
                    $("#btn_reload").attr("disabled", false);
                }
            },
            columnDefs: [{
                    targets: [0],
                    visible: false,
                    searchable: false
                },
                {
                    targets: [10],
                    data: null,
                    className: 'text-center',
                    render: function() {
                        return "<div class='d-inline-flex' style='gap:0.35rem;'>" +
                            "<button type='button' class='btn btn-sm btn-edit edtWarga' title='Edit'><i class='fas fa-edit'></i></button>" +
                            "<button type='button' class='btn btn-sm btn-hapus delWarga' title='Hapus'><i class='fas fa-trash'></i></button>" +
                            "</div>";
                    }
                }

            ],

            columns: [{
                    data: 'id_warga',
                    name: 'id_warga',
                },
                {
                    data: 'no_kk',
                    name: 'no_kk',
                },
                {
                    data: 'no_ktp',
                    name: 'no_ktp',
                },
                {
                    data: 'nama',
                    name: 'nama',
                },
                {
                    data: 'alamat_ktp',
                    name: 'alamat_ktp',
                },
                {
                    data: 'blok',
                    name: 'blok',
                },
                {
                    data: 'jenis_kelamin',
                    name: 'jenis_kelamin',
                },
                {
                    data: 'status_tinggal',
                    name: 'status_tinggal',
                    render: function(data) {
                        const map = {
                            Stay: 'rt-badge-primary',
                            Kontrak: 'rt-badge-warning',
                            Kos: 'rt-badge-slate',
                            Singgah: 'rt-badge-slate',
                        };
                        const cls = map[data] || 'rt-badge-slate';
                        return `<span class="rt-badge ${cls}">${data || '-'}</span>`;
                    }
                },
                {
                    data: 'no_telp',
                    name: 'no_telp'
                },
                {
                    data: 'keterangan',
                    name: 'keterangan',
                },           
            ],
        });
    }
}

function formReset (){
    $("#frm_fedw").trigger('reset');
    $("#jk").val(null).trigger('change');
    $("#status_tinggal").val(null).trigger('change');
}