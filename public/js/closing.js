var tbBeginning;
var currentSummary = null;

$(document).ready(function () {
    loadPreview();
    loadBeginningTable();

    $("#btn_preview").on("click", function () {
        loadPreview();
    });

    $("#closing_periode").on("change", function () {
        loadPreview();
    });

    $("#btn_reload_beginning").on("click", function () {
        if (tbBeginning) {
            tbBeginning.ajax.reload(null, false);
        }
    });

    $("#overwrite_beginning").on("change", function () {
        updateClosingButtonState();
    });

    $("#btn_proses_closing").on("click", function () {
        if (!currentSummary) return;

        const overwrite = $("#overwrite_beginning").is(":checked");
        const title = currentSummary.already_exists
            ? "Perbarui Beginning " + currentSummary.next_periode_label + "?"
            : "Closing Bulan " + currentSummary.periode_label + "?";

        const detailText =
            "Saldo akhir " +
            currentSummary.periode_label +
            " sebesar " +
            formatRupiah(currentSummary.saldo_akhir) +
            " akan " +
            (currentSummary.already_exists ? "memperbarui" : "disimpan sebagai") +
            " beginning periode " +
            currentSummary.next_periode_label +
            " (" +
            currentSummary.next_periode +
            ") di tb_beginning.";

        Swal.fire({
            title: title,
            text: detailText,
            type: currentSummary.already_exists ? "warning" : "question",
            showCancelButton: true,
            confirmButtonText: "Ya, Proses Closing!",
            cancelButtonText: "Batal",
            confirmButtonColor: "#0f766e",
        }).then((result) => {
            if (!result.value) return;

            $("#btn_proses_closing")
                .prop("disabled", true)
                .html('<i class="fas fa-spinner fa-spin mr-1"></i> Memproses...');

            $.ajax({
                url: APP_BACKEND + "keuangan/proses_closing",
                type: "POST",
                dataType: "json",
                data: {
                    periode: currentSummary.periode,
                    overwrite: overwrite ? 1 : 0,
                },
                beforeSend: function (xhr) {
                    xhr.setRequestHeader("Authorization", "Bearer " + key);
                },
            })
                .done(function (resp) {
                    if (resp.success) {
                        fireAlert("success", resp.message);
                        $("#overwrite_beginning").prop("checked", false);
                        loadPreview();
                        if (tbBeginning) {
                            tbBeginning.ajax.reload(null, false);
                        }
                    } else {
                        infoFireAlert("error", resp.message);
                    }
                })
                .fail(function (xhr) {
                    const msg =
                        xhr.responseJSON && xhr.responseJSON.message
                            ? xhr.responseJSON.message
                            : "Terjadi kesalahan saat proses closing.";
                    infoFireAlert("error", msg);
                })
                .always(function () {
                    $("#btn_proses_closing").html(
                        '<i class="fas fa-lock mr-1"></i> Proses Closing'
                    );
                    updateClosingButtonState();
                });
        });
    });
});

function loadPreview() {
    const periode = $("#closing_periode").val();
    if (!periode) return;

    currentSummary = null;
    $("#btn_proses_closing").prop("disabled", true);
    $("#btn_preview").prop("disabled", true);
    $("#closing_alert").addClass("d-none").empty();
    $("#overwrite_beginning").prop("checked", false);
    $("#wrap_overwrite").addClass("d-none");

    $.ajax({
        url: APP_BACKEND + "keuangan/preview_closing",
        type: "GET",
        dataType: "json",
        data: { periode: periode },
        beforeSend: function (xhr) {
            xhr.setRequestHeader("Authorization", "Bearer " + key);
        },
    })
        .done(function (resp) {
            if (!resp.success || !resp.data) {
                infoFireAlert("error", resp.message || "Gagal memuat ringkasan closing.");
                return;
            }

            const d = resp.data;
            currentSummary = d;

            $("#lbl_periode_awal").text(d.periode_label);
            $("#val_saldo_awal").text(formatRupiah(d.saldo_awal));
            $("#val_total_masuk").text(formatRupiah(d.total_masuk));
            $("#val_total_keluar").text(formatRupiah(d.total_keluar));
            $("#val_saldo_akhir").text(formatRupiah(d.saldo_akhir));
            $("#val_jml_transaksi").text(d.jumlah_transaksi);
            $("#lbl_next_periode").text(d.next_periode_label + " (" + d.next_periode + ")");
            $("#lbl_rentang_tgl").text(d.tgl_awal + " s/d " + d.tgl_akhir);

            if (d.has_beginning_awal) {
                $("#badge_beginning_awal").html(
                    '<span class="rt-badge rt-badge-success"><i class="fas fa-check"></i> Dari tb_beginning</span>'
                );
            } else {
                $("#badge_beginning_awal").html(
                    '<span class="rt-badge rt-badge-warning"><i class="fas fa-exclamation-triangle"></i> Belum ada (dianggap Rp 0)</span>'
                );
            }

            if (d.already_exists) {
                $("#wrap_overwrite").removeClass("d-none");
                $("#closing_alert")
                    .removeClass("d-none")
                    .html(
                        '<div class="alert alert-warning mb-0" style="border-radius:0.6rem;">' +
                            '<i class="fas fa-exclamation-triangle mr-2"></i>' +
                            "Beginning periode <strong>" +
                            d.next_periode_label +
                            " (" +
                            d.next_periode +
                            ")</strong> sudah ada di <code>tb_beginning</code> dengan nominal <strong>" +
                            formatRupiah(d.existing_nominal) +
                            "</strong>" +
                            (d.existing_input_by ? " (oleh " + d.existing_input_by + ")" : "") +
                            ". Centang opsi <strong>Timpa / perbarui</strong> di bawah jika ingin memperbarui." +
                            "</div>"
                    );
            }

            updateClosingButtonState();
        })
        .fail(function (xhr) {
            const msg =
                xhr.responseJSON && xhr.responseJSON.message
                    ? xhr.responseJSON.message
                    : "Gagal memuat ringkasan closing.";
            infoFireAlert("error", msg);
        })
        .always(function () {
            $("#btn_preview").prop("disabled", false);
        });
}

function updateClosingButtonState() {
    if (!currentSummary) {
        $("#btn_proses_closing").prop("disabled", true);
        return;
    }

    if (currentSummary.already_exists && !$("#overwrite_beginning").is(":checked")) {
        $("#btn_proses_closing").prop("disabled", true);
        return;
    }

    $("#btn_proses_closing").prop("disabled", false);
}

function loadBeginningTable() {
    tbBeginning = $("#tb_beginning").DataTable({
        processing: true,
        serverSide: true,
        searching: true,
        ordering: false,
        ajax: {
            url: APP_BACKEND + "keuangan/list_beginning",
            type: "GET",
            beforeSend: function (xhr) {
                xhr.setRequestHeader("Authorization", "Bearer " + key);
            },
        },
        columns: [
            {
                data: "seq",
                name: "seq",
                className: "text-center",
                render: function (data) {
                    return data !== null && data !== undefined ? data : "-";
                },
            },
            {
                data: "periode",
                name: "periode",
                render: function (data) {
                    return data
                        ? '<span class="rt-badge rt-badge-primary">' + data + "</span>"
                        : "-";
                },
            },
            {
                data: "nominal",
                name: "nominal",
                className: "text-right font-weight-bold",
                render: function (data) {
                    return formatRupiah(data);
                },
            },
            {
                data: "input_by",
                name: "input_by",
                render: function (data) {
                    return data || "-";
                },
            },
            {
                data: "updated_at",
                name: "updated_at",
                render: function (data) {
                    if (!data) return "-";
                    const dt = new Date(data);
                    if (isNaN(dt.getTime())) return data;
                    return dt.toLocaleString("id-ID");
                },
            },
        ],
    });
}

function formatRupiah(value) {
    const num = parseFloat(value);
    if (isNaN(num)) return "Rp 0";
    return (
        "Rp " +
        num.toLocaleString("id-ID", {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        })
    );
}
