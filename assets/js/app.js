const searchInput = document.querySelector('input[name="q"]');
const cards = [...document.querySelectorAll('.subscription-card')];

if (searchInput && cards.length) {
    searchInput.addEventListener('input', () => {
        const term = searchInput.value.trim().toLowerCase();
        cards.forEach((card) => {
            const text = card.innerText.toLowerCase();
            card.style.display = text.includes(term) ? '' : 'none';
        });
    });
}
