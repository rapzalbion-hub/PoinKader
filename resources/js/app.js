import * as bootstrap from 'bootstrap';
import Chart from 'chart.js/auto';
import { Html5Qrcode } from 'html5-qrcode';
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

window.bootstrap = bootstrap;
window.Chart = Chart;
window.Html5Qrcode = Html5Qrcode;
window.gsap = gsap;
window.ScrollTrigger = ScrollTrigger;

document.addEventListener('DOMContentLoaded', () => {
    // Keep table headers available as labels when data tables reflow into cards on mobile.
    document.querySelectorAll('.pk-responsive-table').forEach((table) => {
        const headers = Array.from(table.tHead?.rows[0]?.cells ?? []).map((header) => header.textContent.trim());

        table.tHead?.setAttribute('role', 'rowgroup');
        table.tBodies.forEach((body) => {
            body.setAttribute('role', 'rowgroup');

            Array.from(body.rows).forEach((row) => {
                row.setAttribute('role', 'row');

                const cells = Array.from(row.cells);
                if (cells.length === 1 && cells[0].colSpan > 1) {
                    row.classList.add('pk-responsive-table-empty-row');
                    cells[0].classList.add('pk-responsive-table-empty-cell');
                    cells[0].setAttribute('role', 'cell');
                    return;
                }

                cells.forEach((cell, index) => {
                    cell.setAttribute('role', 'cell');

                    const label = document.createElement('span');
                    label.className = 'pk-mobile-table-label';
                    label.setAttribute('aria-hidden', 'true');
                    label.textContent = headers[index] ?? '';
                    cell.prepend(label);
                });
            });
        });

        table.querySelectorAll('thead th').forEach((header) => header.setAttribute('role', 'columnheader'));
    });

    // Auto-show Bootstrap toasts
    document.querySelectorAll('.toast.pk-auto-toast').forEach((toastEl) => {
        const toast = new bootstrap.Toast(toastEl, { delay: 4500 });
        toast.show();
    });

    // Toggle password visibility buttons
    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-toggle-password');
            const input = document.getElementById(targetId);
            if (!input) return;

            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';

            const icon = btn.querySelector('i');
            if (icon) {
                icon.className = isPassword ? 'bi bi-eye-slash' : 'bi bi-eye';
            }
        });
    });

    // Reusable confirmation modal wiring
    const confirmModalEl = document.getElementById('pkConfirmModal');
    if (confirmModalEl) {
        const confirmForm = document.getElementById('pkConfirmForm');
        const confirmMethod = document.getElementById('pkConfirmMethod');
        const confirmTitle = document.getElementById('pkConfirmTitle');
        const confirmMessage = document.getElementById('pkConfirmMessage');
        const confirmSubmit = document.getElementById('pkConfirmSubmit');

        document.querySelectorAll('[data-confirm-action]').forEach((trigger) => {
            trigger.addEventListener('click', (event) => {
                event.preventDefault();
                const action = trigger.getAttribute('data-confirm-action');
                const method = trigger.getAttribute('data-confirm-method') || 'POST';
                const title = trigger.getAttribute('data-confirm-title') || 'Konfirmasi Tindakan';
                const message = trigger.getAttribute('data-confirm-message') || 'Apakah Anda yakin ingin melanjutkan tindakan ini?';
                const btnText = trigger.getAttribute('data-confirm-button') || 'Ya, Lanjutkan';
                const btnClass = trigger.getAttribute('data-confirm-class') || 'btn-danger';

                if (confirmForm) confirmForm.setAttribute('action', action);
                if (confirmMethod) confirmMethod.value = method;
                if (confirmTitle) confirmTitle.textContent = title;
                if (confirmMessage) confirmMessage.textContent = message;
                if (confirmSubmit) {
                    confirmSubmit.textContent = btnText;
                    confirmSubmit.className = `btn ${btnClass}`;
                }

                const modal = bootstrap.Modal.getOrCreateInstance(confirmModalEl);
                modal.show();
            });
        });
    }

    // GSAP & ScrollTrigger animations — ONLY on the public Landing Page (never on authenticated pages)
    const isLandingPage = document.querySelector('[data-gsap-page="landing"]') !== null;
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (isLandingPage && !prefersReducedMotion) {
        // 1. Hero entrance stagger
        document.querySelectorAll('[data-gsap="hero"]').forEach((hero) => {
            const items = hero.querySelectorAll('[data-gsap-hero-item]');
            if (items.length > 0) {
                gsap.from(items, {
                    y: 22,
                    opacity: 0,
                    duration: 0.65,
                    stagger: 0.08,
                    ease: 'power3.out',
                    clearProps: 'transform,opacity',
                });
            } else {
                gsap.from(hero, {
                    y: 18,
                    opacity: 0,
                    duration: 0.6,
                    ease: 'power3.out',
                    clearProps: 'transform,opacity',
                });
            }
        });

        // 2. ScrollTrigger stagger groups (KPI cards, feature cards, QR steps, dashboard panels)
        document.querySelectorAll('[data-gsap="stagger-group"]').forEach((group) => {
            const items = group.querySelectorAll('[data-gsap="stagger-item"]');
            if (items.length === 0) return;

            gsap.from(items, {
                y: 26,
                opacity: 0,
                duration: 0.6,
                stagger: 0.09,
                ease: 'power3.out',
                clearProps: 'transform,opacity',
                scrollTrigger: {
                    trigger: group,
                    start: 'top 88%',
                    once: true,
                },
            });
        });

        // 3. Single reveal blocks on scroll
        document.querySelectorAll('[data-gsap="reveal"]').forEach((el) => {
            gsap.from(el, {
                y: 24,
                opacity: 0,
                duration: 0.65,
                ease: 'power3.out',
                clearProps: 'transform,opacity',
                scrollTrigger: {
                    trigger: el,
                    start: 'top 88%',
                    once: true,
                },
            });
        });

        // 4. Smooth numeric count-up
        document.querySelectorAll('[data-gsap-count]').forEach((el) => {
            const target = parseInt(el.getAttribute('data-gsap-count') || '0', 10);
            if (Number.isNaN(target) || target <= 0) return;
            const counter = { value: 0 };

            gsap.to(counter, {
                value: target,
                duration: 1.1,
                ease: 'power2.out',
                scrollTrigger: {
                    trigger: el,
                    start: 'top 92%',
                    once: true,
                },
                onUpdate: () => {
                    el.textContent = Math.round(counter.value).toLocaleString('id-ID');
                },
            });
        });
    }
});
