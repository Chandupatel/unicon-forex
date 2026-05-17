/**
 * Custom fixes for user dropdown and minor enhancements
 * Note: Toggle menu functionality is handled by the main app.js
 */

document.addEventListener('DOMContentLoaded', function () {

    // Fix for user dropdown - ensure Bootstrap dropdown is initialized
    const userDropdown = document.querySelector('.nav-user');
    if (userDropdown && typeof bootstrap !== 'undefined') {
        // Initialize Bootstrap dropdown if not already initialized
        if (!bootstrap.Dropdown.getInstance(userDropdown)) {
            new bootstrap.Dropdown(userDropdown);
        }
    }

    // Debug information
    console.log('Techmin Custom Fixes Loaded');
    console.log('Toggle button:', document.querySelector('.button-toggle-menu'));
    console.log('User dropdown:', document.querySelector('.nav-user'));
    console.log('Bootstrap available:', typeof bootstrap !== 'undefined');
});