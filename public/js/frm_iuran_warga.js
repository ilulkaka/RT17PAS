$(document).ready(function () {
    $(".select2").select2({
        theme: "bootstrap-5",
        tags: true,
    });

    let tahun = $("#periode").val();
    let blok1 = "All";
    loadTable(tahun, blok1);

    $("#btn_reload").on("click", function () {
        let tahun = $("#periode").val();
        let blok1 = $("#selectblok").val() || "All";
        loadTable(tahun, blok1);
    });

    $("#btn_pdf").on("click", function () {
        let periode = $("#periode").val();
        let blok = $("#selectblok").val() || "All";

        let url =
            APP_URL +
            "/keuangan/pdf_list_iuran/" +
            encodeURIComponent(periode) +
            "?blok=" +
            encodeURIComponent(blok);

        window.open(url, "_blank");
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

    $("#periode_awal").on("change", function () {
        $("#periode_akhir").val($(this).val());
        hitungJumlahBulan();
    });

    $("#periode_akhir").on("change", function () {
        hitungJumlahBulan();
    });

    $("#nominal").on("input change", function () {
        hitungJumlahBulan();
    });

    $("#add_iuran").on("click", function (e) {
        e.preventDefault();
        $("#modal_add_iuran").modal("show");
    });

    $("#frmAddIuran").on("submit", function (e) {
        e.preventDefault();
        var datas = $(this).serialize();
        $("#btn_submit").prop("disabled", true).text("Processing...");
        $.ajax({
            type: "POST",
            url: APP_BACKEND + "keuangan/ins_iuran_warga",
            beforeSend: function (xhr) {
                xhr.setRequestHeader("Authorization", "Bearer " + key);
            },
            data: datas,
        })
            .done(function (resp) {
                if (resp.success) {
                    fireAlert("success", resp.message);
                    $("#frmAddIuran")[0].reset();
                    $("#cou").text("");
                    table.ajax.reload(null, false);
                } else {
                    infoFireAlert("error", resp.message);
                }
            })
            .fail(function (xhr) {
                const msg =
                    xhr.responseJSON && xhr.responseJSON.message
                        ? xhr.responseJSON.message
                        : "Terjadi kesalahan saat menyimpan data iuran.";
                infoFireAlert("error", msg);
            })
            .always(function () {
                $("#btn_submit").prop("disabled", false).text("Simpan");
            });
    });

    $("#tb_list_iuran")
        .off("click", ".btn-detail")
        .on("click", ".btn-detail", function () {
            const blok = $(this).data("blok");
            const periode = $("#periode").val();

            $("#diw_blok").text(blok);
            $("#diw_periode").text(periode);

            getDetailIuranWarga();
            $("#modal_detail_iuran_warga").modal("show");
        });

    $("#tb_detail_iuran_warga").on("click", ".btn-hapus", function (e) {
        e.preventDefault();
        var row = $(this).closest("tr");
        var datas = detailIuranWarga.row(row).data();

        Swal.fire({
            title: "Hapus Data",
            text: "Apakah Anda yakin ingin menghapus data ini?",
            type: "question",
            showCancelButton: true,
            confirmButtonText: "Ya, Hapus!",
            cancelButtonText: "Cancel",
            confirmButtonColor: "#d33",
            cancelButtonColor: "#3085d6",
        }).then((result) => {
            if (result.value) {
                $.ajax({
                    type: "DELETE",
                    url: APP_BACKEND + "keuangan/del_iuran_warga/" + datas.id_iuran,
                    beforeSend: function (xhr) {
                        xhr.setRequestHeader("Authorization", "Bearer " + key);
                    },
                    dataType: "json",
                })
                    .done(function (resp) {
                        if (resp.success) {
                            fireAlert("success", resp.message);
                            detailIuranWarga.ajax.reload(null, false);
                            table.ajax.reload(null, false);
                        } else {
                            infoFireAlert("error", resp.message);
                        }
                    })
                    .fail(function () {
                        infoFireAlert("error", "Tidak dapat terhubung ke server!");
                    });
            }
        });
    });
});

var detailIuranWarga;
function getDetailIuranWarga() {
    if ($.fn.DataTable.isDataTable("#tb_detail_iuran_warga")) {
        detailIuranWarga.ajax.reload();
    } else {
        detailIuranWarga = $("#tb_detail_iuran_warga").DataTable({
            responsive: true,
            processing: true,
            serverSide: true,
            searching: false,
            ordering: false,
            ajax: {
                url: APP_BACKEND + "keuangan/detail_iuran_warga",
                type: "GET",
                beforeSend: function (xhr) {
                    xhr.setRequestHeader("Authorization", "Bearer " + key);
                },
                data: function (d) {
                    d.periode = $("#diw_periode").text();
                    d.blok = $("#diw_blok").text();
                    d.select_blok = $("#selectblok").val();
                },
            },
            columnDefs: [
                {
                    targets: [0],
                    visible: false,
                    searchable: false,
                },
                {
                    targets: [5],
                    data: null,
                    className: "text-center",
                    defaultContent: "<button type='button' class='btn btn-sm btn-hapus'><i class='fas fa-trash mr-1'></i>Hapus</button>",
                },
            ],
            columns: [
                {
                    data: "id_iuran",
                    name: "id_iuran",
                },
                {
                    data: "tgl_bayar",
                    name: "tgl_bayar",
                    className: "text-left",
                    render: formatTanggal,
                },
                {
                    data: "nominal",
                    name: "nominal",
                },
                {
                    data: "periode",
                    name: "periode",
                    className: "text-left",
                    render: formatTanggal,
                },
                {
                    data: "inputor",
                    name: "inputor",
                },
            ],
        });
    }
}

function formatTanggal(data) {
    if (!data) return "-";
    let dateObj = new Date(data);
    let day = String(dateObj.getDate()).padStart(2, "0");
    let month = String(dateObj.getMonth() + 1).padStart(2, "0");
    let year = dateObj.getFullYear();
    return `${day}-${month}-${year}`;
}

var table;

function generateColumns(tahun) {
    let columns = [{ data: "blok", title: "Blok" }];

    for (let i = 1; i <= 12; i++) {
        let bulan = i.toString().padStart(2, "0") + "-" + tahun;
        columns.push({
            data: bulan,
            title: bulan,
            render: function (data) {
                return data ? data : "-";
            },
        });
    }

    columns.push({
        data: null,
        title: "Aksi",
        className: "text-center",
        width: "50px",
        orderable: false,
        searchable: false,
        render: function (data, type, row) {
            return `<button class="btn btn-sm btn-edit btn-detail" data-blok="${row.blok}"><i class="fas fa-eye mr-1"></i>Detail</button>`;
        },
    });

    return columns;
}

function loadTable(tahun, blok1) {
    if (table) {
        table.destroy();
        $("#tb_list_iuran").empty();
    }

    table = $("#tb_list_iuran").DataTable({
        processing: true,
        serverSide: true,
        searching: false,
        ordering: false,
        lengthChange: false,
        ajax: {
            url: APP_BACKEND + "keuangan/list_iuran_warga",
            beforeSend: function (xhr) {
                $("#btn_reload").attr("disabled", true);
                xhr.setRequestHeader("Authorization", "Bearer " + key);
            },
            type: "GET",
            data: function (d) {
                d.periode = tahun;
                d.blok1 = blok1;
            },
            complete: function () {
                $("#btn_reload").attr("disabled", false);
            },
            error: function () {
                $("#btn_reload").attr("disabled", false);
            },
        },
        columns: generateColumns(tahun),
        scrollX: true,
    });
}

function hitungJumlahBulan() {
    let periodeAwal = $("#periode_awal").val();
    let periodeAkhir = $("#periode_akhir").val();
    let nominal = parseFloat($("#nominal").val()) || 0;

    if (!periodeAwal || !periodeAkhir) {
        $("#jml_bulan").val("");
        $("#i_total").val("");
        $("#cou").text("");
        return;
    }

    let [tahunAwal, bulanAwal] = periodeAwal.split("-").map(Number);
    let [tahunAkhir, bulanAkhir] = periodeAkhir.split("-").map(Number);

    let jumlahBulan = (tahunAkhir - tahunAwal) * 12 + (bulanAkhir - bulanAwal) + 1;

    if (jumlahBulan <= 0) {
        $("#jml_bulan").val("");
        $("#i_total").val("");
        $("#cou").text("");
        return;
    }

    $("#jml_bulan").val(jumlahBulan);
    $("#i_total").val(jumlahBulan * nominal);
    $("#cou").text(jumlahBulan + "bln");
}
