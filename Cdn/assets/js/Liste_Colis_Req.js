$(document).ready(function () {
    // 1. Initialiser Select2 (Normal)
    $(".select2-basic").select2({
        allowClear: true,
        width: "100%",
        matcher: window.valimexCityOption,
    });
    $('#f_zone').on('change', function () {
        const city = document.getElementById('f_ville');
        if (city) {
            window.valimexFilterCities(city, this);
            $(city).trigger('change.select2');
        }
    });

    // 2. Initialiser Select2 AJAX pour CLIENTS
    $("#f_client").select2({
        allowClear: true,
        width: "100%",
        minimumInputLength: 2,
        language: {
            inputTooShort: function () {
                return "Tapez au moins 2 caractères...";
            },
            searching: function () {
                return "Recherche en cours...";
            },
            noResults: function () {
                return "Aucun client trouvé";
            },
        },
        ajax: {
            url: "operations/Get/search_vendeurs.php",
            dataType: "json",
            delay: 300,
            data: function (params) {
                return { q: params.term };
            },
            processResults: function (data) {
                return { results: data };
            },
        },
    });

    // 3. Initialiser Select2 AJAX pour LIVREURS
    $("#f_livreur").select2({
        allowClear: true,
        width: "100%",
        minimumInputLength: 2,
        language: {
            inputTooShort: function () {
                return "Tapez au moins 2 caractères...";
            },
        },
        ajax: {
            url: "operations/Get/search_livreurs.php",
            dataType: "json",
            delay: 300,
            data: function (params) {
                return { q: params.term };
            },
            processResults: function (data) {
                return {
                    results: [
                        {
                            id: "Entrepôt",
                            text: "Entrepôt",
                        },
                        ...data,
                    ],
                };
            },
        },
    });

    $('.admin-filter-fields select.select2-hidden-accessible').each(function () {
        const label = document.querySelector('label[for="' + this.id + '"]');
        const selection = $(this).next('.select2').find('.select2-selection')[0];
        if (!label || !selection) return;
        label.id = this.id + '-label';
        const currentLabel = selection.getAttribute('aria-labelledby');
        selection.setAttribute('aria-labelledby', [label.id, currentLabel].filter(Boolean).join(' '));
    });

    // 4. Initialiser Flatpickr Range
    const filterDatePicker = flatpickr("#f_date_range", {
        mode: "range",
        dateFormat: "Y-m-d",
        altInput: true,
        altFormat: "d/m/Y",
        allowInput: true,
        onReady: function (_, __, picker) {
            if (!picker.altInput) return;
            picker.altInput.id = 'f_date_period';
            document.querySelector('label[for="f_date_range"]').htmlFor = picker.altInput.id;
        },
    });

    // 5. Initialiser DataTables Server-Side
    var dt_ajax_table = $("#ListArticles");
    var dt_ajax;

    if (dt_ajax_table.length) {
        // HNA LMOCHKIL LKBIR : Ila kant table deja m3moula, NHEDDO w N3AWDO
        if ($.fn.DataTable.isDataTable("#ListArticles")) {
            $("#ListArticles").DataTable().clear().destroy();
            $("#ListArticles tbody").empty(); // N7iyed l'9dima
        }

        dt_ajax = dt_ajax_table.DataTable({
            processing: true,
            serverSide: true,
            dom: "<'admin-parcel-table-toolbar'lf><'admin-parcel-table-scroll't>r<'admin-parcel-table-footer'ip>",
            ajax: {
                url: "operations/Get/fetch_colis.php",
                type: "POST",
                cache: false, // ← HADI DARORIYA f mobile bach mayb9ach ykhedem b cache
                data: function (d) {
                    d.f_client_id = $("#f_client").val() || "";
                    d.f_livreur_id = $("#f_livreur").val() || "";
                    d.f_zone_id = $("#f_zone").val() || "";
                    d.f_ville = $("#f_ville").val() || "";
                    d.f_hub_id = $("#f_hub").val() || "";
                    d.f_etat = $("#f_etat").val() || "";
                    d.f_statut = $("#f_statut").val() || "";
                    d.f_nature = $("#f_nature").val() || "";
                    d.f_rec_statut = $("#f_rec_statut").val() || "";
                    d.f_rec_type = $("#f_rec_type").val() || "";
                    d.f_date_type =
                        $("#f_date_type").val() || "last_operation_date";
                    d.f_date_range = $("#f_date_range").val() || "";
                },
                error: function (xhr, error, thrown) {
                    console.error("DataTables AJAX Error:", error, thrown);
                    console.log("Response:", xhr.responseText);
                },
            },
            columns: [
                { data: "produit" },
                { data: "livreur" },
                { data: "code" },
                { data: "ville" },
                { data: "quartier" },
                { data: "statut" },
                { data: "destinataire" },
                { data: "note" },
                { data: "date" },
                { data: "action", orderable: false, searchable: false },
            ],
            order: [[8, "desc"]],
            language: {
                processing: `
                    <div class="admin-parcel-loader">
                        <span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
                        Chargement des colis…
                    </div>
                `,
                emptyTable: "Aucun colis disponible",
                zeroRecords: "Aucun colis ne correspond à votre recherche",
                lengthMenu: "Afficher _MENU_ colis",
                search: "Rechercher :",
                info: "Colis _START_ à _END_ sur _TOTAL_",
                infoEmpty: "Aucun colis à afficher",
                infoFiltered: "(sur _MAX_ au total)",
                paginate: {
                    next: '<i class="ti ti-chevron-right" aria-hidden="true"></i><span class="visually-hidden">Suivant</span>',
                    previous: '<i class="ti ti-chevron-left" aria-hidden="true"></i><span class="visually-hidden">Précédent</span>',
                },
            },
        });
        dt_ajax_table.parent('.admin-parcel-table-scroll').attr({
            tabindex: 0,
            role: 'region',
            'aria-label': 'Tableau des colis',
        });
    }

    // 6. Action: Appliquer les filtres
    $("#btnAppliquerFiltres").on("click", function () {
        if (dt_ajax) dt_ajax.ajax.reload();
    });

    // 7. Action: Réinitialiser
    $("#btnResetFiltres").on("click", function () {
        $(".select2-basic").val(null).trigger("change");
        $("#f_client").empty().trigger("change");
        $("#f_livreur").empty().trigger("change");
        $("#f_rec_type").val("");
        $("#f_date_type").val("last_operation_date");
        filterDatePicker.clear();
        if (dt_ajax) dt_ajax.ajax.reload();
    });
});
