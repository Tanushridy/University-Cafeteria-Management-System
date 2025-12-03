<?php include 'js_includes.php'; ?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Campus Dining Hub | Welcome</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Use relative path as requested -->
    <link rel="stylesheet" href="assets/css/style.css?v=<?php echo time(); ?>">
    <!-- Conditional page-specific styles -->
    <?php 
    // Add single-page CSS if on single-food.php
    $current_page = basename($_SERVER['PHP_SELF']);
    if ($current_page === 'single-food.php') {
        echo '<link rel="stylesheet" href="assets/css/single-page.css">';
    }
    ?>
</head>
