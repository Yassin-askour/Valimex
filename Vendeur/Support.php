<?php
require "Config/config.php";
require 'operations/verify.php';

// Sécurisation : Utilisation stricte de PDO avec FETCH_ASSOC
$sql = "SELECT id, sujet, statut, categorie FROM tickets WHERE vendeur_id = :vendeur_id ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->bindParam(':vendeur_id', $user_id, PDO::PARAM_INT);
$stmt->execute();
$tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="fr" class="valimex-seller light-style layout-compact layout-menu-fixed" dir="ltr" data-theme="theme-semi-dark" data-assets-path="<?= Cdn_URL_ ?>assets/" data-template="vertical-menu-template-starter" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    
    <!-- CSS -->
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/fontawesome.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/fonts/tabler-icons.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/core.css" class="template-customizer-core-css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/css/rtl/theme-default.css" class="template-customizer-theme-css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/demo.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/css/Support.css" />
    
    <!-- Vendors CSS -->
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    <link rel="stylesheet" href="<?= Cdn_URL_ ?>assets/vendor/libs/sweetalert2/sweetalert2.css" />
    
    <!-- Custom CSS pour l'image dans le chat -->
    <style>
        .chat-image-preview {
            max-width: 200px;
            max-height: 200px;
            border-radius: 8px;
            cursor: pointer;
            object-fit: cover;
            border: 2px solid transparent;
            transition: 0.3s;
        }
        .chat-image-preview:hover {
            opacity: 0.8;
            border-color: #fff;
        }
        /* Style du bouton retour pour version mobile du chat */
        .back-to-list { display: none; margin-right: 10px; cursor: pointer;}
        @media (max-width: 768px) {
            .back-to-list { display: inline-block; }
            .tickets-sidebar.hidden { display: none; }
            .tickets-main.active { display: flex; width: 100%; }
        }
    </style>

    <!-- Helpers -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/helpers.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/template-customizer.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/config.js"></script>
    <?php require __DIR__ . '/includes/Workspace_Head.php'; ?>
</head>

<body>
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            <?php include 'includes/Menu.php'; ?>
            <div class="layout-page">
                <?php include 'includes/Navbar.php'; ?>
                <div class="content-wrapper">
                    <div class="flex-grow-1 container-p-y container-fluid">

                        <!-- Tickets Section -->
                        <div class="tickets-container">
                            <!-- Sidebar -->
                            <div class="tickets-sidebar" id="ticketsSidebar">
                                <select id="filterStatut" class="form-select mb-2">
                                    <option value="">Statut (TOUT)</option>
                                    <option value="Ouvert">Ouvert</option>
                                    <option value="En attente">En attente</option>
                                    <option value="Fermé">Fermé</option>
                                </select>
                                <input type="text" id="searchInput" class="form-control mb-3" placeholder="Rechercher un ticket..." />
                                
                                <ul id="ticketsList" class="list-group">
                                    <?php if (count($tickets) > 0): ?>
                                        <?php foreach ($tickets as $ticket): ?>
                                            <li class="list-group-item cursor-pointer" data-statut="<?= htmlspecialchars($ticket['statut']); ?>" data-id="<?= htmlspecialchars($ticket['id']); ?>">
                                                <button type="button" class="seller-ticket-link">
                                                    <small><?= htmlspecialchars($ticket['categorie']); ?> - <strong><?= htmlspecialchars($ticket['statut']); ?></strong></small>
                                                    <span class="seller-ticket-subject"><?= htmlspecialchars($ticket['sujet']); ?></span>
                                                    <?php if (!empty($sellerUnread[$ticket['id']])): ?>
                                                        <span class="badge bg-label-primary ms-1"><?= (int) $sellerUnread[$ticket['id']] ?> non lu(s)</span>
                                                    <?php endif; ?>
                                                </button>
                                            </li>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <li class="seller-ticket-empty text-center p-3 text-muted">
                                            Aucun ticket pour le moment.
                                        </li>
                                    <?php endif; ?>
                                </ul>
                            </div>

                            <!-- Main Chat -->
                            <div class="tickets-main d-flex flex-column align-items-center justify-content-center" id="ticketChat">
                                <button type="button" class="new-ticket-btn" data-bs-toggle="modal" data-bs-target="#Nouveau_Ticket" aria-label="Créer un ticket">
                                    <i class="ti ti-plus ti-xl" aria-hidden="true"></i>
                                </button>
                                <span class="mt-2 text-muted">Sélectionnez ou créez un ticket</span>
                            </div>
                        </div>

                        <!-- Modal : Créer un ticket -->
                        <div class="modal fade" id="Nouveau_Ticket" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-scrollable modal-lg" role="document">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Créer un Nouveau Ticket</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body">
                                        <form action="operations/Add/CreerTicket.php" method="POST" class="row g-3">
                                            <input type="hidden" name="colis_id" value="<?= isset($_GET['colis_id']) ? htmlspecialchars($_GET['colis_id']) : '' ?>">
                                            <div class="col-md-12">
                                                <label class="form-label" for="Categorie">Catégorie <span class="text-danger">*</span></label>
                                                <select class="form-select" id="Categorie" name="Categorie" required>
                                                    <option value="" disabled selected hidden>-- Sélectionnez une catégorie --</option>
                                                    <option value="Colis">Colis</option>
                                                    <option value="Stock">Stock</option>
                                                    <option value="Ramassage">Ramassage</option>
                                                    <option value="Facture">Facture</option>
                                                    <option value="Retour">Retour</option>
                                                    <option value="Autres">Autres</option>
                                                </select>
                                            </div>
                                            <div class="col-md-12">
                                                <label class="form-label" for="Sujet">Sujet <span class="text-danger">*</span></label>
                                                <input type="text" name="Sujet" class="form-control" placeholder="Ex: Problème de paiement..." id="Sujet" required />
                                            </div>
                                            <div class="col-md-12">
                                                <label class="form-label" for="Contenu">Détails <span class="text-danger">*</span></label>
                                                <textarea name="Contenu" class="form-control" rows="4" id="Contenu" placeholder="Expliquez votre problème en détail..." required></textarea>
                                            </div>
                                            <div class="col-md-12 text-end mt-4">
                                                <button type="button" class="btn btn-label-secondary me-2" data-bs-dismiss="modal">Annuler</button>
                                                <button type="submit" class="btn btn-primary">Soumettre le ticket</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Modal pour afficher l'image en grand (Lightbox) -->
                        <div class="modal fade" id="imagePreviewModal" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered modal-lg">
                                <div class="modal-content bg-transparent border-0 shadow-none">
                                    <div class="modal-body text-center position-relative">
                                        <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-2" data-bs-dismiss="modal" aria-label="Close" style="z-index: 10;"></button>
                                        <img id="previewImageSrc" src="" alt="Aperçu" class="img-fluid rounded shadow-lg" style="max-height: 85vh;">
                                        <div class="mt-3">
                                            <a id="downloadImageBtn" href="" download class="btn btn-primary"><i class="ti ti-download me-2"></i>Télécharger</a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                    <?php include 'includes/Footer.php'; ?>
                    <div class="content-backdrop fade"></div>
                </div>
            </div>
        </div>
        <div class="layout-overlay layout-menu-toggle"></div>
    </div>

    <!-- Core JS -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/jquery/jquery.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/popper/popper.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/bootstrap.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/node-waves/node-waves.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/vendor/js/menu.js"></script>
    
    <!-- Vendors JS -->
    <script src="<?= Cdn_URL_ ?>assets/vendor/libs/sweetalert2/sweetalert2.js"></script>
    <script src="<?= Cdn_URL_ ?>assets/js/main.js"></script>

    <!-- Support Tickets Logic -->
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const searchInput = document.getElementById("searchInput");
            const filterStatut = document.getElementById("filterStatut");
            const ticketsList = document.getElementById("ticketsList");
            const items = ticketsList.getElementsByTagName("li");
            const ticketChat = document.getElementById("ticketChat");

            // Filtrage des tickets
            function filterTickets() {
                const searchText = searchInput.value.toLowerCase();
                const statutValue = filterStatut.value;

                for (let i = 0; i < items.length; i++) {
                    const text = items[i].textContent.toLowerCase();
                    const statut = items[i].getAttribute("data-statut");

                    if ((text.includes(searchText)) && (statutValue === "" || statut === statutValue)) {
                        items[i].style.display = "";
                    } else {
                        items[i].style.display = "none";
                    }
                }
            }

            if(searchInput) searchInput.addEventListener("keyup", filterTickets);
            if(filterStatut) filterStatut.addEventListener("change", filterTickets);

            // Fonction pour ouvrir la Lightbox de l'image
            window.openImagePreview = function(url) {
                const modal = new bootstrap.Modal(document.getElementById('imagePreviewModal'));
                document.getElementById('previewImageSrc').src = url;
                document.getElementById('downloadImageBtn').href = url;
                modal.show();
            };

            const attachmentUrl = value => {
                if (!value) return null;
                const url = new URL(value, document.baseURI);
                const privateAttachment = <?= json_encode(valimexSellerPrivateDocPrefix('reclamations'), JSON_HEX_TAG | JSON_HEX_AMP) ?>;
                const filename = /^ticket_[0-9]+_[a-f0-9]+\.[a-z0-9]+$/i;
                const delegatedAttachment = url.href.startsWith(privateAttachment) && filename.test(url.href.slice(privateAttachment.length));
                return url.origin === location.origin && (delegatedAttachment || /^\/Cdn\/doc\/reclamations\/ticket_[0-9]+_[a-f0-9]+\.[a-z0-9]+$/i.test(url.pathname))
                    ? url.href : null;
            };
            const escapeText = value => {
                const span = document.createElement('span');
                span.textContent = String(value ?? '');
                return span.innerHTML;
            };
            const safeAvatar = value => {
                const url = new URL(value || '/Cdn/doc/avatars/default_avatar.png', document.baseURI);
                const image = document.createElement('img');
                image.src = url.origin === location.origin && /^\/Cdn\/doc\/avatars\/[^/]+$/i.test(url.pathname)
                    ? url.href : '/Cdn/doc/avatars/default_avatar.png';
                image.className = 'avatar';
                image.alt = '';
                return image.outerHTML;
            };
            const safeMessage = value => {
                const source = document.createElement('template');
                source.innerHTML = String(value ?? '');
                const result = document.createElement('div');
                for (const node of source.content.childNodes) {
                    if (node.nodeType === Node.TEXT_NODE) {
                        result.append(node.cloneNode());
                    } else if (node.tagName === 'BR') {
                        result.append(document.createElement('br'));
                    } else if (node.tagName === 'A' || node.tagName === 'IMG') {
                        const url = attachmentUrl(node.getAttribute(node.tagName === 'IMG' ? 'src' : 'href'));
                        if (!url) continue;
                        const action = document.createElement(node.tagName === 'IMG' ? 'button' : 'a');
                        if (node.tagName === 'IMG') {
                            action.type = 'button';
                            action.dataset.preview = url;
                            action.className = 'btn p-0';
                            const image = document.createElement('img');
                            image.src = url;
                            image.alt = node.getAttribute('alt') || 'Aperçu de la pièce jointe';
                            image.className = 'chat-image-preview';
                            action.append(image);
                        } else {
                            action.href = url;
                            action.target = '_blank';
                            action.rel = 'noopener';
                            action.textContent = node.textContent.trim() || 'Télécharger la pièce jointe';
                        }
                        result.append(action);
                    } else {
                        result.append(document.createTextNode(node.textContent || ''));
                    }
                }
                return result.innerHTML;
            };
            ticketChat.addEventListener('click', event => {
                const action = event.target.closest('[data-preview]');
                if (action) window.openImagePreview(action.dataset.preview);
            });

            // Chargement du Chat
            ticketsList.querySelectorAll("li[data-id]").forEach(item => {
                item.addEventListener("click", () => {
                    const id = item.getAttribute("data-id");
                    const sujet = item.querySelector(".seller-ticket-subject").textContent;
                    
                    // Style de sélection
                    ticketsList.querySelectorAll("li").forEach(el => el.classList.remove('active', 'bg-primary', 'text-white'));
                    item.classList.add('active', 'bg-primary', 'text-white');

                    fetch('operations/Get/GetMessages.php', {
                        method: 'POST',
                        body: new URLSearchParams({ ticket_id: id }),
                    })
                        .then(res => res.json())
                        .then(data => {
                            let html = `
                            <div class="chat-header border-bottom w-100 p-3 bg-white d-flex align-items-center">
                                <strong></strong>
                            </div>
                            <div class="chat-box"><div class="chat-messages" id="chatMessagesBox">`;

                            data.forEach(m => {
                                const senderClass = m.sender_type === 'support' ? 'support' : 'vendeur';
                                const seenHtml = (m.seen && senderClass === 'vendeur') ?
                                    `<span class="statu-position">${escapeText(m.created_at)} | <small class="seen-status text-primary">✔✔</small></span>` :
                                    (senderClass === 'vendeur' ? `<span class="statu-position">${escapeText(m.created_at)} | <small class="none-seen-status">✔</small></span>` : '');

                                html += `
                                    <div class="message ${senderClass}">
                                        ${senderClass === "support" ? safeAvatar(m.avatar) : ""}
                                        <div class="bubble">
                                            ${Number(m.admin_sent) === 1 ? '<small class="d-block text-muted">Par l’administration</small>' : ''}
                                            ${safeMessage(m.contenu)}
                                            ${seenHtml}
                                        </div>
                                        ${senderClass === "vendeur" ? safeAvatar(m.avatar) : ""}
                                    </div>
                                `;
                            });

                            html += `</div>
                            <div class="chat-input p-3 border-top bg-white d-flex gap-2 w-100">
                                <button class="btn btn-label-secondary Envoyer-file px-3" title="Joindre un fichier"><i class="ti ti-paperclip"></i></button>
                                <input type="text" class="form-control Text-Message" placeholder="Écrire un message…" aria-label="Message au support" />
                                <button type="button" class="btn btn-primary Envoyer-Message px-4" aria-label="Envoyer le message"><i class="ti ti-send"></i></button>
                            </div>
                            </div>`;

                            ticketChat.innerHTML = html;
                            ticketChat.querySelector(".chat-header strong").textContent = sujet;

                            const chatMessagesBox = document.getElementById("chatMessagesBox");
                            const sendBtn = ticketChat.querySelector(".Envoyer-Message");
                            const inputField = ticketChat.querySelector(".Text-Message");
                            const attachBtn = ticketChat.querySelector(".Envoyer-file");
                            
                            chatMessagesBox.scrollTop = chatMessagesBox.scrollHeight;

                            // ---------------- Upload de Fichier ----------------
                            const fileInput = document.createElement("input");
                            fileInput.type = "file";
                            fileInput.style.display = "none";
                            fileInput.accept = ".jpg,.jpeg,.png,.pdf,.xls,.xlsx,.csv"; 
                            document.body.appendChild(fileInput);

                            attachBtn.addEventListener("click", () => fileInput.click());

                            fileInput.addEventListener("change", () => {
                                const file = fileInput.files[0];
                                if (!file) return;

                                const formData = new FormData();
                                formData.append("ticket_id", id);
                                formData.append("file", file);

                                attachBtn.innerHTML = `<span class="spinner-border spinner-border-sm" role="status"></span>`;
                                attachBtn.disabled = true;

                                fetch("operations/Add/AddMessageFile.php", {
                                    method: "POST",
                                    body: formData
                                })
                                .then(res => res.json())
                                .then(data => {
                                    if (data.success) {
                                        const msgHtml = `
                                            <div class="message vendeur">
                                                <div class="bubble">
                                                    ${safeMessage(data.contenu_html)}
                                                    <span class="statu-position">${escapeText(data.created_at)} | <small class="none-seen-status">✔</small></span>
                                                </div>
                                                ${safeAvatar(data.avatar)}
                                            </div>
                                        `;
                                        chatMessagesBox.innerHTML += msgHtml;
                                        chatMessagesBox.scrollTop = chatMessagesBox.scrollHeight;
                                    } else {
                                        Swal.fire('Erreur', data.message || 'Erreur lors du téléchargement.', 'error');
                                    }
                                })
                                .catch(() => Swal.fire('Erreur', 'Erreur réseau.', 'error'))
                                .finally(() => {
                                    attachBtn.innerHTML = `<i class="ti ti-paperclip"></i>`;
                                    attachBtn.disabled = false;
                                    fileInput.value = "";
                                });
                            });

                            // ---------------- Envoi de Message Texte ----------------
                            function sendMessage() {
                                const messageText = inputField.value.trim();
                                if (!messageText) return;
                                
                                sendBtn.disabled = true;

                                fetch("operations/Add/AddMessage.php", {
                                    method: "POST",
                                    headers: { "Content-Type": "application/x-www-form-urlencoded" },
                                    body: `ticket_id=${id}&contenu=${encodeURIComponent(messageText)}`
                                })
                                .then(res => res.json())
                                .then(data => {
                                    if (data.success) {
                                        // Remplacer les retours à la ligne pour l'affichage en direct
                                        const formattedText = escapeText(messageText).replace(/\n/g, "<br>");
                                        const msgHtml = `
                                            <div class="message vendeur">
                                                <div class="bubble">
                                                    ${formattedText}
                                                    <span class="statu-position">${data.created_at} | <small class="none-seen-status">✔</small></span>
                                                </div>
                                                <img src="${data.avatar}" class="avatar">
                                            </div>
                                        `;
                                        chatMessagesBox.innerHTML += msgHtml;
                                        inputField.value = "";
                                        chatMessagesBox.scrollTop = chatMessagesBox.scrollHeight;
                                    } else {
                                        Swal.fire('Erreur', "Le message n'a pas pu être envoyé.", 'error');
                                    }
                                })
                                .finally(() => {
                                    sendBtn.disabled = false;
                                    inputField.focus();
                                });
                            }

                            sendBtn.addEventListener("click", sendMessage);

                            inputField.addEventListener("keypress", function (e) {
                                if (e.key === 'Enter' && !e.shiftKey) { // Permet de sauter une ligne avec Shift+Enter
                                    e.preventDefault();
                                    sendMessage();
                                }
                            });
                        });
                });
            });
        });
    </script>
</body>
</html>
