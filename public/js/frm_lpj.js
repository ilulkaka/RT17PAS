$(document).ready(function () {
    $("#btn_list_lpj").on("click", function () {
        window.location.href = APP_URL + "/keuangan/rpt/list_lpj";
    });

    $("#frm_felk").on("submit", function (e) {
        e.preventDefault();
        var datas = $(this).serialize();
        $("#btn_submit").prop("disabled", true).text("Processing...");
        $.ajax({
            type: "POST",
            url: APP_BACKEND + "keuangan/ins_lpj",
            beforeSend: function (xhr) {
                xhr.setRequestHeader("Authorization", "Bearer " + key);
            },
            data: datas,
        })
            .done(function (resp) {
                if (resp.success) {
                    fireAlert("success", resp.message);
                    $("#frm_felk")[0].reset();
                } else {
                    infoFireAlert("error", resp.message);
                }
            })
            .fail(function () {
                infoFireAlert("error", "Tidak dapat terhubung ke server!");
            })
            .always(function () {
                $("#btn_submit").prop("disabled", false).text("Save");
            });
    });
});
