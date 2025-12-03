<?php
session_start();
require_once '../includes/db_connect.php';
require_once 'includes/category_colors.php';

// Check if user is admin
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header('Location: admin.php');
    exit();
}

// Handle food deletion
if (isset($_GET['delete'])) {
    $id = filter_var($_GET['delete'], FILTER_SANITIZE_NUMBER_INT);
    $stmt = $pdo->prepare("DELETE FROM foods WHERE id = ?");
    $stmt->execute([$id]);
    header('Location: manage_foods.php?msg=deleted');
    exit();
}

// Fetch all foods
$stmt = $pdo->query("
    SELECT f.*, c.name as category_name 
    FROM foods f 
    LEFT JOIN categories c ON f.category_id = c.id 
    ORDER BY f.category_id, f.name
");
$foods = $stmt->fetchAll();

// Fetch categories for the add/edit form
$stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
$categories = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Foods - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/admin.css">
</head>
<body>

<nav class="navbar navbar-light bg-light d-md-none fixed-top">
    <div class="container-fluid">
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <!-- <span class="navbar-brand">Admin Panel</span> -->
    </div>
</nav>

<div class="container-fluid">
    <div class="row">
        <?php include 'includes/sidebar.php'; ?>

        <main class="col-md-9 col-lg-10 ms-sm-auto px-md-4 main-content fade-in">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-4 border-bottom">
                <h1 class="h2">Manage Foods</h1>
                <button class="btn btn-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#addFoodModal">
                    <i class="fas fa-plus me-1"></i> Add New Food
                </button>
            </div>

            <?php if (isset($_GET['msg'])): ?>
                <div class="alert alert-success shadow-sm">
                    <?php 
                    switch($_GET['msg']) {
                        case 'added': echo '<i class="fas fa-check-circle me-2"></i>Food item added successfully!'; break;
                        case 'updated': echo '<i class="fas fa-check-circle me-2"></i>Food item updated successfully!'; break;
                        case 'deleted': echo '<i class="fas fa-check-circle me-2"></i>Food item deleted successfully!'; break;
                    }
                    ?>
                </div>
            <?php endif; ?>

            <div class="card shadow-sm">
                <div class="card-body p-0">
            <div class="table-responsive">
                        <table class="table table-striped table-hover mb-0">
                            <thead class="table-info">
                        <tr>
                            <th>Image</th>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Description</th>
                            <th>Price</th>
                                    <th>Featured</th>
                                    <th width="120">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($foods as $food): ?>
                        <tr>
                            <td>
                                        <img src="<?php echo !empty($food['image_path']) ? '../' . $food['image_path'] : '../assets/img/default-food.jpg'; ?>" 
                                     alt="<?php echo htmlspecialchars($food['name']); ?>" 
                                             class="food-image shadow-sm">
                                    </td>
                                    <td><strong><?php echo htmlspecialchars($food['name']); ?></strong></td>
                                    <td>
                                        <?php 
                                            $colorClass = getCategoryColorClass($food['category_id']);
                                        ?>
                                        <span class="badge category-badge <?php echo $colorClass; ?>">
                                            <?php echo htmlspecialchars($food['category_name']); ?>
                                        </span>
                            </td>
                            <td>
                                <?php 
                                    $description = htmlspecialchars($food['description']);
                                    echo strlen($description) > 100 ? 
                                        substr($description, 0, 100) . '...' : 
                                        $description; 
                                ?>
                            </td>
                                    <td><span class="fw-bold text-success"><?php echo number_format($food['price'], 2); ?></span></td>
                                    <td>
                                        <div class="form-check form-switch">
                                            <input class="form-check-input toggle-featured" type="checkbox" 
                                                   data-id="<?php echo $food['id']; ?>" 
                                                   id="featured-toggle-<?php echo $food['id']; ?>"
                                                   <?php echo $food['is_featured'] ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="featured-toggle-<?php echo $food['id']; ?>">
                                                <?php echo $food['is_featured'] ? 'Yes' : 'No'; ?>
                                            </label>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="btn-group">
                                            <button class="btn btn-sm btn-outline-primary edit-food" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#editFoodModal"
                                        data-id="<?php echo $food['id']; ?>"
                                                    data-name="<?php echo htmlspecialchars($food['name']); ?>"
                                                    data-category="<?php echo $food['category_id']; ?>"
                                                    data-price="<?php echo $food['price']; ?>"
                                                    data-description="<?php echo htmlspecialchars($food['description']); ?>"
                                                    data-image="<?php echo htmlspecialchars($food['image_path']); ?>"
                                                    data-featured="<?php echo $food['is_featured'] ? '1' : '0'; ?>">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <a href="?delete=<?php echo $food['id']; ?>" 
                                               class="btn btn-sm btn-outline-danger"
                                   onclick="return confirm('Are you sure you want to delete this item?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                                        </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                                <?php if (empty($foods)): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-4">
                                        <p class="text-muted mb-0">No food items found. Add your first food item!</p>
                                    </td>
                                </tr>
                                <?php endif; ?>
                    </tbody>
                </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Add Food Modal -->
<div class="modal fade" id="addFoodModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-plus-circle me-2"></i>Add New Food</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="food_actions.php" method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                    <div class="mb-3">
                        <label for="name" class="form-label">Name</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="category_id" class="form-label">Category</label>
                        <select class="form-select" id="category_id" name="category_id" required>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>">
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                                <label for="price" class="form-label">Price</label>
                        <input type="number" step="0.01" class="form-control" id="price" name="price" required>
                    </div>
                            <div class="mb-3 form-check">
                                <input type="checkbox" class="form-check-input" id="is_featured" name="is_featured" value="1">
                                <label class="form-check-label" for="is_featured">Featured Item</label>
                                <small class="form-text text-muted d-block">Featured items appear on the homepage</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                                <textarea class="form-control" id="description" name="description" rows="5"></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="image" class="form-label">Image</label>
                        <input type="file" class="form-control" id="image" name="image" accept="image/*">
                                <!-- <div class="form-text">Recommended size: 400x300 pixels</div> -->
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" name="action" value="add" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i> Add Food
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Food Modal -->
<div class="modal fade" id="editFoodModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Food</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="food_actions.php" method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_name" class="form-label">Name</label>
                                <input type="text" class="form-control" id="edit_name" name="name" required>
                            </div>
                            <div class="mb-3">
                                <label for="edit_category_id" class="form-label">Category</label>
                                <select class="form-select" id="edit_category_id" name="category_id" required>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?php echo $category['id']; ?>">
                                            <?php echo htmlspecialchars($category['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="edit_price" class="form-label">Price</label>
                                <input type="number" step="0.01" class="form-control" id="edit_price" name="price" required>
                            </div>
                            <div class="mb-3 form-check">
                                <input type="checkbox" class="form-check-input" id="edit_is_featured" name="is_featured" value="1">
                                <label class="form-check-label" for="edit_is_featured">Featured Item</label>
                                <small class="form-text text-muted d-block">Featured items appear on the homepage</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_description" class="form-label">Description</label>
                                <textarea class="form-control" id="edit_description" name="description" rows="5"></textarea>
                            </div>
                            <div class="mb-3">
                                <label for="edit_image" class="form-label">Image</label>
                                <input type="file" class="form-control" id="edit_image" name="image" accept="image/*">
                                <div class="form-text">Leave empty to keep current image</div>
                                <div id="current_image_container" class="mt-2 text-center">
                                    <p class="mb-1">Current Image:</p>
                                    <img id="current_image" src="" alt="Current Food Image" class="img-thumbnail" style="max-height: 100px;">
                                </div>
                            </div>
                        </div>
                    </div>
                    <input type="hidden" id="edit_id" name="id">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" name="action" value="update" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i> Update Food
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Handle edit food button clicks
    const editButtons = document.querySelectorAll('.edit-food');
    editButtons.forEach(button => {
        button.addEventListener('click', function() {
            // Get data attributes
            const id = this.getAttribute('data-id');
            const name = this.getAttribute('data-name');
            const category = this.getAttribute('data-category');
            const price = this.getAttribute('data-price');
            const description = this.getAttribute('data-description');
            const image = this.getAttribute('data-image');
            const isFeatured = this.getAttribute('data-featured') === '1';
            
            // Populate form fields
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_name').value = name;
            document.getElementById('edit_category_id').value = category;
            document.getElementById('edit_price').value = price;
            document.getElementById('edit_description').value = description;
            document.getElementById('edit_is_featured').checked = isFeatured;
            
            // Handle image display
            const currentImage = document.getElementById('current_image');
            const imageContainer = document.getElementById('current_image_container');
            
            if (image && image !== 'null' && image !== '') {
                currentImage.src = image;
                imageContainer.style.display = 'block';
            } else {
                currentImage.src = '../assets/img/default-food.jpg';
                imageContainer.style.display = 'block';
            }
        });
    });

    // Handle featured toggle switches
    const toggleSwitches = document.querySelectorAll('.toggle-featured');
    toggleSwitches.forEach(toggle => {
        toggle.addEventListener('change', function() {
            const foodId = this.getAttribute('data-id');
            const isFeatured = this.checked ? 1 : 0;
            
            // Send AJAX request to update featured status
            fetch('food_actions.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=update_featured&id=${foodId}&is_featured=${isFeatured}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update the label text
                    const label = this.nextElementSibling;
                    if (label && label.tagName === 'LABEL') {
                        label.textContent = isFeatured ? 'Yes' : 'No';
                    }
                } else {
                    // If there was an error, revert the toggle
                    this.checked = !this.checked;
                    alert(data.message || 'Error updating featured status');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                // Revert the toggle on error
                this.checked = !this.checked;
                alert('Error updating featured status');
            });
        });
    });
});
</script>
</body>
</html>