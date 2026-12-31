$(document).ready(function () {
    $(".select2").select2({
        theme: "bootstrap-5",
    });

    const blokInput = document.getElementById("blok");
    if (blokInput) {
        blokInput.addEventListener("input", function (e) {
            let value = e.target.value.toUpperCase().replace(/[^A-Z0-9]/g, "");
            if (value.length > 3) {
                value = value.slice(0, 3) + "/" + value.slice(3, 5);
            }
            e.target.value = value;
        });
    }

    $("#btn_tambah").on("click", function () {
        bootstrap.Modal.getOrCreateInstance(
            document.getElementById("modal_tw"),
        ).show();
    });

    getListWarga();

    $("#btn_reload").on("click", function () {
        getListWarga();
    });

    $("#frm_fedw").on("submit", function (e) {
        e.preventDefault();
        const $submitButton = $("#btn_submit");
        $submitButton.prop("disabled", true).html("Processing...");

        $.ajax({
            type: "POST",
            url: APP_BACKEND + "datas/ins_warga",
            dataType: "json",
            beforeSend: function (xhr) {
                xhr.setRequestHeader("Authorization", "Bearer " + key);
            },
            data: $(this).serialize(),
        })
            .done(function (resp) {
                if (resp.success) {
                    fireAlert("success", resp.message);
                    formReset();
                    indexAnggota = 0;
                    $("#list_anggota_keluarga").empty();
                    listWarga.ajax.reload(null, false);
                } else {
                    infoFireAlert(
                        "error",
                        resp.message || "Data warga gagal disimpan.",
                    );
                }
            })
            .fail(function (xhr) {
                infoFireAlert(
                    "error",
                    getWargaAjaxError(xhr, "Tidak dapat terhubung ke server!"),
                );
            })
            .always(function () {
                $submitButton
                    .prop("disabled", false)
                    .html('<i class="fas fa-save mr-1"></i> Save');
            });
    });

    $("#tb_list_warga").on("click", ".edtWarga", function (e) {
        e.preventDefault();
        var datas = listWarga.row($(this).parents("tr")).data();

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
        $("#e_list_anggota_keluarga").empty();
        indexAnggota = 0;

        bootstrap.Modal.getOrCreateInstance(
            document.getElementById("modal_ew"),
        ).show();
    });

    $("#frm_edw").on("submit", function (e) {
        e.preventDefault();
        const $submitButton = $("#e_btn_submit");
        $submitButton.prop("disabled", true).html("Processing...");

        $.ajax({
            type: "PATCH",
            url: APP_BACKEND + "datas/edt_warga",
            dataType: "json",
            beforeSend: function (xhr) {
                xhr.setRequestHeader("Authorization", "Bearer " + key);
            },
            data: $(this).serialize(),
        })
            .done(function (resp) {
                if (resp.success) {
                    fireAlert("success", resp.message);
                    bootstrap.Modal.getOrCreateInstance(
                        document.getElementById("modal_ew"),
                    ).hide();
                    listWarga.ajax.reload(null, false);
                } else {
                    infoFireAlert(
                        "error",
                        resp.message || "Data warga gagal diubah.",
                    );
                }
            })
            .fail(function (xhr) {
                infoFireAlert(
                    "error",
                    getWargaAjaxError(xhr, "Tidak dapat terhubung ke server!"),
                );
            })
            .always(function () {
                $submitButton
                    .prop("disabled", false)
                    .html('<i class="fas fa-save mr-1"></i> Save');
            });
    });

    $("#tb_list_warga").on("click", ".delWarga", function (e) {
        e.preventDefault();
        const row = listWarga.row($(this).closest("tr"));
        const warga = row.data();

        if (!warga) {
            infoFireAlert("error", "Data warga tidak ditemukan.");
            return;
        }

        Swal.fire({
            title: "Hapus Data Warga",
            text: `Data ${warga.nama} dan seluruh anggota keluarga dengan No KK ${warga.no_kk} akan dihapus. Lanjutkan?`,
            type: "warning",
            showCancelButton: true,
            confirmButtonText: "Ya, Hapus!",
            cancelButtonText: "Batal",
            confirmButtonColor: "#d33",
            cancelButtonColor: "#3085d6",
        }).then(function (result) {
            if (!result.value) {
                return;
            }

            $.ajax({
                type: "DELETE",
                url:
                    APP_BACKEND +
                    "datas/del_warga/" +
                    encodeURIComponent(warga.id_warga),
                dataType: "json",
                beforeSend: function (xhr) {
                    xhr.setRequestHeader("Authorization", "Bearer " + key);
                },
            })
                .done(function (resp) {
                    if (resp.success) {
                        fireAlert("success", resp.message);
                        listWarga.ajax.reload(null, false);
                    } else {
                        infoFireAlert(
                            "error",
                            resp.message || "Data warga gagal dihapus.",
                        );
                    }
                })
                .fail(function (xhr) {
                    infoFireAlert(
                        "error",
                        getWargaAjaxError(
                            xhr,
                            "Tidak dapat menghapus data warga.",
                        ),
                    );
                });
        });
    });

    $("#tb_list_warga").on("click", ".btnLihatAnggota", function (e) {
        e.preventDefault();
        const $row = $(this).closest("tr");
        const warga =
            listWarga.row($row).data() || listWarga.row($row.prev()).data();

        if (!warga) {
            infoFireAlert("error", "Data warga tidak ditemukan.");
            return;
        }

        currentNoKkAnggota = warga.no_kk;
        $("#anggota_keluarga_info").text(
            `${warga.nama} - No KK: ${warga.no_kk}`,
        );
        $("#frm_edit_anggota_keluarga").addClass("d-none").trigger("reset");
        bootstrap.Modal.getOrCreateInstance(
            document.getElementById("modal_anggota_keluarga"),
        ).show();
        loadAnggotaKeluarga(currentNoKkAnggota);
    });

    function loadAnggotaKeluarga(noKk) {
        $("#tb_anggota_keluarga")
            .empty()
            .append(
                $("<tr>").append(
                    $("<td>", {
                        colspan: 7,
                        class: "text-center text-muted",
                    }).text("Memuat anggota keluarga..."),
                ),
            );

        $.ajax({
            type: "GET",
            url: APP_BACKEND + "datas/list_anggota_keluarga",
            dataType: "json",
            data: {
                no_kk: noKk,
            },
            beforeSend: function (xhr) {
                xhr.setRequestHeader("Authorization", "Bearer " + key);
            },
        })
            .done(function (resp) {
                if (!resp.success) {
                    infoFireAlert(
                        "error",
                        resp.message || "Gagal memuat anggota keluarga.",
                    );
                    return;
                }

                const $tbody = $("#tb_anggota_keluarga").empty();
                if (!resp.data || resp.data.length === 0) {
                    $tbody.append(
                        $("<tr>").append(
                            $("<td>", {
                                colspan: 7,
                                class: "text-center text-muted",
                            }).text("Belum ada anggota keluarga."),
                        ),
                    );
                    return;
                }

                resp.data.forEach(function (anggota, index) {
                    const $editButton = $("<button>", {
                        type: "button",
                        class: "btn btn-sm btn-edit btnEditAnggota",
                        title: "Edit anggota",
                    })
                        .append($("<i>").addClass("fas fa-edit"))
                        .data("anggota", anggota);
                    const $deleteButton = $("<button>", {
                        type: "button",
                        class: "btn btn-sm btn-hapus btnHapusAnggota",
                        title: "Hapus anggota",
                    })
                        .append($("<i>").addClass("fas fa-trash"))
                        .data("anggota", anggota);

                    $tbody.append(
                        $("<tr>").append(
                            $("<td>").text(index + 1),
                            $("<td>").text(anggota.nama || "-"),
                            $("<td>").text(anggota.no_ktp || "-"),
                            $("<td>").text(anggota.hubungan || "-"),
                            $("<td>").text(anggota.jenis_kelamin || "-"),
                            $("<td>").text(anggota.tgl_lahir || "-"),
                            $("<td>").append(
                                $("<div>")
                                    .addClass("d-inline-flex")
                                    .css("gap", "0.35rem")
                                    .append($editButton, $deleteButton),
                            ),
                        ),
                    );
                });
            })
            .fail(function (xhr) {
                $("#tb_anggota_keluarga")
                    .empty()
                    .append(
                        $("<tr>").append(
                            $("<td>", {
                                colspan: 7,
                                class: "text-center text-danger",
                            }).text("Gagal memuat anggota keluarga."),
                        ),
                    );
                infoFireAlert(
                    "error",
                    getWargaAjaxError(xhr, "Tidak dapat terhubung ke server!"),
                );
            });
    }

    $("#tb_anggota_keluarga").on("click", ".btnEditAnggota", function () {
        const anggota = $(this).data("anggota");
        $("#edit_id_anggota_keluarga").val(anggota.id_anggota_keluarga);
        $("#edit_hubungan_anggota").val(anggota.hubungan);
        $("#edit_nama_anggota").val(anggota.nama);
        $("#edit_nik_anggota").val(anggota.no_ktp);
        $("#edit_jk_anggota").val(anggota.jenis_kelamin);
        $("#edit_tanggal_lahir_anggota").val(
            (anggota.tgl_lahir || "").slice(0, 10),
        );
        $("#frm_edit_anggota_keluarga").removeClass("d-none");
    });

    $("#btn_batal_edit_anggota").on("click", function () {
        $("#frm_edit_anggota_keluarga").trigger("reset").addClass("d-none");
    });

    $("#frm_edit_anggota_keluarga").on("submit", function (e) {
        e.preventDefault();
        const id = $("#edit_id_anggota_keluarga").val();
        const $submitButton = $("#btn_simpan_edit_anggota");
        $submitButton.prop("disabled", true).text("Processing...");

        $.ajax({
            type: "PATCH",
            url:
                APP_BACKEND +
                "datas/edt_anggota_keluarga/" +
                encodeURIComponent(id),
            dataType: "json",
            data: $(this).serialize(),
            beforeSend: function (xhr) {
                xhr.setRequestHeader("Authorization", "Bearer " + key);
            },
        })
            .done(function (resp) {
                if (resp.success) {
                    fireAlert("success", resp.message);
                    $("#frm_edit_anggota_keluarga")
                        .trigger("reset")
                        .addClass("d-none");
                    loadAnggotaKeluarga(currentNoKkAnggota);
                } else {
                    infoFireAlert(
                        "error",
                        resp.message || "Data anggota gagal diubah.",
                    );
                }
            })
            .fail(function (xhr) {
                infoFireAlert(
                    "error",
                    getWargaAjaxError(xhr, "Tidak dapat terhubung ke server!"),
                );
            })
            .always(function () {
                $submitButton
                    .prop("disabled", false)
                    .html('<i class="fas fa-save mr-1"></i> Simpan Perubahan');
            });
    });

    $("#tb_anggota_keluarga").on("click", ".btnHapusAnggota", function () {
        const anggota = $(this).data("anggota");

        Swal.fire({
            title: "Hapus Anggota Keluarga",
            text: `Hapus ${anggota.nama} dari daftar anggota keluarga?`,
            type: "warning",
            showCancelButton: true,
            confirmButtonText: "Ya, Hapus!",
            cancelButtonText: "Batal",
            confirmButtonColor: "#d33",
            cancelButtonColor: "#3085d6",
        }).then(function (result) {
            if (!result.value) {
                return;
            }

            $.ajax({
                type: "DELETE",
                url:
                    APP_BACKEND +
                    "datas/del_anggota_keluarga/" +
                    encodeURIComponent(anggota.id_anggota_keluarga),
                dataType: "json",
                beforeSend: function (xhr) {
                    xhr.setRequestHeader("Authorization", "Bearer " + key);
                },
            })
                .done(function (resp) {
                    if (resp.success) {
                        fireAlert("success", resp.message);
                        $("#frm_edit_anggota_keluarga")
                            .trigger("reset")
                            .addClass("d-none");
                        loadAnggotaKeluarga(currentNoKkAnggota);
                    } else {
                        infoFireAlert(
                            "error",
                            resp.message || "Data anggota gagal dihapus.",
                        );
                    }
                })
                .fail(function (xhr) {
                    infoFireAlert(
                        "error",
                        getWargaAjaxError(
                            xhr,
                            "Tidak dapat terhubung ke server!",
                        ),
                    );
                });
        });
    });

    $("#modal_anggota_keluarga").on("hidden.bs.modal", function () {
        currentNoKkAnggota = null;
        $("#frm_edit_anggota_keluarga").trigger("reset").addClass("d-none");
    });

    let currentNoKkAnggota = null;
    let indexAnggota = 0;

    $(document).on("click", "#btn_tambah_anggota", function () {
        $("#list_anggota_keluarga").append(formAnggotaKeluarga(indexAnggota++));
    });

    $(document).on("click", "#e_btn_tambah_anggota", function () {
        $("#e_list_anggota_keluarga").append(
            formAnggotaKeluarga(indexAnggota++),
        );
    });

    function formAnggotaKeluarga(index) {
        return `
        <div class="card anggota-item mb-3" data-index="${index}">
            <div class="card-body p-3">

                <div class="d-flex justify-content-between align-items-center mb-3">
                    <strong>
                        <i class="fas fa-user text-info mr-1"></i>
                        Anggota Keluarga
                    </strong>

                    <button type="button"
                        class="btn btn-sm btn-outline-danger btn_hapus_anggota">
                        <i class="fas fa-trash-alt"></i>
                    </button>
                </div>

                <div class="row">

                    <div class="form-group col-md-4">
                        <label>Hubungan Keluarga</label>
                        <select class="form-control"
                            name="anggota[${index}][hubungan]" required>
                            <option value="">Pilih...</option>
                            <option value="Istri">Istri</option>
                            <option value="Suami">Suami</option>
                            <option value="Anak">Anak</option>
                            <option value="Orang Tua">Orang Tua</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                    </div>

                    <div class="form-group col-md-8">
                        <label>Nama Lengkap</label>
                        <input type="text"
                            class="form-control"
                            name="anggota[${index}][nama]"
                            placeholder="Nama anggota keluarga"
                            required>
                    </div>

                    <div class="form-group col-md-6">
                        <label>No KTP / NIK</label>
                        <input type="text"
                            class="form-control"
                            name="anggota[${index}][nik]"
                            placeholder="16 digit NIK"
                            maxlength="16"
                            pattern="[0-9]{16}"
                            inputmode="numeric"
                            title="NIK harus terdiri dari 16 angka"
                            required>
                    </div>

                    <div class="form-group col-md-3">
                        <label>Jenis Kelamin</label>
                        <select class="form-control"
                            name="anggota[${index}][jk]" required>
                            <option value="">Pilih...</option>
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>

                    <div class="form-group col-md-3">
                        <label>Tanggal Lahir</label>
                        <input type="date"
                            class="form-control"
                            name="anggota[${index}][tanggal_lahir]"
                            required>
                    </div>

                </div>
            </div>
        </div>
    `;
    }

    // Hapus anggota keluarga
    $(document).on("click", ".btn_hapus_anggota", function () {
        $(this).closest(".anggota-item").remove();
    });

    // Reset daftar anggota ketika modal ditutup
    $("#modal_tw").on("hidden.bs.modal", function () {
        indexAnggota = 0;
        $("#list_anggota_keluarga").empty();
    });

    $("#modal_ew").on("hidden.bs.modal", function () {
        indexAnggota = 0;
        $("#e_list_anggota_keluarga").empty();
    });
});

function getWargaAjaxError(xhr, fallback) {
    const response = xhr.responseJSON;
    if (response && response.errors) {
        const firstError = Object.values(response.errors).flat()[0];
        if (firstError) {
            return firstError;
        }
    }

    return (response && response.message) || fallback;
}

var listWarga;
var canDeleteWarga = false;
function getListWarga() {
    if ($.fn.DataTable.isDataTable("#tb_list_warga")) {
        listWarga.ajax.reload();
    } else {
        listWarga = $("#tb_list_warga").DataTable({
            responsive: false,
            processing: true,
            serverSide: true,
            searching: false,
            ordering: false,
            ajax: {
                url: APP_BACKEND + "datas/list_warga",
                type: "GET",
                beforeSend: function (xhr) {
                    $("#btn_reload").attr("disabled", true);
                    xhr.setRequestHeader("Authorization", "Bearer " + key);
                },
                data: function (d) {
                    d.status_tinggal = $("#filter_status_tinggal").val();
                },
                complete: function () {
                    $("#btn_reload").attr("disabled", false);
                },
                error: function () {
                    $("#btn_reload").attr("disabled", false);
                },
                dataSrc: function (response) {
                    canDeleteWarga = response.can_delete_warga === true;
                    return response.data;
                },
            },
            columnDefs: [
                {
                    targets: [0],
                    visible: false,
                    searchable: false,
                },
                {
                    targets: [10],
                    data: null,
                    className: "text-center",
                    render: function () {
                        const deleteButton = canDeleteWarga
                            ? "<button type='button' class='btn btn-sm btn-hapus delWarga' title='Hapus'><i class='fas fa-trash'></i></button>"
                            : "";
                        return (
                            "<div class='d-inline-flex' style='gap:0.35rem;'>" +
                            "<button type='button' class='btn btn-sm btn-edit edtWarga' title='Edit'><i class='fas fa-edit'></i></button>" +
                            deleteButton +
                            "</div>"
                        );
                    },
                },
            ],

            columns: [
                {
                    data: "id_warga",
                    name: "id_warga",
                },
                {
                    data: "no_kk",
                    name: "no_kk",
                },
                {
                    data: "no_ktp",
                    name: "no_ktp",
                },
                {
                    data: "nama",
                    name: "nama",
                },
                {
                    data: "alamat_ktp",
                    name: "alamat_ktp",
                },
                {
                    data: "blok",
                    name: "blok",
                },
                {
                    data: "jenis_kelamin",
                    name: "jenis_kelamin",
                },
                {
                    data: "status_tinggal",
                    name: "status_tinggal",
                    render: function (data) {
                        const map = {
                            Stay: "rt-badge-primary",
                            Kontrak: "rt-badge-warning",
                            Kos: "rt-badge-slate",
                            Singgah: "rt-badge-slate",
                        };
                        const cls = map[data] || "rt-badge-slate";
                        return `<span class="rt-badge ${cls}">${data || "-"}</span>`;
                    },
                },
                {
                    data: "no_telp",
                    name: "no_telp",
                },
                // {
                //     data: "keterangan",
                //     name: "keterangan",
                // },
                {
                    data: null,
                    name: "anggota_keluarga",
                    className: "text-center",
                    orderable: false,
                    searchable: false,
                    render: function () {
                        return "<button type='button' class='btn btn-sm btn-info btnLihatAnggota'><i class='fas fa-users mr-1'></i>Lihat</button>";
                    },
                },
            ],
        });
    }
}

function formReset() {
    $("#frm_fedw").trigger("reset");
    $("#jk").val(null).trigger("change");
    $("#status_tinggal").val(null).trigger("change");
}
