<?php
// File: includes/js_includes.php
/**
 * Centralized JavaScript management system
 * This file handles including all JavaScript files with proper caching
 */
// Base paths configuration
$js_base_path = '/assets/js/';
$server_js_path = $_SERVER['DOCUMENT_ROOT'] . $js_base_path;

/**
 * Get cache-busting version parameter for a file
 * @param string $file_path Full server path to the file
 * @return string Version string based on file modification time
 */
if (!function_exists('get_version_param')) {
    function get_version_param($file_path) {
        return file_exists($file_path) ? '?v=' . filemtime($file_path) : '';
    }
}

/**
 * Include a JavaScript file with cache busting
 * @param string $js_file Relative path to the JS file from the js base directory
 */
if (!function_exists('include_js')) {
    function include_js($js_file) {
        global $js_base_path, $server_js_path;
        $full_path = $server_js_path . $js_file;
        $version = get_version_param($full_path);
        
        echo '<script src="' . $js_base_path . $js_file . $version . '"></script>' . PHP_EOL;
    }
}

/**
 * Include the common navigation JavaScript
 * This replaces duplicate code in your index, menu, and about pages
 */
if (!function_exists('include_navigation_js')) {
    function include_navigation_js() {
        include_js('navigation.js');
    }
}

/**
 * Include the review form validation JavaScript
 */
if (!function_exists('include_review_js')) {
    function include_review_js() {
        include_js('review-validation.js');
    }
}

/**
 * Include the cart functionality JavaScript
 */
if (!function_exists('include_cart_js')) {
    function include_cart_js() {
        include_js('cart.js');
    }
}

/**
 * Include all common JavaScript files needed on all pages
 */
if (!function_exists('include_common_js')) {
    function include_common_js() {
        // Include Bootstrap JS
        echo '<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>' . PHP_EOL;
        
        // Include navigation JS by default (this contains the code that was duplicated)
        include_navigation_js();
        
        // Include cart functionality
        include_cart_js();
    }
}

/**
 * Include page-specific JavaScript if it exists
 * This allows you to have page-specific scripts without duplicating common code
 */
if (!function_exists('include_page_specific_js')) {
    function include_page_specific_js() {
        // Get current page name without extension
        $current_page = pathinfo($_SERVER['PHP_SELF'], PATHINFO_FILENAME);
        $js_file = $current_page . '.js';
        
        global $server_js_path;
        $full_path = $server_js_path . $js_file;
        
        if (file_exists($full_path)) {
            include_js($js_file);
        }
        
        // Add specific JS for specific pages
        if ($current_page === 'feedback' || $current_page === 'single-food') {
            include_review_js();
        }
    }
}

/**
 * Include all necessary JavaScript for the current page
 * This is the main function you'll call in your <head> section
 */
if (!function_exists('include_all_js')) {
    function include_all_js() {
        // First include common scripts used across all pages
        include_common_js();
        
        // Then include any page-specific scripts
        include_page_specific_js();
    }
}
?>