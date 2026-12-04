// Saisie d'une réservation dans l'admin : chaque convive ajouté reçoit le carton libre suivant.
// Le numéro reste modifiable ; un champ déjà rempli n'est jamais changé.
(() => {
    const cardInputs = () => [...document.querySelectorAll('input[name^="Booking[guests]"][name$="[cardNumber]"]')];

    const freeCards = () => {
        const holder = document.querySelector('[data-free-cards]');
        try {
            return holder ? JSON.parse(holder.dataset.freeCards) : [];
        } catch {
            return [];
        }
    };

    const nextCard = (exclude) => {
        const free = freeCards();
        const used = new Set(cardInputs().filter((i) => i !== exclude).map((i) => Number(i.value)).filter((n) => n > 0));
        // Après le plus grand numéro déjà saisi dans le formulaire, sinon le premier libre.
        const last = Math.max(0, ...used);
        return free.find((n) => n > last && !used.has(n)) ?? free.find((n) => !used.has(n)) ?? null;
    };

    document.addEventListener('ea.collection.item-added', (event) => {
        const input = event.detail.newElement.querySelector('input[name$="[cardNumber]"]');
        if (!input || input.value !== '') {
            return;
        }
        const number = nextCard(input);
        if (number !== null) {
            input.value = number;
        }
    });
})();
