// Espace professeur HEMIP — comportements d'interface.
// Les données (classes, cours, ressources) sont rendues par PHP ; ce script ne fait
// que filtrer l'affichage et confirmer les actions sensibles. Le serveur revalide tout.
document.addEventListener("DOMContentLoaded", () => {
    const $ = (s, r = document) => r.querySelector(s);
    const $$ = (s, r = document) => [...r.querySelectorAll(s)];

    $(".menu-toggle")?.addEventListener("click", () => $(".sidebar")?.classList.toggle("open"));

    // Confirmation avant les actions destructrices (suppression de cours).
    $$("form[data-confirmer]").forEach((form) => {
        form.addEventListener("submit", (e) => {
            if (!window.confirm(form.dataset.confirmer)) e.preventDefault();
        });
    });

    // Recherche et filtre par classe dans la liste des cours publiés.
    const recherche = $("#course-search");
    const filtreClasse = $("#class-filter");
    const cartes = $$("[data-cours]");
    const vide = $("#course-empty");
    function filtrer() {
        const q = (recherche?.value || "").trim().toLowerCase();
        const classe = filtreClasse?.value || "all";
        let visibles = 0;
        cartes.forEach((carte) => {
            const ok = carte.dataset.texte.includes(q) && (classe === "all" || carte.dataset.classe === classe);
            carte.hidden = !ok;
            if (ok) visibles++;
        });
        if (vide) vide.hidden = visibles !== 0 || cartes.length === 0;
    }
    recherche?.addEventListener("input", filtrer);
    filtreClasse?.addEventListener("change", filtrer);

    // Formulaire de publication : cycle -> filière -> classe -> module.
    const cycle = $("#cycle");
    const filiere = $("#program");
    const classe = $("#class-select");
    const module = $("#module-select");
    if (classe && module) {
        const montrer = (select, test) => {
            $$("option[data-classe], option[data-cycle]", select).forEach((option) => {
                const ok = test(option);
                option.hidden = !ok;
                option.disabled = !ok;
            });
            if (select.selectedOptions[0]?.disabled) select.value = "";
        };
        const majClasses = () => {
            montrer(classe, (o) =>
                (!cycle?.value || o.dataset.cycle === cycle.value) &&
                (!filiere?.value || o.dataset.filiere === filiere.value));
            majModules();
        };
        const majModules = () => {
            montrer(module, (o) => !!classe.value && o.dataset.classe === classe.value);
            const uniques = $$("option[data-classe]:not([disabled])", module);
            if (uniques.length === 1 && !module.value) module.value = uniques[0].value;
        };
        cycle?.addEventListener("change", majClasses);
        filiere?.addEventListener("change", majClasses);
        classe.addEventListener("change", majModules);
        majClasses();
    }

    // Aperçu de l'image d'emploi du temps (page de planning).
    const fichierImage = $("#imageFile");
    const apercu = $("#imagePreview");
    fichierImage?.addEventListener("change", () => {
        const fichier = fichierImage.files[0];
        if (!fichier || !apercu) return;
        apercu.src = URL.createObjectURL(fichier);
        apercu.style.display = "block";
    });
});
