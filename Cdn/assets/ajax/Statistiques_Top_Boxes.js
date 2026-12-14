function getLabelByDays(days) {
    switch (days) {
        case 7:
            return "7 derniers jours";
        case 15:
            return "15 derniers jours";
        case 30:
            return "30 derniers jours";
        case 180:
            return "6 derniers mois";
        case 365:
            return "12 derniers mois";
        default:
            return "Période Inconnue";
    }
}

// ✅ دالة عامة لتحديث أي صندوق (box) حسب الكلاسات والمعايير
function updateTotalColisBox({ days = 365, statu = null, selectors }) {
    let url = `operations/Get/Total_Colis.php?days=${days}`;
    if (statu) url += `&statu=${encodeURIComponent(statu)}`;

    fetch(url)
        .then((res) => res.json())
        .then((data) => {
            const total = data.total_colis || 0;
            const pourcent = data.percent || 0;
            const sign = data.sign || "";
            const label = getLabelByDays(days);

            document.querySelector(selectors.count).textContent = total;
            document.querySelector(
                selectors.pourcent
            ).textContent = `${sign}${pourcent}%`;
            document.querySelector(selectors.label).textContent = label;
        })
        .catch((err) => {
            document.querySelector(selectors.count).textContent = '—';
            document.querySelector(selectors.pourcent).textContent = '';
            document.querySelector(selectors.label).textContent = 'Données indisponibles';
            console.error(`Erreur chargement ${statu || "colis"}:`, err);
        });
}

// ✅ دالة لإعداد الفلاتر الزمنية (تعمل مع أي صندوق حسب الكلاس المحدد)
function setupColisFilter(className, config) {
    document.querySelectorAll(`.${className}`).forEach((item) => {
        item.addEventListener("click", () => {
            const label = item.textContent.trim();
            let days = 7;
            if (label.includes("15")) days = 15;
            else if (label.includes("30")) days = 30;
            else if (label.includes("6")) days = 180;
            else if (label.includes("12")) days = 365;

            updateTotalColisBox({
                days: Number(item.dataset.sellerDays) || days,
                ...config,
            });
        });
    });
}

// ✅ التنفيذ عند تحميل الصفحة
document.addEventListener("DOMContentLoaded", () => {
    // Boxe 1: كل الكوليات
    updateTotalColisBox({
        selectors: {
            count: ".total-colis-count",
            pourcent: ".total-colis-pourcent",
            label: ".total-colis-label",
        },
    });
    setupColisFilter("Dernieres_Mises_Jour_B1", {
        selectors: {
            count: ".total-colis-count",
            pourcent: ".total-colis-pourcent",
            label: ".total-colis-label",
        },
    });

    // Boxe 2: الكوليات المسلمة فقط
    updateTotalColisBox({
        statu: "livré",
        selectors: {
            count: ".total-livre-count",
            pourcent: ".total-livre-pourcent",
            label: ".total-livre-label",
        },
    });
    setupColisFilter("Dernieres_Mises_Jour_B2", {
        statu: "livré",
        selectors: {
            count: ".total-livre-count",
            pourcent: ".total-livre-pourcent",
            label: ".total-livre-label",
        },
    });
    // Boxe 3: الكوليات الملغاة فقط
    updateTotalColisBox({
        statu: "Annulé",
        selectors: {
            count: ".total-annule-count",
            pourcent: ".total-annule-pourcent",
            label: ".total-annule-label",
        },
    });
    setupColisFilter("Dernieres_Mises_Jour_B3", {
        statu: "Annulé",
        selectors: {
            count: ".total-annule-count",
            pourcent: ".total-annule-pourcent",
            label: ".total-annule-label",
        },
    });
});
