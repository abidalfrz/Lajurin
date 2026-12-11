const formatNumber = (value) => {
    const locale = document.documentElement.lang || 'en';

    return new Intl.NumberFormat(locale).format(value);
};

const updateMovementPreview = (form) => {
    const workspace = form.closest('[data-movement-workspace]') || form;
    const itemSelector = form.elements.item_id;
    const quantityInput = form.elements.quantity;
    const stockDisplay = workspace.querySelector('[data-stock-display]');

    if (!itemSelector || !stockDisplay) {
        return;
    }

    const option = itemSelector.selectedOptions[0];
    const hasItem = Boolean(option && option.value !== '');
    const projectedDisplay = workspace.querySelector('[data-projected-display]');
    const deltaDisplay = workspace.querySelector('[data-delta-display]');
    const itemBanner = workspace.querySelector('[data-preview-item]');
    const meter = workspace.querySelector('[data-preview-meter]');
    const message = workspace.querySelector('[data-preview-message]');
    const subtitle = workspace.querySelector('[data-preview-subtitle]');

    if (!hasItem) {
        stockDisplay.textContent = '—';
        if (projectedDisplay) projectedDisplay.textContent = '—';
        if (deltaDisplay) deltaDisplay.hidden = true;
        if (itemBanner) itemBanner.hidden = true;
        if (meter) meter.hidden = true;
        if (message) {
            message.textContent = workspace.dataset.msgEmpty || '';
            message.className = 'preview-notice';
        }
        if (subtitle) subtitle.hidden = false;

        return;
    }

    const current = Number(option.dataset.stockQty ?? 0);
    const minStock = Number(option.dataset.minStock ?? 0);
    const unit = option.dataset.unit ?? '';
    const typeRadio = form.querySelector('input[name="type"]:checked');
    const type = typeRadio ? typeRadio.value : (form.elements.type?.value || 'in');
    const rawQty = Number(quantityInput?.value || 0);
    const qty = Number.isFinite(rawQty) && rawQty > 0 ? Math.floor(rawQty) : 0;
    const delta = type === 'out' ? -qty : qty;
    const projected = current + delta;

    stockDisplay.textContent = option.dataset.stock ?? `${formatNumber(current)} ${unit}`;

    if (subtitle) subtitle.hidden = true;
    if (itemBanner) {
        itemBanner.hidden = false;
        const skuEl = itemBanner.querySelector('[data-preview-sku]');
        const nameEl = itemBanner.querySelector('[data-preview-name]');
        const catEl = itemBanner.querySelector('[data-preview-category]');
        if (skuEl) skuEl.textContent = option.dataset.sku ?? '';
        if (nameEl) nameEl.textContent = option.dataset.name ?? '';
        if (catEl) catEl.textContent = option.dataset.category ?? '';
    }

    if (projectedDisplay) {
        projectedDisplay.textContent = `${formatNumber(projected)} ${unit}`.trim();
        projectedDisplay.classList.toggle('negative', projected < 0);
    }

    if (deltaDisplay) {
        if (qty > 0) {
            deltaDisplay.hidden = false;
            deltaDisplay.textContent = `${delta > 0 ? '+' : ''}${formatNumber(delta)}`;
            deltaDisplay.className = `delta-pill ${delta > 0 ? 'is-in' : (projected < 0 ? 'is-error' : 'is-out')}`;
        } else {
            deltaDisplay.hidden = true;
        }
    }

    let tone = 'healthy';
    let msgKey = 'msgHealthy';

    if (projected < 0) {
        tone = 'out';
        msgKey = 'msgInsufficient';
    } else if (projected === 0) {
        tone = 'out';
        msgKey = 'msgOut';
    } else if (projected <= minStock) {
        tone = 'low';
        msgKey = 'msgLow';
    }

    if (meter) {
        meter.hidden = false;
        const minEl = meter.querySelector('[data-min-display]');
        const statusEl = meter.querySelector('[data-preview-status]');
        const barEl = meter.querySelector('[data-preview-bar]');
        const scaleMax = Math.max(minStock * 2, current, projected, 1);
        const pct = Math.max(0, Math.min(100, Math.round((Math.max(projected, 0) / scaleMax) * 100)));

        if (minEl) minEl.textContent = `${formatNumber(minStock)} ${unit}`.trim();
        if (statusEl) {
            statusEl.className = `badge ${tone}`;
            statusEl.textContent = projected < 0 ? '!' : `${pct}%`;
        }
        if (barEl) {
            barEl.style.width = `${pct}%`;
            barEl.className = `level-fill tone-${tone}`;
        }
    }

    if (message) {
        message.textContent = workspace.dataset[msgKey] || '';
        message.className = `preview-notice is-${tone}`;
    }
};

const syncPageState = () => {
    for (const form of document.querySelectorAll('[data-movement-form]')) {
        updateMovementPreview(form);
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

        return;
    }

    const qtyChip = event.target.closest('[data-qty-add]');

    if (qtyChip) {
        const form = qtyChip.closest('[data-movement-form]');
        const qtyInput = form?.elements.quantity;

        if (form && qtyInput) {
            const currentVal = Number(qtyInput.value || 0);
            const step = Number(qtyChip.dataset.qtyAdd || 1);
            qtyInput.value = String((Number.isFinite(currentVal) && currentVal > 0 ? Math.floor(currentVal) : 0) + step);
            updateMovementPreview(form);
            qtyInput.focus();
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

    if (form && (event.target === form.elements.item_id || event.target.name === 'type')) {
        updateMovementPreview(form);
    }
});

document.addEventListener('input', (event) => {
    const form = event.target.closest('[data-movement-form]');

    if (form && event.target === form.elements.quantity) {
        updateMovementPreview(form);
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
