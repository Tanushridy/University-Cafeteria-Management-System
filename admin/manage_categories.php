<?php
session_start();
require_once '../includes/db_connect.php';
require_once 'includes/category_colors.php';

// Check if user is admin
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header('Location: admin.php');
    exit();
}

// Handle category deletion
if (isset($_GET['delete'])) {
    $id = filter_var($_GET['delete'], FILTER_SANITIZE_NUMBER_INT);
    $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
    $stmt->execute([$id]);
    header('Location: manage_categories.php?msg=deleted');
    exit();
}

// Fetch all categories
$stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
$categories = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Categories - Admin Panel</title>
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
                <h1 class="h2"><i class="fas fa-tags me-2"></i>Manage Categories</h1>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                    <i class="fas fa-plus me-2"></i> Add New Category
                </button>
            </div>

            <?php if (isset($_GET['msg'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    <?php 
                    switch($_GET['msg']) {
                        case 'added': echo 'Category added successfully!'; break;
                        case 'updated': echo 'Category updated successfully!'; break;
                        case 'deleted': echo 'Category deleted successfully!'; break;
                    }
                    ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <?php 
                    switch($_GET['error']) {
                        case 'empty_name': echo 'Category name cannot be empty!'; break;
                        case 'empty_fields': echo 'Please fill in all required fields!'; break;
                        case 'duplicate_name': echo 'A category with this name already exists!'; break;
                        case 'add_failed': echo 'Failed to add category. Please try again.'; break;
                        case 'update_failed': echo 'Failed to update category. Please try again.'; break;
                        case 'invalid_action': echo 'Invalid action requested.'; break;
                        default: echo 'An error occurred. Please try again.';
                    }
                    ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="card">
                <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                                    <th width="40%">Category Name</th>
                                    <th width="40%">Slug</th>
                                    <th width="20%">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                                <?php foreach ($categories as $index => $category): ?>
                                <tr>
                                    <td>
                                        <span class="badge category-badge <?php echo getCategoryColorClass($category['id']); ?> me-2">
                                            <i class="fas fa-tag"></i>
                                        </span>
                                        <?php echo htmlspecialchars($category['name']); ?>
                                    </td>
                                    <td><code><?php echo htmlspecialchars($category['slug']); ?></code></td>
                                    <td>
                                        <div class="btn-group">
                                            <button class="btn btn-sm btn-outline-primary edit-category" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#editCategoryModal"
                                                    data-id="<?php echo $category['id']; ?>"
                                                    data-name="<?php echo htmlspecialchars($category['name']); ?>"
                                                    data-slug="<?php echo htmlspecialchars($category['slug']); ?>">
                                                <i class="fas fa-edit"></i> Edit
                                </button>
                                <a href="?delete=<?php echo $category['id']; ?>" 
                                               class="btn btn-sm btn-outline-danger"
                                   onclick="return confirm('Are you sure? This will also delete all foods in this category.')">
                                                <i class="fas fa-trash"></i> Delete
                                </a>
                                        </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                                
                                <?php if (empty($categories)): ?>
                                <tr>
                                    <td colspan="3" class="text-center py-4">
                                        <div class="text-muted">
                                            <i class="fas fa-info-circle mb-3" style="font-size: 2rem;"></i>
                                            <p>No categories found. Click "Add New Category" to create one.</p>
                                        </div>
                                    </td>
                                </tr>
                                <?php endif; ?>
                    </tbody>
                </table>
                    </div>
                </div>
            </div>
            
            <div class="mt-4 text-muted small">
                <p><i class="fas fa-info-circle me-1"></i> Categories are used to organize food items in your menu.</p>
            </div>
        </main>
    </div>
</div>

<!-- Add Category Modal -->
<div class="modal fade" id="addCategoryModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-plus-circle me-2"></i>Add New Category</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="category_actions.php" method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="name" class="form-label">Category Name</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-tag"></i></span>
                            <input type="text" class="form-control" id="name" name="name" required 
                                   placeholder="Enter category name">
                        </div>
                        <div class="form-text">The name will be displayed to customers on the menu.</div>
                    </div>
                    <div class="mb-3">
                        <label for="slug" class="form-label">Slug (Optional)</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-link"></i></span>
                            <input type="text" class="form-control" id="slug" name="slug" 
                                   placeholder="auto-generated-slug">
                        </div>
                        <div class="form-text">Leave empty to auto-generate from name.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i> Cancel
                    </button>
                    <button type="submit" name="action" value="add" class="btn btn-primary">
                        <i class="fas fa-plus me-1"></i> Add Category
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Category Modal -->
<div class="modal fade" id="editCategoryModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Category</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="category_actions.php" method="POST">
                <div class="modal-body">
                    <input type="hidden" id="edit_id" name="id">
                    <div class="mb-3">
                        <label for="edit_name" class="form-label">Category Name</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-tag"></i></span>
                            <input type="text" class="form-control" id="edit_name" name="name" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="edit_slug" class="form-label">Slug</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-link"></i></span>
                            <input type="text" class="form-control" id="edit_slug" name="slug">
                        </div>
                        <div class="form-text">Leave empty to auto-generate from name.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i> Cancel
                    </button>
                    <button type="submit" name="action" value="update" class="btn btn-success">
                        <i class="fas fa-save me-1"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Handle edit category button clicks
    const editButtons = document.querySelectorAll('.edit-category');
    editButtons.forEach(button => {
        button.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            const name = this.getAttribute('data-name');
            const slug = this.getAttribute('data-slug');
            
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_name').value = name;
            document.getElementById('edit_slug').value = slug;
        });
    });
    
    // Auto-hide alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            const closeButton = alert.querySelector('.btn-close');
            if (closeButton) {
                closeButton.click();
            }
        }, 5000);
    });
    
    // Generate slug from name in add form
    const nameInput = document.getElementById('name');
    const slugInput = document.getElementById('slug');
    
    if (nameInput && slugInput) {
        nameInput.addEventListener('input', function() {
            if (!slugInput.value) { // Only auto-generate if slug is empty
                slugInput.value = this.value
                    .toLowerCase()
                    .replace(/[^a-z0-9]+/g, '-')
                    .replace(/(^-|-$)/g, '');
            }
        });
    }
    
    // Generate slug from name in edit form
    const editNameInput = document.getElementById('edit_name');
    const editSlugInput = document.getElementById('edit_slug');
    
    if (editNameInput && editSlugInput) {
        editNameInput.addEventListener('input', function() {
            if (!editSlugInput.value) { // Only auto-generate if slug is empty
                editSlugInput.value = this.value
                    .toLowerCase()
                    .replace(/[^a-z0-9]+/g, '-')
                    .replace(/(^-|-$)/g, '');
            }
        });
    }

    // Form validation
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const nameInput = this.querySelector('input[name="name"]');
            if (nameInput && !nameInput.value.trim()) {
                e.preventDefault();
                alert('Please enter a category name');
                nameInput.focus();
            }
        });
    });
});
</script>
</body>
</html>