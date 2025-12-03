<?php
/**
 * Get the color class for a category based on its ID
 * This ensures consistent colors across all pages
 */
function getCategoryColorClass($categoryId) {
    // If no category ID is provided, return a default color
    if (!$categoryId) {
        return 'category-1';
    }
    
    // Use modulo to ensure we stay within our color range (1-15)
    $colorIndex = (($categoryId - 1) % 15) + 1;
    return 'category-' . $colorIndex;
} 