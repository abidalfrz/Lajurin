const updateMovementStock = (form) => {
    const itemSelector = form.elements.item_id;
    const stockDisplay = form.querySelector('[data-stock-display]');

    if (!itemSelector || !stockDisplay) {
        return;
    }

    stockDisplay.textContent = itemSelector.selectedOptions[0]?.dataset.stock ?? '—';
};

const syncPageState = () => {
    for (const form of document.querySelectorAll('[data-movement-form]')) {
        updateMovementStock(form);
    }

    for (const passwordToggle of document.querySelectorAll('[data-password-toggle]')) {
        passwordToggle.hidden = false;
    }

    for (const image of document.querySelectorAll('[data-item-photo]')) {
        if (image.complete && image.naturalWidth === 0) {
            image.hidden = true;
        }
    }
};

document.addEventListener('click', (event) => {
    const navigationToggle = event.target.closest('[data-nav-toggle]');

    if (navigationToggle) {
        const navigation = document.getElementById(navigationToggle.getAttribute('aria-controls'));

        if (navigation) {
            const isOpen = navigation.classList.toggle('is-open');
            navigationToggle.setAttribute('aria-expanded', String(isOpen));
        }

        return;
    }

    const passwordToggle = event.target.closest('[data-password-toggle]');

    if (passwordToggle) {
        const passwordInput = document.getElementById(passwordToggle.getAttribute('aria-controls'));

        if (passwordInput) {
            const show = passwordInput.type === 'password';
            passwordInput.type = show ? 'text' : 'password';
            passwordToggle.setAttribute('aria-label', show ? passwordToggle.dataset.hide : passwordToggle.dataset.show);
        }
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') {
        return;
    }

    const navigationToggle = document.querySelector('[data-nav-toggle]');

    if (!navigationToggle) {
        return;
    }

    const navigation = document.getElementById(navigationToggle.getAttribute('aria-controls'));

    if (navigation && navigation.classList.contains('is-open')) {
        navigation.classList.remove('is-open');
        navigationToggle.setAttribute('aria-expanded', 'false');
        navigationToggle.focus();
    }
});

document.addEventListener('change', (event) => {
    const form = event.target.closest('[data-movement-form]');

    if (form && event.target === form.elements.item_id) {
        updateMovementStock(form);
    }
});

document.addEventListener('submit', (event) => {
    const form = event.target.closest('form[data-confirm]');

    if (form && !window.confirm(form.dataset.confirm)) {
        event.preventDefault();
    }
});

document.addEventListener(
    'error',
    (event) => {
        if (event.target instanceof HTMLImageElement && event.target.matches('[data-item-photo]')) {
            event.target.hidden = true;
        }
    },
    true,
);

document.addEventListener('turbo:load', syncPageState);
document.addEventListener('DOMContentLoaded', syncPageState);
