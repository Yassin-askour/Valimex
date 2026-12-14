async function loadHistorique(orderId) {
    const timeline = document.querySelector("#editUser2 .timeline");
    if (!timeline) return;

    function element(tag, text, classes) {
        const node = document.createElement(tag);
        if (classes) node.className = classes;
        if (text) node.textContent = text;
        return node;
    }

    function notice(text) {
        const entry = element("li", "", "timeline-item");
        entry.append(element("p", text, "timeline-event"));
        timeline.replaceChildren(entry);
    }

    notice("Chargement…");
    try {
        const response = await fetch("operations/Get/Historique.php", {
            method: "POST",
            body: new URLSearchParams({id: orderId})
        });
        const events = await response.json();
        if (!Array.isArray(events) || !events.length) {
            notice(events.error || "Aucun historique disponible.");
            return;
        }

        timeline.replaceChildren(...events.map(item => {
            const entry = element("li", "", "timeline-item timeline-item-transparent");
            const body = element("div", "", "timeline-event");
            const badge = element("span", item.status_label || item.statu, "badge");
            if (item.status_code) badge.dataset.parcelStatus = item.status_code;
            if (item.status_style) badge.style.cssText = item.status_style;
            body.append(
                badge,
                element("small", item.date_text, "text-muted ms-2"),
                element("p", item.description, "mt-1 mb-0"),
                element("p", item.commentaire, "mb-0"),
                element("small", [item.action_par, item.location, item.receipt_ref, item.dispatch_ref, item.return_ref]
                    .filter(Boolean).join(" · "), "text-muted")
            );

            if (item.fille && typeof CDN_URL !== "undefined") {
                const file = item.fille.split(/[\\/]/).pop();
                const proof = element("a", "Voir la preuve", "d-block mt-1");
                proof.href = CDN_URL + "Storage/historique/" + encodeURIComponent(file);
                proof.target = "_blank";
                proof.rel = "noopener";
                body.append(proof);
            }

            entry.append(element("span", "", "timeline-point timeline-point-primary"), body);
            return entry;
        }));
    } catch {
        notice("Impossible de charger l’historique.");
    }
}

