// Espace étudiant HEMIP — comportements d'interface.
// Les données (profil, cours, emploi du temps) sont rendues par PHP ; ce script ne fait que
// filtrer l'affichage et gérer le menu mobile.
document.addEventListener("DOMContentLoaded", () => {
    const $ = (s, r = document) => r.querySelector(s);
    const $$ = (s, r = document) => [...r.querySelectorAll(s)];

    $(".menu-toggle")?.addEventListener("click", () => $(".sidebar")?.classList.toggle("open"));

    const recherche = $("#course-search");
    const filtre = $("#subject-filter");
    const cartes = $$("[data-cours]");
    const vide = $("#course-empty");
    if (cartes.length || vide) {
        const appliquer = () => {
            const q = (recherche?.value || "").trim().toLowerCase();
            const matiere = filtre?.value || "all";
            let visibles = 0;
            cartes.forEach((carte) => {
                const ok = carte.dataset.texte.includes(q) && (matiere === "all" || carte.dataset.matiere === matiere);
                carte.hidden = !ok;
                if (ok) visibles++;
            });
            if (vide) vide.hidden = visibles !== 0;
        };
        recherche?.addEventListener("input", appliquer);
        filtre?.addEventListener("change", appliquer);
    }
});
