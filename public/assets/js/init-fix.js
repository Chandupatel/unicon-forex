/**
 * Simple initialization fix for Techmin theme
 */

document.addEventListener('DOMContentLoaded', function () {
    // Small delay to ensure all other scripts are loaded
    setTimeout(function () {

        // Initialize Bootstrap dropdowns manually if needed
        const dropdowns = document.querySelectorAll('[data-bs-toggle="dropdown"]');
        dropdowns.forEach(function (dropdown) {
            if (typeof bootstrap !== 'undefined' && !bootstrap.Dropdown.getInstance(dropdown)) {
                new bootstrap.Dropdown(dropdown);
            }
        });

        // Debug information
        console.log('Techmin Init Fix Applied');
        console.log('Found dropdowns:', dropdowns.length);
        console.log('Toggle button exists:', !!document.querySelector('.button-toggle-menu'));

    }, 100);
});