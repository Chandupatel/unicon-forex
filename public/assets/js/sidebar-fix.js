/**
 * Sidebar Toggle Fix for Techmin Theme
 * This ensures the sidebar toggle works correctly by manually handling the toggle logic
 */

document.addEventListener('DOMContentLoaded', function () {

    // Wait for other scripts to load
    setTimeout(function () {

        const toggleButton = document.querySelector('.button-toggle-menu');
        const html = document.documentElement;

        if (toggleButton) {

            // Remove any existing event listeners by cloning the button
            const newToggleButton = toggleButton.cloneNode(true);
            toggleButton.parentNode.replaceChild(newToggleButton, toggleButton);

            // Add our custom toggle handler
            newToggleButton.addEventListener('click', function (e) {
                e.preventDefault();

                const currentSize = html.getAttribute('data-sidenav-size') || 'default';
                const windowWidth = window.innerWidth;

                console.log('Toggle clicked. Current size:', currentSize, 'Window width:', windowWidth);

                // Handle mobile vs desktop behavior
                if (windowWidth <= 768) {
                    // Mobile behavior - toggle between hidden and visible
                    if (html.classList.contains('sidebar-enable')) {
                        html.classList.remove('sidebar-enable');
                        html.setAttribute('data-sidenav-size', 'full');
                    } else {
                        html.classList.add('sidebar-enable');
                        html.setAttribute('data-sidenav-size', 'default');
                    }
                } else {
                    // Desktop behavior - toggle between default and condensed
                    if (currentSize === 'condensed') {
                        html.setAttribute('data-sidenav-size', 'default');
                    } else {
                        html.setAttribute('data-sidenav-size', 'condensed');
                    }
                }

                console.log('New size:', html.getAttribute('data-sidenav-size'));
            });

            console.log('Sidebar toggle fix applied');
        }

        // Initialize Bootstrap dropdowns
        const dropdowns = document.querySelectorAll('[data-bs-toggle="dropdown"]');
        dropdowns.forEach(function (dropdown) {
            if (typeof bootstrap !== 'undefined' && !bootstrap.Dropdown.getInstance(dropdown)) {
                new bootstrap.Dropdown(dropdown);
            }
        });

        console.log('Dropdowns initialized:', dropdowns.length);

    }, 200);

});