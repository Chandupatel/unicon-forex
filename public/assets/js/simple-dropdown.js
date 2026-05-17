/**
 * Simple Dropdown - Direct DOM manipulation
 * This will work regardless of Bootstrap issues
 */

(function () {
    'use strict';

    // Wait for DOM to be ready
    document.addEventListener('DOMContentLoaded', function () {

        // Wait a bit more for everything to load
        setTimeout(function () {

            console.log('Simple dropdown initializing...');

            // Find the dropdown elements
            const userDropdown = document.querySelector('.nav-user');
            const dropdownMenu = document.querySelector('.profile-dropdown');

            console.log('User dropdown found:', userDropdown);
            console.log('Dropdown menu found:', dropdownMenu);

            if (!userDropdown || !dropdownMenu) {
                console.error('Dropdown elements not found!');
                return;
            }

            // Remove any existing event listeners by cloning
            const newUserDropdown = userDropdown.cloneNode(true);
            userDropdown.parentNode.replaceChild(newUserDropdown, userDropdown);

            // Get the new dropdown menu reference
            const newDropdownMenu = document.querySelector('.profile-dropdown');

            // Add click event to the new dropdown
            newUserDropdown.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();

                console.log('Dropdown clicked!');

                // Toggle dropdown visibility
                if (newDropdownMenu.classList.contains('show')) {
                    // Hide dropdown
                    newDropdownMenu.classList.remove('show');
                    newDropdownMenu.style.display = 'none';
                    newUserDropdown.setAttribute('aria-expanded', 'false');
                    console.log('Dropdown hidden');
                } else {
                    // Show dropdown
                    newDropdownMenu.classList.add('show');
                    newDropdownMenu.style.display = 'block';
                    newUserDropdown.setAttribute('aria-expanded', 'true');
                    console.log('Dropdown shown');
                }
            });

            // Close dropdown when clicking outside
            document.addEventListener('click', function (e) {
                if (!newUserDropdown.contains(e.target) && !newDropdownMenu.contains(e.target)) {
                    newDropdownMenu.classList.remove('show');
                    newDropdownMenu.style.display = 'none';
                    newUserDropdown.setAttribute('aria-expanded', 'false');
                    console.log('Dropdown closed by outside click');
                }
            });

            // Close dropdown on Escape key
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    newDropdownMenu.classList.remove('show');
                    newDropdownMenu.style.display = 'none';
                    newUserDropdown.setAttribute('aria-expanded', 'false');
                    console.log('Dropdown closed by Escape key');
                }
            });

            console.log('Simple dropdown setup complete');

        }, 1500); // Wait 1.5 seconds

    });

    // Global test function
    window.forceShowDropdown = function () {
        const dropdownMenu = document.querySelector('.profile-dropdown');
        if (dropdownMenu) {
            dropdownMenu.classList.add('show');
            dropdownMenu.style.display = 'block';
            console.log('Dropdown forced to show');
        }
    };

    window.forceHideDropdown = function () {
        const dropdownMenu = document.querySelector('.profile-dropdown');
        if (dropdownMenu) {
            dropdownMenu.classList.remove('show');
            dropdownMenu.style.display = 'none';
            console.log('Dropdown forced to hide');
        }
    };

})();