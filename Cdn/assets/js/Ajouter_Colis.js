$(".selectpicker").selectpicker();
document.getElementById("Select_Ville").addEventListener("change", function () {
    const selectedOption = this.options[this.selectedIndex];

    if (!selectedOption.value) {
        document.getElementById("frais_livraison").textContent = "--";
        document.getElementById("frais_annulation").textContent = "--";
        document.getElementById("frais_refus").textContent = "--";
        document.getElementById("delai").textContent = "--";
        return;
    }

    const fraisLivraison = selectedOption.getAttribute("data-frais-livraison");
    const fraisAnnulation = selectedOption.getAttribute(
        "data-frais-annulation"
    );
    const fraisRefus = selectedOption.getAttribute("data-frais-refus");
    const delaiMin = selectedOption.getAttribute("data-delai-min");
    const delaiMax = selectedOption.getAttribute("data-delai-max");

    document.getElementById("frais_livraison").textContent =
        fraisLivraison + "DH";
    document.getElementById("frais_annulation").textContent =
        fraisAnnulation + "DH";
    document.getElementById("frais_refus").textContent = fraisRefus + "DH";
    document.getElementById("delai").textContent =
        delaiMin + "h - " + delaiMax + "h";
});

$(".bootstrap-maxlength-example").each(function () {
    $(this).maxlength({
        warningClass: "label label-success bg-success text-white",
        limitReachedClass: "label label-danger",
        separator: " out of ",
        preText: "You typed ",
        postText: " chars available.",
        validate: true,
        threshold: +this.getAttribute("maxlength"),
    });
});