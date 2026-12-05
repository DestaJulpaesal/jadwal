const buttonClass = (tone = 'secondary') => `button button--${tone} button--md w-full`;
const iconSymbols = {
    ubah: 'ui-edit',
    kembali: 'ui-arrow-left',
    hapus: 'ui-trash',
    nonaktifkan: 'ui-power',
};

const hiddenField = (name, value) => {
    const input = document.createElement('input');
    input.type = 'hidden';
    input.name = name;
    input.value = String(value);

    return input;
};

const addIcon = (button, trigger, name) => {
    if (!name) {
        return;
    }

    const prefix = trigger.dataset.sharedIconPrefix;

    if (!prefix) {
        throw new Error('Shared action icon URL is missing.');
    }

    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    const use = document.createElementNS('http://www.w3.org/2000/svg', 'use');
    svg.setAttribute('class', 'h-5 w-5 shrink-0');
    svg.setAttribute('aria-hidden', 'true');
    use.setAttribute('href', `${prefix}${iconSymbols[name] ?? name}`);
    svg.append(use);
    button.append(svg, document.createTextNode(' '));
};

const setActionButton = (button, trigger, action) => {
    button.replaceChildren();
    addIcon(button, trigger, action.icon);
    button.append(document.createTextNode(action.label));
};

const addCsrfToken = (form) => {
    const token = document.querySelector('meta[name="csrf-token"]')?.content;

    if (!token) {
        throw new Error('CSRF token metadata is missing.');
    }

    form.append(hiddenField('_token', token));
};

const openModal = (element, name) => {
    element.dispatchEvent(new CustomEvent('open-modal', {
        bubbles: true,
        detail: name,
    }));
};

const showSharedConfirmation = (action, trigger) => {
    const form = document.querySelector('[data-shared-confirm-form]');
    const heading = document.querySelector('[data-shared-confirm-title]');
    const message = document.querySelector('[data-shared-confirm-message]');
    const method = document.querySelector('[data-shared-confirm-method]');
    const submit = document.querySelector('[data-shared-confirm-submit]');

    if (!form || !heading || !message || !method || !submit) {
        throw new Error('Shared confirmation dialog markup is missing.');
    }

    form.action = action.action;
    heading.textContent = action.title;
    message.textContent = action.message;
    method.value = action.method?.toUpperCase() ?? 'DELETE';
    submit.className = buttonClass(action.tone ?? 'danger');
    setActionButton(submit, trigger, action);
    openModal(trigger, 'shared-action-confirm');
};

const initializeActionPanel = () => {
    document.addEventListener('click', (event) => {
        const trigger = event.target instanceof Element
            ? event.target.closest('[data-shared-action-trigger]')
            : null;

        if (!trigger) {
            return;
        }

        const panel = document.querySelector('[data-shared-action-list]');
        const title = document.querySelector('[data-shared-action-sheet] [data-bottom-sheet-title]');

        if (!panel || !title) {
            throw new Error('Shared action panel markup is missing.');
        }

        const actions = JSON.parse(trigger.dataset.sharedActions);
        title.textContent = trigger.dataset.sharedActionsTitle ?? 'Aksi';
        panel.replaceChildren();

        actions.forEach((action) => {
            if (action.type === 'link') {
                const link = document.createElement('a');
                link.href = action.href;
                link.className = buttonClass(action.tone);
                setActionButton(link, trigger, action);
                panel.append(link);
                return;
            }

            if (action.type === 'form') {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = action.action;
                form.className = 'w-full';
                addCsrfToken(form);

                if (action.method && action.method.toUpperCase() !== 'POST') {
                    form.append(hiddenField('_method', action.method.toUpperCase()));
                }

                const submit = document.createElement('button');
                submit.type = 'submit';
                submit.className = buttonClass(action.tone);
                submit.dataset.loadingText = action.loadingText ?? 'Memproses...';
                setActionButton(submit, trigger, action);
                form.append(submit);
                panel.append(form);
                return;
            }

            if (action.type === 'confirm') {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = buttonClass(action.tone ?? 'danger');
                setActionButton(button, trigger, action);
                button.addEventListener('click', () => showSharedConfirmation(action, trigger));
                panel.append(button);
                return;
            }

            if (action.type === 'message') {
                const message = document.createElement('p');
                message.className = 'text-sm text-muted';
                message.textContent = action.label;
                panel.append(message);
                return;
            }

            throw new Error(`Unknown shared action type: ${action.type}`);
        });

        openModal(trigger, 'shared-actions');
    });
};

const initializeSharedConfirmations = () => {
    document.addEventListener('click', (event) => {
        const trigger = event.target instanceof Element
            ? event.target.closest('[data-shared-confirm-trigger]')
            : null;

        if (trigger) {
            showSharedConfirmation(JSON.parse(trigger.dataset.sharedAction), trigger);
        }
    });
};

const initializeBottomSheetSwipe = () => {
    const activePointers = new Map();

    document.addEventListener('pointerdown', (event) => {
        if (event.pointerType !== 'touch' && event.pointerType !== 'pen') {
            return;
        }

        const handle = event.target instanceof Element
            ? event.target.closest('[data-bottom-sheet-handle]')
            : null;

        if (handle) {
            activePointers.set(event.pointerId, {
                handle,
                startX: event.clientX,
                startY: event.clientY,
            });
        }
    });

    document.addEventListener('pointerup', (event) => {
        const start = activePointers.get(event.pointerId);
        activePointers.delete(event.pointerId);

        if (!start) {
            return;
        }

        const distanceY = event.clientY - start.startY;
        const distanceX = Math.abs(event.clientX - start.startX);

        if (distanceY >= 72 && distanceY > distanceX * 1.5) {
            start.handle.dispatchEvent(new CustomEvent('close', { bubbles: true }));
        }
    });

    document.addEventListener('pointercancel', (event) => {
        activePointers.delete(event.pointerId);
    });
};

const initializeObligationPaymentSheet = () => {
    document.addEventListener('click', (event) => {
        const trigger = event.target instanceof Element
            ? event.target.closest('[data-obligation-payment-trigger]')
            : null;

        if (!trigger) {
            return;
        }

        const form = document.querySelector('[data-obligation-payment-form]');
        const due = document.querySelector('[data-obligation-payment-due]');
        const context = document.querySelector('[data-obligation-payment-context]');
        const period = document.querySelector('[data-obligation-payment-period]');
        const date = document.querySelector('[data-obligation-payment-date]');
        const amount = document.getElementById('paid-amount');
        const wallet = document.getElementById('paid-wallet');

        if (!form || !due || !context || !period || !date || !amount || !wallet) {
            throw new Error('Obligation payment sheet markup is missing.');
        }

        form.action = trigger.dataset.action;
        due.value = trigger.dataset.due;
        context.value = `obligation-pay-${trigger.dataset.id}`;
        period.textContent = trigger.dataset.period;
        date.value = trigger.dataset.today;
        amount.value = trigger.dataset.amount;
        amount.dispatchEvent(new Event('input', { bubbles: true }));
        wallet.value = trigger.dataset.wallet ?? '';
        window.updateDirtyFormBaseline(form);
        openModal(trigger, 'obligation-payment');
    });
};

export const initializeSharedActions = () => {
    initializeActionPanel();
    initializeSharedConfirmations();
    initializeBottomSheetSwipe();
    initializeObligationPaymentSheet();
};
