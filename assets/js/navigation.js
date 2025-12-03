// File: assets/js/navigation.js
// This file maintains the black background color for the navbar

document.addEventListener('DOMContentLoaded', function() {
    // Ensure navbar is always black
    const navbar = document.querySelector('.navbar');
    if (navbar) {
        navbar.style.backgroundColor = '#000000';
        // Force a repaint to ensure styles are applied
        void navbar.offsetHeight;
    }
});