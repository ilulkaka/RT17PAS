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
});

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
            url: APP_BACKEND + "guest/list_iuran_warga",
            type: "GET",
            beforeSend: function () {
                $("#btn_reload").attr("disabled", true);
            },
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
