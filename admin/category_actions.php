<?php
session_start();
require_once '../includes/db_connect.php';

// Check if user is admin
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header('Location: admin.php');
    exit();
}

// Function to generate slug from name
function generateSlug($name) {
    return strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'add':
            $name = trim($_POST['name']);
            $slug = !empty($_POST['slug']) ? trim($_POST['slug']) : generateSlug($name);
            
            // Validate input
            if (empty($name)) {
                header('Location: manage_categories.php?error=empty_name');
                exit();
            }
            
            // Check if category name already exists
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM categories WHERE name = ?");
            $stmt->execute([$name]);
            if ($stmt->fetchColumn() > 0) {
                header('Location: manage_categories.php?error=duplicate_name');
                exit();
            }
            
            // Insert new category
            $stmt = $pdo->prepare("INSERT INTO categories (name, slug) VALUES (?, ?)");
            if ($stmt->execute([$name, $slug])) {
                header('Location: manage_categories.php?msg=added');
            } else {
                header('Location: manage_categories.php?error=add_failed');
            }
            break;
            
        case 'update':
            $id = filter_var($_POST['id'], FILTER_SANITIZE_NUMBER_INT);
            $name = trim($_POST['name']);
            $slug = !empty($_POST['slug']) ? trim($_POST['slug']) : generateSlug($name);
            
            // Validate input
            if (empty($name) || empty($id)) {
                header('Location: manage_categories.php?error=empty_fields');
                exit();
            }
            
            // Check if category name already exists (excluding current category)
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM categories WHERE name = ? AND id != ?");
            $stmt->execute([$name, $id]);
            if ($stmt->fetchColumn() > 0) {
                header('Location: manage_categories.php?error=duplicate_name');
                exit();
            }
            
            // Update category
            $stmt = $pdo->prepare("UPDATE categories SET name = ?, slug = ? WHERE id = ?");
            if ($stmt->execute([$name, $slug, $id])) {
                header('Location: manage_categories.php?msg=updated');
            } else {
                header('Location: manage_categories.php?error=update_failed');
            }
            break;
            
        default:
            header('Location: manage_categories.php?error=invalid_action');
            break;
    }
} else {
    header('Location: manage_categories.php');
}