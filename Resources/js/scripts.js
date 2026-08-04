/* iXludaTech Bug Report App - vanilla JS behaviour */
(function () {
    'use strict';

    function ready(fn) {
        if (document.readyState !== 'loading') {
            fn();
        } else {
            document.addEventListener('DOMContentLoaded', fn);
        }
    }

    ready(function () {
        // Show any Bootstrap toasts (flash messages) rendered on the page.
        document.querySelectorAll('.toast').forEach(function (toast) {
            new bootstrap.Toast(toast).show();
        });

        // Auto-dismiss a modal when it is hidden.
        document.querySelectorAll('.modal').forEach(function (modal) {
            modal.addEventListener('hidden.bs.modal', function () {
                var form = modal.querySelector('form');
                if (form) {
                    form.reset();
                }
            });
        });

        // ------------------------------------------------------------------
        // Dark mode toggle (persisted in localStorage).
        // ------------------------------------------------------------------
        var themeToggle = document.getElementById('themeToggle');
        var root = document.documentElement;

        function applyTheme(theme) {
            if (theme === 'dark') {
                root.setAttribute('data-bs-theme', 'dark');
            } else {
                root.removeAttribute('data-bs-theme');
            }
        }

        applyTheme(localStorage.getItem('theme') || 'light');

        if (themeToggle) {
            themeToggle.addEventListener('click', function () {
                var isDark = root.getAttribute('data-bs-theme') === 'dark';
                applyTheme(isDark ? 'light' : 'dark');
                localStorage.setItem('theme', isDark ? 'light' : 'dark');
            });
        }

        // ------------------------------------------------------------------
        // Bulk actions: select all + live counter.
        // ------------------------------------------------------------------
        var selectAll = document.getElementById('selectAll');
        var rowChecks = document.querySelectorAll('.row-check');
        var countEl = document.getElementById('selectedCount');

        function updateSelectionState() {
            var selected = document.querySelectorAll('.row-check:checked').length;
            if (countEl) {
                countEl.textContent = String(selected);
            }
            if (selectAll) {
                selectAll.checked = rowChecks.length > 0 && selected === rowChecks.length;
            }
        }

        if (selectAll) {
            selectAll.addEventListener('change', function () {
                rowChecks.forEach(function (checkbox) {
                    checkbox.checked = selectAll.checked;
                });
                updateSelectionState();
            });
        }

        rowChecks.forEach(function (checkbox) {
            checkbox.addEventListener('change', updateSelectionState);
        });

        var bulkDelete = document.getElementById('bulkDelete');
        if (bulkDelete) {
            bulkDelete.addEventListener('click', function (event) {
                var selected = document.querySelectorAll('.row-check:checked').length;
                if (selected === 0) {
                    event.preventDefault();
                    return false;
                }
                if (!window.confirm('Delete ' + selected + ' selected report(s)? This action cannot be undone.')) {
                    event.preventDefault();
                    return false;
                }
            });
        }
    });
})();
