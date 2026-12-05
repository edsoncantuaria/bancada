import Alpine from 'alpinejs';

window.Alpine = Alpine;

document.addEventListener('alpine:init', () => {
    Alpine.store('confirm', {
        open: false,
        title: '',
        message: '',
        confirmLabel: 'Confirmar',
        cancelLabel: 'Cancelar',
        action: null,
        targetForm: null,
        opener: null,

        ask(detail) {
            this.title = detail.title || 'Confirmar';
            this.message = detail.message || 'Deseja continuar?';
            this.confirmLabel = detail.confirmLabel || 'Confirmar';
            this.cancelLabel = detail.cancelLabel || 'Cancelar';
            this.action = detail.action || null;
            this.targetForm = detail.form || null;
            this.opener = detail.opener || document.activeElement;
            this.open = true;
            setTimeout(() => {
                const el = document.querySelector('[data-confirm-cancel]');
                if (el) el.focus();
            }, 50);
        },

        close() {
            this.open = false;
            this.targetForm = null;
            this.action = null;
            const opener = this.opener;
            this.opener = null;
            if (opener && typeof opener.focus === 'function') {
                setTimeout(() => opener.focus(), 0);
            }
        },

        accept() {
            const form = this.targetForm;
            const action = this.action;
            this.open = false;
            this.targetForm = null;
            this.action = null;
            const opener = this.opener;
            this.opener = null;
            if (form) {
                form.submit();
            } else if (typeof action === 'function') {
                action();
            }
            if (opener && typeof opener.focus === 'function') {
                setTimeout(() => opener.focus(), 0);
            }
        },
    });
});

Alpine.data('confirmAction', () => ({
    submitWithConfirm(event) {
        const form = event.target.closest('form');
        if (!form) return;
        event.preventDefault();
        Alpine.store('confirm').ask({
            title: form.dataset.confirmTitle || 'Confirmar',
            message: form.dataset.confirmMessage || 'Deseja continuar?',
            confirmLabel: form.dataset.confirmLabel || 'Confirmar',
            cancelLabel: form.dataset.confirmCancel || 'Cancelar',
            form,
        });
    },
}));

Alpine.start();

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}
