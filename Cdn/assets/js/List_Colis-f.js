function Add_Comment() {
    $(".Ajouter_Commentaire").click(function () {
        let id = $(this).data("id");
        $("#Colis_reference").val(id);
    });
}

function Relancer_code() {
    $(".Relancer").on("click", function () {
        var colisId = $(this).data("id");
        $("#Colis_reference2").val(colisId);
    });
}
$(".selectpicker").selectpicker();
$("#Reporte_Date").datepicker({
    format: "dd/mm/yyyy",
});

function Statu_Retour(id, Statu) {
    let title = "";
    let message = "";
    let confirmText = "";

    if (Statu === "Demande Retour") {
        title = "Demander un retour";
        message = "Êtes-vous sûr de vouloir demander un retour pour ce colis ?";
        confirmText = "Oui, Demander";
    } else if (Statu === "Retourné") {
        title = "Confirmer le retour";
        message = "Êtes-vous sûr que ce colis est retourné ?";
        confirmText = "Oui, Retourné";
    } else {
        title = "Es-tu sûr?";
        message = "Êtes-vous Sûr de Vouloir effectuer cette action ?";
        confirmText = "Oui, continuer";
    }

    Swal.fire({
        title: title,
        html: message,
        icon: "question",
        showCancelButton: true,
        confirmButtonColor: "#3085d6",
        cancelButtonColor: "#d33",
        confirmButtonText: confirmText,
        customClass: {
            confirmButton: "btn btn-success me-1",
            cancelButton: "btn btn-label-secondary",
        },
        buttonsStyling: false,
    }).then(function (result) {
        if (result.isConfirmed) {
            fetch("operations/Modifier/Statu_Retour.php", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                },
                body: JSON.stringify({
                    id: id,
                    statu: Statu,
                }),
            })
                .then((response) => response.json())
                .then((data) => {
                    if (data.success) {
                        location.reload();
                    } else {
                        Swal.fire({
                            icon: "error",
                            title: "Erreur!",
                            text:
                                data.error ||
                                "Une erreur s'est produite. Veuillez réessayer.",
                            customClass: {
                                confirmButton: "btn btn-danger",
                            },
                        });
                    }
                })
                .catch((error) => {
                    Swal.fire({
                        icon: "error",
                        title: "Erreur!",
                        text: "Une erreur s'est produite. Veuillez réessayer.",
                        customClass: {
                            confirmButton: "btn btn-danger",
                        },
                    });
                    console.error("Error:", error);
                });
        }
    });
}
// ----------------------------------------------------------
function Coli_Enregistree(id) {
    Swal.fire({
        title: "Es-tu sûr?",
        text: "Êtes-vous sûr de vouloir changer le statut de ce colis à 'Enregistrée'?",
        icon: "question",
        showCancelButton: true,
        confirmButtonColor: "#3085d6",
        cancelButtonColor: "#d33",
        cancelButtonText: "Annuler",
        confirmButtonText: "Oui, je suis sûr",
        customClass: {
            confirmButton: "btn btn-label-success waves-effect me-1",
            cancelButton: "btn btn-label-secondary",
        },
        showClass: {
            popup: "animate__animated animate__bounceIn",
        },
        buttonsStyling: false,
    }).then((result) => {
        if (result.isConfirmed) {
            document.getElementById("Coli_id").value = id;
            document.getElementById("Coli_Enregistree").click();
        }
    });
}
