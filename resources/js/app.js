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

/* ===== Landing: revelação ao rolar, contadores e trilho da bancada ===== */
function initLanding() {
    if (!document.querySelector('.lp')) return;
    document.documentElement.classList.add('js');
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const reveals = document.querySelectorAll('.lp-reveal');
    if (reduce || !('IntersectionObserver' in window)) {
        reveals.forEach((el) => el.classList.add('is-in'));
    } else {
        const io = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) { entry.target.classList.add('is-in'); io.unobserve(entry.target); }
            });
        }, { threshold: 0.15 });
        reveals.forEach((el) => io.observe(el));
    }

    // Contadores: o valor real já está no HTML; só animamos de 0 até ele quando aparece na tela.
    const counters = document.querySelectorAll('[data-lp-count]');
    if (!reduce && 'IntersectionObserver' in window) {
        const co = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                co.unobserve(entry.target);
                const target = Number(entry.target.dataset.lpCount);
                const started = performance.now();
                const step = (now) => {
                    const t = Math.min(1, Math.max(0, (now - started) / 900));
                    entry.target.textContent = String(Math.round(target * (1 - Math.pow(1 - t, 3))));
                    if (t < 1) requestAnimationFrame(step);
                };
                requestAnimationFrame(step);
            });
        }, { threshold: 0.4 });
        counters.forEach((el) => { el.textContent = '0'; co.observe(el); });
    }

    // Trilho da bancada: a ficha anda de uma etapa à seguinte (pausável; parada em movimento reduzido).
    const bench = document.querySelector('[data-lp-bench]');
    if (!bench) return;
    const steps = JSON.parse(bench.querySelector('[data-lp-steps]').textContent);
    const slots = bench.querySelectorAll('[data-lp-slot]');
    const ficha = bench.querySelector('[data-lp-ficha]');
    const pick = (sel) => bench.querySelector(sel);
    const show = (i) => {
        ficha.style.setProperty('--lp-i', String(i));
        slots.forEach((slot, k) => slot.classList.toggle('is-active', k === i));
        pick('[data-lp-step-n]').textContent = String(i + 1);
        pick('[data-lp-step-name]').textContent = steps[i].nome;
        pick('[data-lp-step-text]').textContent = steps[i].texto;
        pick('[data-lp-step-dias]').textContent = steps[i].dias;
        pick('[data-lp-step-valor]').textContent = steps[i].valor;
    };
    // Gancho determinístico para testes e capturas: força uma etapa e pausa o trilho.
    bench.addEventListener('lp:step', (event) => { paused = true; current = Number(event.detail); show(current); });
    const pause = bench.querySelector('[data-lp-pause]');
    let current = reduce ? 2 : 0;
    let paused = reduce;
    show(current);
    if (reduce) { pause.hidden = true; return; }
    const tick = () => { if (!paused && !document.hidden) { current = (current + 1) % steps.length; show(current); } };
    setInterval(tick, 2600);
    pause.addEventListener('click', () => {
        paused = !paused;
        pause.setAttribute('aria-pressed', String(paused));
        pause.textContent = paused ? 'Retomar animação' : 'Pausar animação';
    });
}
document.addEventListener('DOMContentLoaded', initLanding);
