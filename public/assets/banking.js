(() => {
    'use strict';
    const receiptDialog = document.querySelector('[data-receipt-dialog]');
    const receiptTrigger = document.querySelector('[data-bank-view-receipt]');
    receiptTrigger?.addEventListener('click', async event => {
        if (!receiptDialog || typeof receiptDialog.showModal !== 'function') return;
        event.preventDefault();
        const content = receiptDialog.querySelector('[data-receipt-content]');
        content.textContent = 'Loading receipt…';
        receiptDialog.showModal();
        try {
            const response = await fetch(receiptTrigger.href, {credentials:'same-origin', cache:'no-store'});
            if (!response.ok || response.redirected) throw new Error('Receipt unavailable');
            const parsed = new DOMParser().parseFromString(await response.text(), 'text/html');
            const main = parsed.querySelector('main');
            if (!main?.querySelector('dl')) throw new Error('Receipt unavailable');
            // The authenticated fixed receipt template contains only escaped text and semantic markup.
            content.replaceChildren(...[...main.children].filter(node => node.tagName !== 'FOOTER').map(node => document.importNode(node, true)));
        } catch { content.textContent = 'Receipt could not be loaded. Close this dialog and try again.'; }
    });
    receiptDialog?.querySelector('[data-receipt-close]')?.addEventListener('click', () => receiptDialog.close());
    receiptDialog?.addEventListener('close', () => receiptTrigger?.focus());
    const forms = [...document.querySelectorAll('form[data-bank-submit]')];
    const status = document.querySelector('[data-bank-submit-status]');
    const dialog = document.querySelector('[data-bank-review-confirm]');
    const passwordFields = document.querySelector('[data-bank-password-fields]');
    const password = document.getElementById('bank-login-password');
    const canDialog = dialog && typeof dialog.showModal === 'function';
    let confirmedForm = null;
    let allowConfirmation = false;
    let sending = false;
    let trigger = null;

    // Parse canonical decimal text directly into integer sen. Never use floating-point money.
    const sen = value => {
        if (!/^(?:0|[1-9][0-9]{0,7})(?:\.[0-9]{1,2})?$/.test(value)) return null;
        const [whole, fraction = ''] = value.split('.');
        return BigInt(whole) * 100n + BigInt(fraction.padEnd(2, '0'));
    };
    const validateAmount = form => {
        if (!form.matches('[data-bank-amount-form]')) return true;
        const field = form.querySelector('[name="amount"]');
        const error = document.getElementById('bank-amount-error');
        if (!field || !error) return true;
        const amount = sen(field.value);
        const balance = sen(form.dataset.bankAvailable || '');
        let message = '';
        if (amount === null) message = 'Enter a MYR amount with no more than two decimal places.';
        else if (form.dataset.bankKind === 'top_up' && (amount < 1000n || amount > 1000000n)) message = 'Top-up amount must be between RM10.00 and RM10,000.00.';
        else if (form.dataset.bankKind === 'withdrawal' && amount < 1n) message = 'Withdrawal amount must be at least RM0.01.';
        else if (form.dataset.bankKind === 'withdrawal' && (balance === null || amount > balance)) message = 'Insufficient available balance. Enter no more than RM' + (form.dataset.bankAvailable || '0.00') + '.';
        error.textContent = message;
        error.hidden = !message;
        if (message) {
            field.setAttribute('aria-invalid', 'true');
            field.focus();
            return false;
        }
        field.removeAttribute('aria-invalid');
        return true;
    };
    // Keep required/pattern checks for the non-JavaScript fallback. With JS, show a persistent inline amount error.
    forms.filter(form => form.matches('[data-bank-amount-form]')).forEach(form => {
        form.noValidate = true;
    });
    if (passwordFields && password && canDialog) {
        dialog.querySelector('[data-bank-password-slot]').append(passwordFields);
        password.required = false;
        password.addEventListener('keydown', event => {
            if (event.key === 'Enter') {
                event.preventDefault();
                dialog.querySelector('[data-bank-dialog-confirm]').click();
            }
        });
    }
    const resetDialog = () => {
        if (!sending && password) {
            password.value = '';
            password.required = false;
        }
        allowConfirmation = false;
        trigger?.focus();
    };
    const closeDialog = () => {
        if (!sending && dialog?.open) dialog.close();
    };
    document.querySelectorAll('[data-bank-full-balance]').forEach(button => {
        button.hidden = false;
        button.addEventListener('click', () => {
            const amount = document.getElementById('bank-amount');
            if (!amount) return;
            amount.value = button.dataset.bankFullBalance;
            amount.focus();
            validateAmount(button.closest('form'));
            if (status) status.textContent = 'Available balance filled in. Funds will be checked again when you confirm.';
        });
    });
    forms.forEach(form => form.addEventListener('submit', event => {
        if (sending) { event.preventDefault(); return; }
        if (!validateAmount(form)) { event.preventDefault(); return; }
        if (!form.checkValidity()) { event.preventDefault(); form.reportValidity(); return; }
        if (form.matches('[data-bank-confirm]') && !allowConfirmation && canDialog) {
            event.preventDefault();
            confirmedForm = form;
            trigger = event.submitter || form.querySelector('button[type="submit"]');
            if (password) password.required = true;
            dialog.showModal();
            if (password) password.focus();
            return;
        }
        sending = true;
        forms.forEach(item => item.querySelectorAll('button[type="submit"]').forEach(button => { button.disabled = true; }));
        form.setAttribute('aria-busy', 'true');
        if (status) status.textContent = 'Submitting. Wait for the saved transaction result before retrying.';
    }));
    dialog?.querySelector('[data-bank-dialog-cancel]')?.addEventListener('click', closeDialog);
    dialog?.addEventListener('cancel', event => { if (sending) event.preventDefault(); });
    dialog?.addEventListener('close', resetDialog);
    dialog?.querySelector('[data-bank-dialog-confirm]')?.addEventListener('click', () => {
        if (!confirmedForm || sending) return;
        if (password && !password.reportValidity()) return;
        allowConfirmation = true;
        // Keep the password field and dialog intact until navigation constructs and submits the form data.
        confirmedForm.requestSubmit();
    });
    window.addEventListener('pageshow', event => {
        if (event.persisted) window.location.reload();
    });
    document.querySelector('[data-bank-error]')?.focus();
})();
