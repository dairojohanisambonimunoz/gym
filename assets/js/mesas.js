document.addEventListener('DOMContentLoaded', () => {
    initLocationFilter();
});

function initLocationFilter() {
    const filterButtons = document.querySelectorAll('.mesa-filter');
    const mesaItems = document.querySelectorAll('.mesa-item');

    if (!filterButtons.length || !mesaItems.length) {
        return;
    }

    filterButtons.forEach((button) => {
        button.addEventListener('click', () => {
            filterButtons.forEach((btn) => btn.classList.remove('active'));
            button.classList.add('active');

            const location = button.dataset.location;

            mesaItems.forEach((item) => {
                const itemLocation = item.dataset.location;
                const visible = location === 'all' || itemLocation === location;
                item.classList.toggle('d-none', !visible);
            });
        });
    });
}
