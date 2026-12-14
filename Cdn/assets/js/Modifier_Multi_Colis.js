function attachSwitchEvents() {
    document.querySelectorAll(".switch-input").forEach(function (checkbox) {
        checkbox.addEventListener("change", function () {
            let label = this.closest("label.switch");
            if (!label) return;
            let hiddenInput = label.querySelector('input[type="hidden"]');
            if (hiddenInput) {
                hiddenInput.value = this.checked ? "oui" : "no";
            }
        });
    });
}

function attachDeleteEvents() {
    const deleteButtons = document.querySelectorAll(".deleteRow");
    deleteButtons.forEach((btn) => {
        if (!btn.dataset.bound) {
            btn.addEventListener("click", function () {
                this.closest("tr").remove();
                updateRowNumbers();
                attachSwitchEvents();
                updateTotals();
            });
            btn.dataset.bound = "true";
        }
    });
}

attachDeleteEvents();
attachSwitchEvents();

document.getElementById("exportForm").addEventListener("submit", function (e) {
    e.preventDefault();
    var formData = new FormData(this);
    const clickedButton = e.submitter;
    formData.set("exportType", clickedButton.value);

    var xhr = new XMLHttpRequest();
    xhr.open("POST", this.action, true);

    if (clickedButton.value === "xls") {
        xhr.responseType = "blob";
    } else if (clickedButton.value === "xml") {
        xhr.responseType = "blob";
    } else if (clickedButton.value === "zip") {
        xhr.responseType = "blob";
    }

    xhr.onload = function () {
        if (xhr.status === 200) {
            if (
                clickedButton.value === "xls" ||
                clickedButton.value === "xml" ||
                clickedButton.value === "zip"
            ) {
                let filename = "data";
                const disposition = xhr.getResponseHeader(
                    "content-disposition"
                );
                if (disposition && disposition.indexOf("attachment") !== -1) {
                    const filenameRegex =
                        /filename[^;=\n]*=((['"]).*?\2|[^;\n]*)/;
                    const matches = filenameRegex.exec(disposition);
                    if (matches != null && matches[1]) {
                        filename = matches[1].replace(/['"]/g, "");
                    }
                }

                const blob = new Blob([xhr.response], {
                    type: xhr.getResponseHeader("content-type"),
                });
                const link = document.createElement("a");
                link.href = window.URL.createObjectURL(blob);
                link.download = filename;
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            } else {
                const response = JSON.parse(xhr.responseText);
                if (response.status === "success") {
                    const popup = document.getElementById("ValidMessage");
                    const texthtml =
                        document.querySelector(".ValidMessageText");
                    texthtml.innerHTML = response.message;
                    popup.style.transform = "translateX(20%)";
                    setTimeout(function () {
                        popup.style.transform = "translateX(150%)";
                    }, 3000);
                } else if (response.status === "error") {
                    const popup = document.getElementById("UnvalidMessage");
                    const texthtml = document.querySelector(
                        ".UnvalidMessageText"
                    );
                    texthtml.innerHTML = response.message;
                    popup.style.transform = "translateX(20%)";
                    setTimeout(function () {
                        popup.style.transform = "translateX(150%)";
                    }, 3000);
                } else if (response.status === "redirect") {
                    const popup = document.getElementById("ValidMessage");
                    const texthtml =
                        document.querySelector(".ValidMessageText");
                    texthtml.innerHTML = response.message;
                    popup.style.transform = "translateX(20%)";
                    setTimeout(function () {
                        popup.style.transform = "translateX(150%)";
                    }, 3000);
                    setTimeout(function () {
                        window.location.href = "List_Colis?statu=En%20Attente";
                    }, 2000);
                } else {
                    alert(response.message);
                }
            }
        } else {
            console.log("Request failed");
        }
    };
    xhr.onerror = function () {
        console.log("Request failed");
    };
    xhr.send(formData);
});

function validateSingleViFakeInput(input) {
    const typedValue = input.value.trim();
    const item = Villes.find(
        (el) => el.ville_name.toLowerCase() === typedValue.toLowerCase()
    );

    const td = input.closest("td");
    const row = td.closest("tr");

    if (!item && typedValue !== "") {
        td.style.backgroundColor = "#ffcccc";
        row.querySelector('[name="tarif[]"]').value = "";
        row.querySelector('[name="ville_name[]"]').value = "";
    } else if (item) {
        row.querySelector('[name="vi_fake[]"]').value = item.ville_name;
        row.querySelector('[name="tarif[]"]').value =
            item.frais_livraison + " Dh";
        row.querySelector('[name="ville_name[]"]').value = item.ville_name;
        td.style.backgroundColor = "";
        updateTotals();
    } else {
        td.style.backgroundColor = "";
    }
}

function validateAllViFakeFields() {
    document.querySelectorAll('[name="vi_fake[]"]').forEach((input) => {
        validateSingleViFakeInput(input);
    });
}

function activateLinkedTypeahead(inputElement, key) {
    $(inputElement)
        .typeahead(
            {
                highlight: true,
                minLength: 1,
            },
            {
                name: key,
                source: function (q, cb) {
                    const matches = [];
                    const substrRegex = new RegExp(q, "i");
                    Villes.forEach((item) => {
                        if (substrRegex.test(item.ville_name)) {
                            matches.push(item.ville_name);
                        }
                    });
                    cb(matches);
                },
            }
        )
        .bind("typeahead:select", function (ev, selected) {
            const item = Villes.find(
                (el) => el.ville_name.toLowerCase() === selected.toLowerCase()
            );
            if (item) {
                const row = inputElement.closest("tr");
                row.querySelector('[name="vi_fake[]"]').value = item.ville_name;
                row.querySelector('[name="tarif[]"]').value =
                    item.frais_livraison + " Dh";
                row.querySelector('[name="ville_name[]"]').value =
                    item.ville_name;
                updateTotals();
                validateSingleViFakeInput(this);
            }
        });

    inputElement.addEventListener("blur", function () {
        validateSingleViFakeInput(this);
    });
}

document.getElementById("addRow").addEventListener("click", () => {
    const rowHTML = `
                <tr>
                    <td class="d-none"><input type="text" name="Colis_Id[]" readonly hidden class="form-control" ></td>
                    <td class="d-none"><input type="text" name="ville_name[]" readonly hidden class="form-control" ></td>
                    <td><input type="text" name="OR[]" readonly class="form-control" ></td>
                    <td><input type="text" name="titre[]" class="form-control titre" placeholder="Titre du produit"></td>
                    <td><input type="text" name="qty[]" class="form-control" placeholder="0"></td>
                    <td><input type="text" name="prix[]" class="form-control prix" onchange="updateTotals()" placeholder="0 Dh"></td>
                    <td><input type="text" name="tarif[]" class="form-control tarif" placeholder="0 Dh" readonly></td>
                    <td><input type="text" name="destinataire[]" class="form-control" placeholder="Destinataire"></td>
                    <td><input type="text" name="phone[]" class="form-control"placeholder="06 06 06 06 06" autocomplete="off"></td>
                    <td><input type="text" name="vi_fake[]" class="form-control" onchange="updateTotals()" placeholder="Ville" autocomplete="off"></td>
                    <td><input type="text" name="quartier[]" class="form-control" placeholder="Quartier" autocomplete="off"></td>
                    <td><input type="text" name="Adresse[]" class="form-control" placeholder="Adresse" autocomplete="off"></td>
                    <td>
                        <label class="switch m-0" style="width: 40px;">
                            <input type="checkbox" class="switch-input" checked>
                            <input type="hidden" name="ouvrir[]" value="oui">
                            <span class="switch-toggle-slider">
                                <span class="switch-on">
                                    <i class="ti ti-check"></i>
                                </span>
                                <span class="switch-off">
                                    <i class="ti ti-x"></i>
                                </span>
                            </span>
                            <span class="switch-label"></span>
                        </label>
                    </td>
                    <td>
                        <label class="switch m-0" style="width: 40px;">
                            <input type="checkbox" class="switch-input">
                            <input type="hidden" name="Echange[]" value="no">
                            <span class="switch-toggle-slider">
                                <span class="switch-on">
                                    <i class="ti ti-check"></i>
                                </span>
                                <span class="switch-off">
                                    <i class="ti ti-x"></i>
                                </span>
                            </span>
                            <span class="switch-label"></span>
                        </label>
                    </td>
                    <td>
                        <label class="switch m-0" style="width: 40px;">
                            <input type="checkbox" class="switch-input">
                            <input type="hidden" name="Fragile[]" value="no">
                            <span class="switch-toggle-slider">
                                <span class="switch-on">
                                    <i class="ti ti-check"></i>
                                </span>
                                <span class="switch-off">
                                    <i class="ti ti-x"></i>
                                </span>
                            </span>
                            <span class="switch-label"></span>
                        </label>
                    </td>
                    <td>
                        <label class="switch m-0" style="width: 40px;">
                            <input type="checkbox" class="switch-input" checked>
                            <input type="hidden" name="essayage[]" value="oui">
                            <span class="switch-toggle-slider">
                                <span class="switch-on">
                                    <i class="ti ti-check"></i>
                                </span>
                                <span class="switch-off">
                                    <i class="ti ti-x"></i>
                                </span>
                            </span>
                            <span class="switch-label"></span>
                        </label>
                    </td>
                    <td><textarea name="Commentaire[]" id="Commentaire" placeholder="Commentaire"></textarea></td>
                    <td><button class="btn btn-label-danger deleteRow p-1"><i class="ti ti-x ti-xs"></i></button></td>
                </tr>
            `;

    const table = document.querySelector('[data-repeater-list="group-a"]');
    table.insertAdjacentHTML("beforeend", rowHTML);
    const newRow = table.lastElementChild;
    updateRowNumbers();
    attachSwitchEvents();
    newRow.querySelector(".deleteRow").addEventListener("click", function () {
        this.closest("tr").remove();
        updateRowNumbers();
        attachSwitchEvents();
        updateTotals();
    });

    activateLinkedTypeahead(
        newRow.querySelector('[name="vi_fake[]"]'),
        "ville_name"
    );
});
document
    .querySelectorAll('[name="vi_fake[]"]')
    .forEach((input) => activateLinkedTypeahead(input, "ville_name"));

function updateRowNumbers() {
    document
        .querySelectorAll('[data-repeater-list="group-a"] tr')
        .forEach((row, i) => {
            row.querySelector('[name="OR[]"]').value = i + 1;
        });
}

function updateTotals() {
    let total_produit = 0;
    let total_tarifs = 0;
    let Benefice_Net = 0;

    document
        .querySelectorAll('[data-repeater-list="group-a"] tr')
        .forEach((row) => {
            const prix = parseFloat(row.querySelector(".prix").value) || 0;
            const tarif = parseFloat(row.querySelector(".tarif").value) || 0;

            total_produit += prix;
            total_tarifs += tarif;
            Benefice_Net += tarif + prix;
        });

    document.getElementById("All_Prix").value = total_produit.toFixed(2);
    document.getElementById("Frais_Totaux").value = total_tarifs.toFixed(2);
    document.getElementById("Benefice_Net").value = Benefice_Net.toFixed(2);
}

// ---------------------------------------------------------------------------------------------------------------
$(document).ready(function () {
    updateRowNumbers();
    validateAllViFakeFields();
    $("#Selectionner_Entreprise").on("change", function () {
        let { if: IF, declaration_tva } = $(this)
            .find("option:selected")
            .data();
        $("#clientIF").val(IF);

        if (!declaration_tva) return;

        let currentMonth = new Date().getMonth() + 1,
            selectedIndex;

        if (declaration_tva === "mois") {
            $("#periodeSelect")
                .val("mois")
                .find(".Periode_Mois")
                .show()
                .end()
                .find(".Periode_Trimestre")
                .hide();
            selectedIndex = 4 + (currentMonth > 1 ? currentMonth - 1 : 12);
        } else {
            $("#periodeSelect")
                .val("trimestre")
                .find(".Periode_Trimestre")
                .show()
                .end()
                .find(".Periode_Mois")
                .hide();
            selectedIndex =
                currentMonth <= 3
                    ? 4
                    : currentMonth <= 6
                    ? 1
                    : currentMonth <= 9
                    ? 2
                    : 3;
        }

        document.querySelector("#periodeValues").selectedIndex = selectedIndex;
    });
});
