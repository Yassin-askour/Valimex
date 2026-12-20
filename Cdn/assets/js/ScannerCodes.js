
// ============ GLOBAL ============
let dataTableInstance = null;
let html5QrCode = null;
let isScanning = false;

$(document).ready(function() {
    // --- DataTable (rendu global pour le scanner) ---
    var dt_ajax_table = $("#ListArticles");
    if (dt_ajax_table.length) {
        dataTableInstance = dt_ajax_table.DataTable({
            order: [[7, "desc"]],
            responsive: dt_ajax_table[0].dataset.scannerLayout !== "cards",
            pageLength: 25,
            language: {
                processing: `
                    <div class="vl-loader-wrapper">
                        <div class="vl-spinner-ring"></div>
                        <div class="vl-spinner-text">VL</div>
                        <div class="vl-loader-text">Chargement...</div>
                    </div>
                `,
                paginate: {
                    next: '<i class="ti ti-chevron-right"></i>',
                    previous: '<i class="ti ti-chevron-left"></i>'
                },
                info: "Affichage _START_ à _END_ sur _TOTAL_",
                infoEmpty: "Aucun colis",
                lengthMenu: "Afficher _MENU_",
                search: "Rechercher:",
                zeroRecords: "Aucun résultat trouvé"
            },
        });
    }

    // --- Search Mobile ---
    $('#mobileSearch').on('input', function() {
        const term = $(this).val().toLowerCase();
        $('.colis-card').each(function() {
            const searchData = $(this).data('search');
            $(this).toggle(searchData.includes(term));
        });
    });
});

// ============ SCANNER LOGIC ============
const scannerModal = document.getElementById('scannerModal');
const openScannerBtn = document.getElementById('openScannerBtn');
const stopScannerBtn = document.getElementById('stopScannerBtn');
const successSound = document.getElementById('successSound');

// Ouvrir scanner
openScannerBtn.addEventListener('click', async () => {
    scannerModal.classList.add('open');
    await startScanner();
});

// Fermer scanner (bouton)
stopScannerBtn.addEventListener('click', () => {
    stopScanner();
    scannerModal.classList.remove('open');
});

// Fermer si clic sur backdrop
scannerModal.addEventListener('click', (e) => {
    if (e.target === scannerModal) {
        stopScanner();
        scannerModal.classList.remove('open');
    }
});

// Touche Echap pour fermer
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && scannerModal.classList.contains('open')) {
        stopScanner();
        scannerModal.classList.remove('open');
    }
});

async function startScanner() {
    if (isScanning) return;

    try {
        // Vider le conteneur avant (évite les doublons)
        document.getElementById('readerS').innerHTML = '';

        html5QrCode = new Html5Qrcode("readerS");

        await html5QrCode.start(
            { facingMode: "environment" },  // Caméra arrière
            {
                fps: 10,
                qrbox: { width: 250, height: 250 },
                aspectRatio: 1.0
            },
            onScanSuccess,
            onScanFailure
        );

        isScanning = true;
    } catch (err) {
        console.error("Erreur caméra:", err);
        alert("Impossible d'accéder à la caméra.\nVérifiez les permissions et utilisez HTTPS.");
        scannerModal.classList.remove('open');
    }
}

async function stopScanner() {
    if (html5QrCode && isScanning) {
        try {
            await html5QrCode.stop();
            await html5QrCode.clear();
        } catch (e) {
            console.error("Erreur arrêt:", e);
        }
        isScanning = false;
        html5QrCode = null;
    }
}

function onScanSuccess(decodedText, decodedResult) {
    // Son de succès
    if (successSound) {
        successSound.currentTime = 0;
        successSound.play().catch(e => console.log('Audio bloqué:', e));
    }

    const code = decodedText.trim();
    
    // Arrêter et fermer
    stopScanner();
    scannerModal.classList.remove('open');

    // Recherche selon device
    const useTableOnMobile = document.querySelector('#ListArticles[data-scanner-layout="cards"]');
    const isMobile = window.innerWidth <= 768 && !useTableOnMobile;

    if (isMobile) {
        // --- MOBILE : filtrer les cards ---
        $('#mobileSearch').val(code).trigger('input');
        
        setTimeout(() => {
            const visible = $('.colis-card:visible').first();
            if (visible.length) {
                visible[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
                visible.addClass('scan-highlight');
                setTimeout(() => visible.removeClass('scan-highlight'), 2000);
            } else {
                alert('❌ Colis non trouvé : ' + code);
            }
        }, 300);

    } else {
        // --- DESKTOP : DataTables search ---
        if (dataTableInstance) {
            dataTableInstance.search(code).draw();
            
            setTimeout(() => {
                const firstRow = $('#ListArticles tbody tr').first();
                // Vérifier si c'est pas le message "Aucun résultat"
                const hasResult = useTableOnMobile ? dataTableInstance.page.info().recordsDisplay > 0 : !firstRow.hasClass('dataTables_empty');
                if (firstRow.length && hasResult) {
                    firstRow[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
                    firstRow.addClass('table-active');
                    setTimeout(() => firstRow.removeClass('table-active'), 2000);
                } else {
                    alert('❌ Colis non trouvé : ' + code);
                }
            }, 300);
        }
    }
}

function onScanFailure(error) {
    // Ignorer les erreurs normales de scan
}
