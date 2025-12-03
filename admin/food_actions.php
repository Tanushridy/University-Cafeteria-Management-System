<?php
session_start();
require_once '../includes/db_connect.php';

// Check if user is admin
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header('Location: admin.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];

    if ($action == 'add') {
        // Handle file upload
        $image_path = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $upload_dir = '../uploads/foods/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            $filename = time() . '_' . $_FILES['image']['name'];
            $target = $upload_dir . $filename;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
                $image_path = 'uploads/foods/' . $filename;
            }
        }
        
        // Check if we're adding a featured item and need to unfeatured others
        $is_featured = isset($_POST['is_featured']) ? 1 : 0;
        if ($is_featured) {
            // Get current featured count
            $stmt = $pdo->query("SELECT COUNT(*) FROM foods WHERE is_featured = 1");
            $featuredCount = $stmt->fetchColumn();
            
            // If we already have 3 featured items, unfeatured the oldest one
            if ($featuredCount >= 3) {
                $stmt = $pdo->prepare("
                    UPDATE foods 
                    SET is_featured = 0 
                    WHERE is_featured = 1 
                    ORDER BY id ASC 
                    LIMIT 1
                ");
                $stmt->execute();
            }
        }

        // Insert new food
        $stmt = $pdo->prepare("
            INSERT INTO foods (name, category_id, price, description, image_path, is_featured) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $_POST['name'],
            $_POST['category_id'],
            $_POST['price'],
            $_POST['description'],
            $image_path,
            $is_featured
        ]);

        header('Location: manage_foods.php?msg=added');
        exit();
    } 
    elseif ($action == 'update') {
        // Get the food ID
        $id = $_POST['id'];
        
        // Get current food data
        $stmt = $pdo->prepare("SELECT image_path FROM foods WHERE id = ?");
        $stmt->execute([$id]);
        $food = $stmt->fetch();
        
        // Handle file upload for update
        $image_path = $food['image_path']; // Keep current image by default
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $upload_dir = '../uploads/foods/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            $filename = time() . '_' . $_FILES['image']['name'];
            $target = $upload_dir . $filename;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
                $image_path = 'uploads/foods/' . $filename;
            }
        }
        
        // Check featured status
        $is_featured = isset($_POST['is_featured']) ? 1 : 0;
        if ($is_featured) {
            // Check if this item was previously not featured
            $stmt = $pdo->prepare("SELECT is_featured FROM foods WHERE id = ?");
            $stmt->execute([$id]);
            $was_featured = $stmt->fetchColumn();
            
            if (!$was_featured) {
                // Get current featured count
                $stmt = $pdo->query("SELECT COUNT(*) FROM foods WHERE is_featured = 1");
                $featuredCount = $stmt->fetchColumn();
                
                // If we already have 3 featured items, unfeatured the oldest one
                if ($featuredCount >= 3) {
                    $stmt = $pdo->prepare("
                        UPDATE foods 
                        SET is_featured = 0 
                        WHERE id != ? AND is_featured = 1 
                        ORDER BY id ASC 
                        LIMIT 1
                    ");
                    $stmt->execute([$id]);
                }
            }
        }
        
        // Update food
        $stmt = $pdo->prepare("
            UPDATE foods 
            SET name = ?, 
                category_id = ?, 
                price = ?, 
                description = ?,
                is_featured = ?" . 
            ($image_path ? ", image_path = ?" : "") . 
            " WHERE id = ?
        ");
        
        $params = [
            $_POST['name'],
            $_POST['category_id'],
            $_POST['price'],
            $_POST['description'],
            $is_featured
        ];
        
        if ($image_path) {
            $params[] = $image_path;
        }
        
        $params[] = $id;
        $stmt->execute($params);
        
        header('Location: manage_foods.php?msg=updated');
        exit();
    }
    elseif ($action == 'update_featured') {
        // Handle AJAX request for updating featured status
        header('Content-Type: application/json');
        
        $id = filter_var($_POST['id'], FILTER_SANITIZE_NUMBER_INT);
        $is_featured = filter_var($_POST['is_featured'], FILTER_SANITIZE_NUMBER_INT);
        
        if ($is_featured) {
            // Get current featured count
            $stmt = $pdo->query("SELECT COUNT(*) FROM foods WHERE is_featured = 1");
            $featuredCount = $stmt->fetchColumn();
            
            // If we already have 3 featured items, unfeatured the oldest one
            if ($featuredCount >= 3) {
                $stmt = $pdo->prepare("
                    UPDATE foods 
                    SET is_featured = 0 
                    WHERE id != ? AND is_featured = 1 
                    ORDER BY id ASC 
                    LIMIT 1
                ");
                $stmt->execute([$id]);
            }
        }
        
        // Update the featured status
        $stmt = $pdo->prepare("UPDATE foods SET is_featured = ? WHERE id = ?");
        if ($stmt->execute([$is_featured, $id])) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error updating featured status']);
        }
        exit();
    }
}

header('Location: manage_foods.php');
exit();