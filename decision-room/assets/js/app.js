/**
 * DECISION ROOM — Global UI Interactions
 * Handles Lucide icons, responsive sidebar drawer, example chips, and delete modal.
 */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        const i18n = window.DR_I18N || {};

        // Initialize Lucide icons
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }

        // Responsive Sidebar Toggle
        const sidebar = document.getElementById('appSidebar');
        const overlay = document.getElementById('sidebarOverlay');
        const openBtn = document.getElementById('sidebarToggle');
        const closeBtn = document.getElementById('sidebarClose');

        function openSidebar() {
            if (sidebar) sidebar.classList.add('is-open');
            if (overlay) overlay.classList.add('is-open');
        }

        function closeSidebar() {
            if (sidebar) sidebar.classList.remove('is-open');
            if (overlay) overlay.classList.remove('is-open');
        }

        if (openBtn) openBtn.addEventListener('click', openSidebar);
        if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
        if (overlay) overlay.addEventListener('click', closeSidebar);

        // Quick Example Title Chips on create.php
        document.querySelectorAll('.js-fill-title').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const titleInput = document.getElementById('title');
                if (titleInput) {
                    titleInput.value = btn.getAttribute('data-title') || '';
                    titleInput.focus();
                }
            });
        });

        // Shared Delete Confirmation Modal
        const deleteModalEl = document.getElementById('deleteDecisionModal');
        if (deleteModalEl && window.bootstrap) {
            const deleteModal = new window.bootstrap.Modal(deleteModalEl);
            const idInput = document.getElementById('deleteDecisionId');
            const redirectInput = document.getElementById('deleteDecisionRedirect');
            const titleEl = document.getElementById('deleteDecisionTitle');

            document.querySelectorAll('.js-delete-decision').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const id = btn.getAttribute('data-decision-id') || '';
                    const title = btn.getAttribute('data-decision-title') || i18n.deleteDefaultTitle || 'this decision';
                    const redirect = btn.getAttribute('data-redirect') || 'dashboard/index.php';

                    if (idInput) idInput.value = id;
                    if (redirectInput) redirectInput.value = redirect;
                    if (titleEl) titleEl.textContent = '"' + title + '"';

                    deleteModal.show();
                });
            });
        }
    });
})();
