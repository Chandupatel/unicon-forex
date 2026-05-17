/**
 * Force Sidebar Toggle - Direct implementation
 * This will definitely work by directly manipulating the DOM
 */

document.addEventListener('DOMContentLoaded', function () {

    // Wait for everything to load
    setTimeout(function () {

        const toggleButton = document.querySelector('.button-toggle-menu');
        const html = document.documentElement;

        if (!toggleButton) {
            console.error('Toggle button not found!');
            return;
        }

        console.log('Force toggle initialized');
        console.log('Current data-sidenav-size:', html.getAttribute('data-sidenav-size'));

        // Remove ALL existing event listeners by replacing the button
        const newButton = toggleButton.cloneNode(true);
        toggleButton.parentNode.replaceChild(newButton, toggleButton);

        // Add our event listener
        newButton.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();

            // Check if we're on mobile (screen width <= 768px)
            const isMobile = window.innerWidth <= 768;

            if (isMobile) {
                // Mobile behavior: toggle sidebar-enable class
                const isOpen = html.classList.contains('sidebar-enable');
                console.log('Mobile toggle clicked! Sidebar open:', isOpen);

                if (isOpen) {
                    html.classList.remove('sidebar-enable');
                    console.log('Mobile sidebar CLOSED');
                } else {
                    html.classList.add('sidebar-enable');
                    console.log('Mobile sidebar OPENED');
                }
            } else {
                // Desktop behavior: toggle data-sidenav-size
                const currentSize = html.getAttribute('data-sidenav-size');
                console.log('Desktop toggle clicked! Current size:', currentSize);

                if (currentSize === 'condensed') {
                    html.setAttribute('data-sidenav-size', 'default');
                    console.log('Desktop switched to DEFAULT');
                } else {
                    html.setAttribute('data-sidenav-size', 'condensed');
                    console.log('Desktop switched to CONDENSED');
                }
            }

            // Force a reflow to ensure CSS changes apply
            html.offsetHeight;
        });

        // Add backdrop click handler for mobile
        document.addEventListener('click', function (e) {
            const isMobile = window.innerWidth <= 768;
            const isOpen = html.classList.contains('sidebar-enable');

            if (isMobile && isOpen) {
                const sidebar = document.querySelector('.leftside-menu');
                const toggleButton = document.querySelector('.button-toggle-menu');

                // Check if click is outside sidebar and not on toggle button
                if (!sidebar.contains(e.target) && !toggleButton.contains(e.target)) {
                    html.classList.remove('sidebar-enable');
                    console.log('Mobile sidebar closed by backdrop click');
                }
            }
        });

        // Handle window resize to ensure proper behavior
        window.addEventListener('resize', function () {
            const isMobile = window.innerWidth <= 768;

            if (!isMobile) {
                // Remove mobile sidebar-enable class when switching to desktop
                html.classList.remove('sidebar-enable');
            }
        });

        // Initialize Bootstrap dropdowns
        if (typeof bootstrap !== 'undefined') {
            const dropdowns = document.querySelectorAll('[data-bs-toggle="dropdown"]');
            dropdowns.forEach(function (dropdown) {
                if (!bootstrap.Dropdown.getInstance(dropdown)) {
                    new bootstrap.Dropdown(dropdown);
                }
            });
            console.log('Dropdowns initialized:', dropdowns.length);
        }

    }, 500); // Longer delay to ensure everything is loaded

});