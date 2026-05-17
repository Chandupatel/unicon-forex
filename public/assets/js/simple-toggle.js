/**
 * Simple Sidebar Toggle for Techmin Theme
 * Based on standard Bootstrap admin template patterns
 */

(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {

        // Wait for other scripts to load
        setTimeout(function () {
            initSidebarToggle();
            initDropdowns();
        }, 100);

    });

    function initSidebarToggle() {
        const toggleButton = document.querySelector('.button-toggle-menu');
        const body = document.body;
        const html = document.documentElement;

        if (!toggleButton) {
            console.log('Toggle button not found');
            return;
        }

        // Remove any existing click handlers
        const newButton = toggleButton.cloneNode(true);
        toggleButton.parentNode.replaceChild(newButton, toggleButton);

        // Add click handler
        newButton.addEventListener('click', function (e) {
            e.preventDefault();

            const windowWidth = window.innerWidth;

            if (windowWidth <= 768) {
                // Mobile: Toggle sidebar visibility
                body.classList.toggle('sidebar-enable');
                html.classList.toggle('sidebar-enable');
            } else {
                // Desktop: Toggle between default and condensed
                const currentSize = html.getAttribute('data-sidenav-size') || 'default';

                if (currentSize === 'condensed') {
                    html.setAttribute('data-sidenav-size', 'default');
                } else {
                    html.setAttribute('data-sidenav-size', 'condensed');
                }
            }

            console.log('Sidebar toggled - Window width:', windowWidth, 'Current size:', html.getAttribute('data-sidenav-size'));
        });

        console.log('Sidebar toggle initialized');
    }

    function initDropdowns() {
        // Initialize Bootstrap dropdowns
        if (typeof bootstrap !== 'undefined') {
            const dropdownElements = document.querySelectorAll('[data-bs-toggle="dropdown"]');
            dropdownElements.forEach(function (element) {
                if (!bootstrap.Dropdown.getInstance(element)) {
                    new bootstrap.Dropdown(element);
                }
            });
            console.log('Dropdowns initialized:', dropdownElements.length);
        }
    }

    // Handle window resize
    window.addEventListener('resize', function () {
        const body = document.body;
        const html = document.documentElement;

        if (window.innerWidth > 768) {
            // Remove mobile classes on desktop
            body.classList.remove('sidebar-enable');
            html.classList.remove('sidebar-enable');
        }
    });

})();