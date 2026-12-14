window.addEventListener("load", function () {
    const openBtn = document.getElementById("openScannerBtn3");
    const modal = document.getElementById("scannerModal3");
    const readerId = "reader3";
    const stopBtn = document.getElementById("stopScannerBtn3");
    const resultInput = document.getElementById("RemoveColis");

    let html5QrCode = null;
    let isScanning = false;
    let lastScanTime = 0; // 🕒 نحتفظ بآخر وقت تسجل فيه scan

    openBtn.addEventListener("click", () => {
        modal.classList.add("open");
        if (!isScanning) {
            startScanner();
        }
    });

    stopBtn.addEventListener("click", () => {
        closeModalAndCleanup();
    });

    function startScanner() {
        html5QrCode = new Html5Qrcode(readerId);

        const config = {
            fps: 10,
            qrbox: { width: 280, height: 280 },
            formatsToSupport: [
                Html5QrcodeSupportedFormats.QR_CODE,
                Html5QrcodeSupportedFormats.CODE_128,
                Html5QrcodeSupportedFormats.CODE_39,
                Html5QrcodeSupportedFormats.EAN_13,
                Html5QrcodeSupportedFormats.EAN_8,
                Html5QrcodeSupportedFormats.UPC_A,
            ],
        };

        html5QrCode
            .start(
                { facingMode: "environment" },
                config,
                (decodedText) => {
                    const now = Date.now();
                    if (now - lastScanTime < 1000) return; // ⏱️ تأخير 1 ثانية بين كل scan
                    lastScanTime = now;

                    resultInput.value = decodedText;
                    resultInput.dispatchEvent(new Event("input"));
                    resultInput.dispatchEvent(new Event("change"));

                    // simulate Enter keypress
                    const keyPressEvent = new KeyboardEvent("keypress", {
                        key: "Enter",
                        code: "Enter",
                        keyCode: 13,
                        which: 13,
                        bubbles: true,
                    });
                    resultInput.dispatchEvent(keyPressEvent);
                },
                (error) => {
                    // تجاهل الأخطاء الصغيرة
                }
            )
            .then(() => {
                isScanning = true;
            })
            .catch((err) => {
                alert("Erreur d'accès à la caméra : " + err);
                closeModalAndCleanup();
            });
    }

    async function stopScanner() {
        if (html5QrCode && isScanning) {
            try {
                await html5QrCode.stop();
            } catch (err) {
                console.warn("Erreur arrêt scanner :", err);
            }
            try {
                html5QrCode.clear();
            } catch {}
            html5QrCode = null;
            isScanning = false;
        }
    }

    function closeModalAndCleanup() {
        stopScanner().finally(() => {
            modal.classList.remove("open");
        });
    }

    // fermer si كليت على الخلفية
    modal.addEventListener("click", (e) => {
        if (e.target === modal) {
            closeModalAndCleanup();
        }
    });
});
