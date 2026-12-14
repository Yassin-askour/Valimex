const classList = {
    "En Attente": "En-Attente",
    "En Attente Ramassage": "En-Attente-Ramassage",
    Brouillon: "Draft",
    "Boîte vocale": "Draft",
    Entrepote: "Entrepote",
    Injoiniable: "Injoiniable",
    "A Préparé": "A-Prepare",
    "Retour Entrepot": "Retour-Entrepot",
    "En Cours Livraison": "Chez-Livreur",
    "Traitement Suivi": "Chez-Livreur",
    Reporté: "Reporte",
    Refuse: "Refuse",
    "Demande Retour": "Demande-Retour",
    Retourné: "Retourne",
    "Pas De Répons 1": "Pas-De-Repons_1",
    "Pas De Répons 2": "Pas-De-Repons_2",
    Annulé: "Annule",
    Livré: "Livre",
    Ramassé: "Ramasse",
    "Ramassage En Cour": "Pas-De-Repons_1",
    "Ramassage Reporté": "Reporte",
    "Ramassage Annulé": "Annule",
    "Ramassage Encours": "Ramassage-Encours",
    success: "alert-success",
    warning: "alert-warning",
    error: "alert-danger",
    Relancer: "Ramassage-Encours",
    info: "alert-danger",
};

function loadHistorique(orderId) {
    const timelineContainer = document.querySelector("#editUser2 .timeline");

    // Afficher le loader (Spinner) hna hwa lowal bima jaw les données
    timelineContainer.innerHTML = `
        <li class="timeline-item border-transparent">
            <div class="timeline-event d-flex flex-column justify-content-center align-items-center" style="padding: 2rem 0;">
                <div class="spinner-border text-primary mb-2" role="status">
                    <span class="visually-hidden">Chargement...</span>
                </div>
                <p class="text-muted mb-0">Chargement en cours...</p>
            </div>
        </li>`;

    fetch("operations/Get/Historique.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded",
        },
        body: `id=${orderId}`,
    })
        .then((response) => response.json())
        .then((data) => {
            if (data.error) {
                timelineContainer.innerHTML = `
                <li class="timeline-item">
                    <div class="timeline-event">
                        <div class="timeline-header">
                            <h6 class="mb-0 text-danger">Error</h6>
                        </div>
                        <p>${data.error}</p>
                    </div>
                </li>`;
            } else if (data.length === 0) {
                timelineContainer.innerHTML = `
                <li class="timeline-item">
                    <div class="timeline-event">
                        <p>Aucun historique trouvé pour ce ramassage.</p>
                    </div>
                </li>`;
            } else {
                timelineContainer.innerHTML = data
                    .map((item, index) => {
                        const className = classList[item.statu] || "primary";
                        const isLastItem = index === data.length - 1;
                        const borderClass = isLastItem ? "border-none" : "border-primary";
                        return `
                    <li class="timeline-item timeline-item-transparent ${borderClass}">
                        <span class="timeline-point timeline-point-primary"></span>
                        <div class="timeline-event">
                            <div class="timeline-header">
                                <h6 class="mb-0">
                                    <span class="badge bg-label-${className}">${item.statu}</span>
                                    <small>Par </small><b>${item.action_par}</b> 
                                </h6>
                                <small class="text-muted"><i class="ti ti-alarm ti-md"></i> ${item.date_text}</small>
                            </div>
                            <p class="mt-3 mb-3">${item.commentaire}</p>
                            ${
                                item.fille
                                    ? `<div class="w-50">
                                    <a href="${item.fille}" target="_blank" onclick="event.stopPropagation();">
                                        <img class="d-block w-100" src="${item.fille}" alt="Attachment">
                                    </a>
                                </div>`
                                    : ""
                            }
                        </div>
                    </li>`;
                    })
                    .join("");
            }
        })
        .catch((err) => {
            console.error("Error fetching data:", err);
            document.querySelector("#editUser2 .timeline").innerHTML = `
            <li class="timeline-item">
                <div class="timeline-event">
                    <div class="timeline-header">
                        <h6 class="mb-0 text-danger">Error</h6>
                    </div>
                    <p>Échec du chargement des données. Veuillez réessayer plus tard.</p>
                </div>
            </li>`;
        });
}

// L'ajout dyal l'event listener hna
$(document).ready(function () {
    var dt_ajax_table = $("#Table");
    if (dt_ajax_table.length) {
        var dt_ajax = dt_ajax_table.dataTable({
            processing: true,
            order: [],
            dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6 d-flex justify-content-center justify-content-md-end mt-n6 mt-md-0"f>><"table-responsive"t><"row"<"col-sm-12 col-md-6"i><"col-sm-12 col-md-6"p>>',
            language: {
                paginate: {
                    next: '<i class="ti ti-chevron-right ti-sm"></i>',
                    previous: '<i class="ti ti-chevron-left ti-sm"></i>',
                },
            },
        });
    }

    // Declancher l'appel ajax mli twrek 3la bouton
    $(document).on("click", ".btn-historique", function () {
        let ramassageId = $(this).data("id");
        loadHistorique(ramassageId);
    });
});