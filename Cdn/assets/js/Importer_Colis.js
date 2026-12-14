const dropzone = document.getElementById("dropzoneTrigger");
const fileInput = document.getElementById("fileInput");
const form = document.getElementById("uploadForm");
const fileNameDisplay = document.getElementById("fileName");
const submitButton = document.getElementById("submitBtn");
const feedback = document.getElementById("seller-import-error");

function handleFile(file) {
    fileNameDisplay.textContent = file.name;
    dropzone.classList.add("uploaded");
    feedback.hidden = true;
    feedback.textContent = "";
}
dropzone.addEventListener("dragover", function (e) {
    e.preventDefault();
    dropzone.classList.add("dragover");
});
dropzone.addEventListener("dragleave", function (e) {
    e.preventDefault();
    dropzone.classList.remove("dragover");
});
dropzone.addEventListener("drop", function (e) {
    e.preventDefault();
    dropzone.classList.remove("dragover");
    if (e.dataTransfer.files.length > 0) {
        fileInput.files = e.dataTransfer.files;
        handleFile(e.dataTransfer.files[0]);
    }
});
dropzone.addEventListener("click", function () {
    fileInput.click();
});
fileInput.addEventListener("change", function () {
    if (fileInput.files.length > 0) {
        handleFile(fileInput.files[0]);
    }
});
submitButton.addEventListener("click", function () {
    if (fileInput.files.length === 0) {
        feedback.textContent = "Sélectionnez un fichier Excel ou CSV.";
        feedback.hidden = false;
        dropzone.focus();
        return;
    }
    submitButton.disabled = true;
    submitButton.textContent = "Importation…";
    form.setAttribute("aria-busy", "true");
    form.submit();
});
