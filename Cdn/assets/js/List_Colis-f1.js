$(document).ready(function () {
    $("#Filter6").daterangepicker({
        autoUpdateInput: false,
        locale: {
            cancelLabel: "Clear",
            format: "MM/DD/YYYY",
        },
    });

    var table = $("#Table").DataTable({
        serverSide: true,
        ajax: {
            url: "operations/Get/Colis.php",
            type: "GET",
            data: function (d) {
                d.Filter2 = $("#Filter2").val();
                d.Filter3 = $("#Filter3").val();
                d.Filter4 = $("#Filter4").val();
                d.dateType = $("#Filter5").val();
                d.dateRange = $("#Filter6").val();
            },
        },
        dom: "Bfrtip",
        buttons: [],
        order: [],
        displayLength: 10,
        lengthMenu: [10, 25, 50, 75, 100, 500],
        language: {
            paginate: {
                next: '<i class="ti ti-chevron-right ti-sm"></i>',
                previous: '<i class="ti ti-chevron-left ti-sm"></i>',
            },
        },
        columns: [
            {
                data: null,
                orderable: false,
                className: "select-checkbox",
                render: function (data, type, row) {
                    return (
                        '<input type="checkbox" class="row-checkbox" value="' +
                        row[1] +
                        '">'
                    );
                },
            },
            {
                data: 0,
            }, // produit
            {
                data: 1,
            }, // Code
            {
                data: 2,
            }, //  Ville du client
            {
                data: 3,
            }, // statu
            {
                data: 4,
            }, // Etat
            {
                data: 5,
            }, // Nom du client
            {
                data: 6,
            }, // Téléphone du client
            {
                data: 7,
            }, // Note
            {
                data: 8,
            }, // Dernière action
            {
                data: 9,
            }, // Action
            {
                data: 10,
                visible: false,
            }, // hidden date column
            {
                data: 11,
                visible: false,
            }, // hidden date column
            {
                data: 12,
                visible: false,
            }, // hidden date column
        ],
    });
    $("#selectAll").on("click", function () {
        var isChecked = $(this).prop("checked");
        $(".row-checkbox").prop("checked", isChecked);
        toggleBulkActions();
    });
    $("#Table tbody").on("click", ".row-checkbox", function () {
        toggleBulkActions();
        $("#selectAll").prop(
            "checked",
            $(".row-checkbox:checked").length === $(".row-checkbox").length
        );
    });

    function toggleBulkActions() {
        if ($(".row-checkbox:checked").length > 0) {
            $(".bulk-actions").removeClass("d-none");
        } else {
            $(".bulk-actions").addClass("d-none");
        }
    }
    $(document).on("click", ".bulk-export", function (e) {
        e.preventDefault();
        var selectedIds = [];
        $(".row-checkbox:checked").each(function () {
            selectedIds.push($(this).val());
        });

        if (selectedIds.length > 0) {
            var exportType = $(this).data("type");
            var url = "";

            switch (exportType) {
                case "a4":
                    url = "../PDF/Etiquette_A4?id=" + selectedIds.join(",");
                    break;
                case "10cm":
                    url = "../PDF/Etiquette_10cm?id=" + selectedIds.join(",");
                    break;
                case "carre":
                    url = "../PDF/Etiquette_Carre?id=" + selectedIds.join(",");
                    break;
            }

            window.open(url, "_blank");
        }
    });
    $("#Table").on("draw.dt", function () {
        Add_Comment();
        Relancer_code();
    });

    // Regular column filters
    $("#Filter2, #Filter3, #Filter4").on("change", function () {
        table.ajax.reload();
    });

    // Date type filter change
    $("#Filter5").on("change", function () {
        // Clear the date range input when date type changes
        $("#Filter6").val("");
        table.ajax.reload();
    });

    // Date range apply handler
    $("#Filter6").on("apply.daterangepicker", function (ev, picker) {
        $(this).val(
            picker.startDate.format("MM/DD/YYYY") +
                " - " +
                picker.endDate.format("MM/DD/YYYY")
        );
        table.ajax.reload();
    });

    // Date range cancel handler
    $("#Filter6").on("cancel.daterangepicker", function (ev, picker) {
        $(this).val("");
        table.ajax.reload();
    });

    // Make sure date range picker shows when clicking the input
    $("#Filter6").on("click", function () {
        $(this).data("daterangepicker").show();
    });
});
