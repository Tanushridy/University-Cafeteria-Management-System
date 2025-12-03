document.addEventListener('DOMContentLoaded', function() {
    // Image preview functionality
    const imageInput = document.getElementById('image');
    const imagePreview = document.getElementById('imagePreview');
    
    if (imageInput && imagePreview) {
        imageInput.addEventListener('change', function() {
            const file = this.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    imagePreview.src = e.target.result;
                    imagePreview.style.display = 'block';
                }
                reader.readAsDataURL(file);
            }
        });
    }

    // Delete confirmation
    const deleteButtons = document.querySelectorAll('.delete-item');
    deleteButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            if (!confirm('Are you sure you want to delete this item?')) {
                e.preventDefault();
            }
        });
    });

    // Close mobile menu when clicking outside
    document.addEventListener('click', function(e) {
        const sidebar = document.getElementById('sidebarMenu');
        const toggle = document.querySelector('.navbar-toggler');
        
        if (window.innerWidth < 768) {
            if (!sidebar.contains(e.target) && !toggle.contains(e.target)) {
                if (sidebar.classList.contains('show')) {
                    sidebar.classList.remove('show');
                }
            }
        }
    });

    // Close mobile menu when selecting a menu item
    const menuItems = document.querySelectorAll('.sidebar .nav-link');
    menuItems.forEach(item => {
        item.addEventListener('click', () => {
            if (window.innerWidth < 768) {
                const sidebar = document.getElementById('sidebarMenu');
                if (sidebar.classList.contains('show')) {
                    sidebar.classList.remove('show');
                }
            }
        });
    });

    // Handle edit food modal
    const editButtons = document.querySelectorAll('.edit-food');
    editButtons.forEach(button => {
        button.addEventListener('click', function() {
            const description = this.getAttribute('data-description');
            document.querySelector('#editFoodModal textarea[name="description"]').value = description;
        });
    });

    // Check for new orders and update notification badge
    function checkNewOrders() {
        fetch('get_new_orders_count.php')
            .then(response => response.json())
            .then(data => {
                const orderNavItem = document.querySelector('.nav-link[href="manage_orders.php"]');
                
                // Remove existing badge if any
                const existingBadge = orderNavItem.querySelector('.badge');
                if (existingBadge) {
                    existingBadge.remove();
                }
                
                // Add new badge if there are new orders
                if (data.count > 0) {
                    const badge = document.createElement('span');
                    badge.className = 'badge bg-danger rounded-pill ms-1';
                    badge.textContent = data.count;
                    orderNavItem.appendChild(badge);
                }
            })
            .catch(error => console.error('Error checking for new orders:', error));
    }

    // Check for new orders immediately
    checkNewOrders();
    
    // Then check every 60 seconds
    setInterval(checkNewOrders, 60000);

    // Handle featured toggle
const featuredToggles = document.querySelectorAll('.toggle-featured');
featuredToggles.forEach(toggle => {
    toggle.addEventListener('change', function() {
        const foodId = this.getAttribute('data-id');
        const isFeatured = this.checked ? 1 : 0;
        const toggleElement = this;
        
        // Update label immediately for better user feedback
        const label = toggleElement.nextElementSibling;
        if (label && label.tagName === 'LABEL') {
            label.textContent = isFeatured ? 'Yes' : 'No';
        }
        
        // Disable the toggle while processing
        toggleElement.disabled = true;
        
        // Create form data
        const formData = new FormData();
        formData.append('food_id', foodId);
        formData.append('featured', isFeatured);
        
        // Send AJAX request
        fetch('update_featured_status.php', {
            method: 'POST',
            body: formData
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            // Re-enable the toggle
            toggleElement.disabled = false;
            
            if (data.success) {
                // Show success notification
                showNotification('success', data.message);
                
                // Force a refresh of featured items display
                if (window.updateFeaturedItemsDisplay) {
                    updateFeaturedItemsDisplay();
                }
            } else {
                // Show error notification and revert the toggle and label
                showNotification('danger', data.message || 'Failed to update featured status');
                toggleElement.checked = !toggleElement.checked;
                
                // Update label back to original value
                if (label && label.tagName === 'LABEL') {
                    label.textContent = toggleElement.checked ? 'Yes' : 'No';
                }
            }
        })
        .catch(error => {
            // Re-enable the toggle
            toggleElement.disabled = false;
            
            console.error('Error updating featured status:', error);
            showNotification('danger', 'Error updating featured status: ' + error.message);
            toggleElement.checked = !toggleElement.checked; // Revert the toggle on error
            
            // Update label back to original value
            if (label && label.tagName === 'LABEL') {
                label.textContent = toggleElement.checked ? 'Yes' : 'No';
            }
        });
    });
});
    
    // Show notification function
    function showNotification(type, message) {
        const notificationContainer = document.getElementById('notification-container');
        if (!notificationContainer) {
            const container = document.createElement('div');
            container.id = 'notification-container';
            container.className = 'position-fixed top-0 end-0 p-3';
            container.style.zIndex = '1050';
            document.body.appendChild(container);
        }
        
        const toast = document.createElement('div');
        toast.className = `toast align-items-center text-white bg-${type} border-0`;
        toast.setAttribute('role', 'alert');
        toast.setAttribute('aria-live', 'assertive');
        toast.setAttribute('aria-atomic', 'true');
        
        toast.innerHTML = `
            <div class="d-flex">
                <div class="toast-body">
                    ${message}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        `;
        
        document.getElementById('notification-container').appendChild(toast);
        const bsToast = new bootstrap.Toast(toast);
        bsToast.show();
        
        // Remove toast from DOM after it's hidden
        toast.addEventListener('hidden.bs.toast', function () {
            this.remove();
        });
    }
});