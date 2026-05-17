/**
 * Direct Dropdown Fix - Forces dropdown to work
 * This will work even if Bootstrap isn't properly loaded
 */

document.addEventListener('DOMContentLoaded', function () {

    setTimeout(function () {

        console.log('Direct dropdown fix starting...');

        // Find the user dropdown
        const userDropdown = document.querySelector('.nav-user');
        const dropdownMenu = document.querySelector('.dropdown-menu');

        if (!userDropdown) {
            console.error('User dropdown not found!');
            return;
        }

        if (!dropdownMenu) {
            console.error('Dropdown menu not found!');
            return;
        }

        console.log('User dropdown found:', userDropdown);
        console.log('Dropdown menu found:', dropdownMenu);

        // Check if Bootstrap is available
        if (typeof bootstrap !== 'undefined') {
            console.log('Bootstrap is available, trying Bootstrap method...');

            try {
                // Try Bootstrap method first
                const existingInstance = bootstrap.Dropdown.getInstance(userDropdown);
                if (existingInstance) {
                    existingInstance.dispose();
                }

                const dropdownInstance = new bootstrap.Dropdown(userDropdown);
                console.log('Bootstrap dropdown initialized successfully');

                // Test the dropdown
                userDropdown.addEventListener('click', function (e) {
                    console.log('Bootstrap dropdown clicked');
                });

            } catch (error) {
                console.error('Bootstrap dropdown failed:', error);
                // Fall back to manual method
                setupManualDropdown();
            }
        } else {
            console.log('Bootstrap not available, using manual method...');
            setupManualDropdown();
        }

        function setupManualDropdown() {
            console.log('Setting up manual dropdown...');

            // Remove existing click handlers
            const newDropdown = userDropdown.cloneNode(true);
            userDropdown.parentNode.replaceChild(newDropdown, userDropdown);

            // Get references to new elements
            const newUserDropdown = document.querySelector('.nav-user');
            const newDropdownMenu = document.querySelector('.dropdown-menu');

            // Add manual click handler
            newUserDropdown.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();

                console.log('Manual dropdown clicked');

                // Toggle the dropdown menu
                if (newDropdownMenu.style.display === 'block') {
                    newDropdownMenu.style.display = 'none';
                    newDropdownMenu.classList.remove('show');
                    newUserDropdown.setAttribute('aria-expanded', 'false');
                    console.log('Dropdown closed');
                } else {
                    newDropdownMenu.style.display = 'block';
                    newDropdownMenu.classList.add('show');
                    newUserDropdown.setAttribute('aria-expanded', 'true');
                    console.log('Dropdown opened');
                }
            });

            // Close dropdown when clicking outside
            document.addEventListener('click', function (e) {
                if (!newUserDropdown.contains(e.target) && !newDropdownMenu.contains(e.target)) {
                    newDropdownMenu.style.display = 'none';
                    newDropdownMenu.classList.remove('show');
                    newUserDropdown.setAttribute('aria-expanded', 'false');
                    console.log('Dropdown closed by outside click');
                }
            });

            // Close dropdown when pressing Escape
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    newDropdownMenu.style.display = 'none';
                    newDropdownMenu.classList.remove('show');
                    newUserDropdown.setAttribute('aria-expanded', 'false');
                    console.log('Dropdown closed by Escape key');
                }
            });

            console.log('Manual dropdown setup complete');
        }

    }, 1000); // Wait 1 second for everything to load

});

// Global test function
window.testDropdownManually = function () {
    console.log('Testing dropdown manually...');

    const userDropdown = document.querySelector('.nav-user');
    const dropdownMenu = document.querySelector('.dropdown-menu');

    if (userDropdown && dropdownMenu) {
        // Force show the dropdown
        dropdownMenu.style.display = 'block';
        dropdownMenu.classList.add('show');
        userDropdown.setAttribute('aria-expanded', 'true');

        console.log('Dropdown forced to show');

        // Hide it after 3 seconds
        setTimeout(function () {
            dropdownMenu.style.display = 'none';
            dropdownMenu.classList.remove('show');
            userDropdown.setAttribute('aria-expanded', 'false');
            console.log('Dropdown auto-hidden');
        }, 3000);
    } else {
        console.error('Dropdown elements not found for manual test');
    }
};