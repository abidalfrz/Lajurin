const navigationToggle = document.querySelector('[data-nav-toggle]');

if (navigationToggle) {
    const navigation = document.getElementById(navigationToggle.getAttribute('aria-controls'));

    navigationToggle.addEventListener('click', () => {
        const isOpen = navigation.classList.toggle('is-open');
        navigationToggle.setAttribute('aria-expanded', String(isOpen));
    });

    navigation.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && navigation.classList.contains('is-open')) {
            navigation.classList.remove('is-open');
            navigationToggle.setAttribute('aria-expanded', 'false');
            navigationToggle.focus();
        }
    });
}

for (const form of document.querySelectorAll('[data-movement-form]')) {
    const itemSelector = form.elements.item_id;
    const stockDisplay = form.querySelector('[data-stock-display]');

    const updateStock = () => {
        stockDisplay.textContent = itemSelector.selectedOptions[0]?.dataset.stock ?? '—';
    };

    itemSelector.addEventListener('change', updateStock);
    updateStock();
}

for (const form of document.querySelectorAll('form[data-confirm]')) {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });
}

const passwordToggle = document.querySelector('[data-password-toggle]');

if (passwordToggle) {
    const passwordInput = document.getElementById(passwordToggle.getAttribute('aria-controls'));
    passwordToggle.hidden = false;

    passwordToggle.addEventListener('click', () => {
        const show = passwordInput.type === 'password';
        passwordInput.type = show ? 'text' : 'password';
        passwordToggle.setAttribute('aria-label', show ? passwordToggle.dataset.hide : passwordToggle.dataset.show);
    });
}

for (const image of document.querySelectorAll('[data-item-photo]')) {
    image.addEventListener('error', () => {
        image.hidden = true;
    });

    if (image.complete && image.naturalWidth === 0) {
        image.hidden = true;
    }
}
