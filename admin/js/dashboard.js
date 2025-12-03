// Dashboard Actions Handler
document.addEventListener('DOMContentLoaded', function() {
    // Initialize dashboard
    loadDashboardStats();
    loadRecentOrders();
    loadPopularItems();

    // Set up refresh interval (every 5 minutes)
    setInterval(loadDashboardStats, 300000);
    setInterval(loadRecentOrders, 300000);
});

// Load Dashboard Statistics
function loadDashboardStats() {
    fetch('dashboard_actions.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            action: 'get_dashboard_stats'
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update dashboard stats
            document.getElementById('today-orders').textContent = data.data.today_orders;
            document.getElementById('today-revenue').textContent = '$' + parseFloat(data.data.today_revenue).toFixed(2);
            document.getElementById('pending-orders').textContent = data.data.pending_orders;
            document.getElementById('total-users').textContent = data.data.total_users;
        } else {
            showNotification('error', data.message);
        }
    })
    .catch(error => {
        showNotification('error', 'Failed to load dashboard statistics');
    });
}

// Load Recent Orders
function loadRecentOrders() {
    fetch('dashboard_actions.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            action: 'get_recent_orders'
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const ordersTable = document.getElementById('recent-orders-table');
            const tbody = ordersTable.querySelector('tbody');
            tbody.innerHTML = '';

            data.data.forEach(order => {
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td>#${order.id}</td>
                    <td>${order.full_name}</td>
                    <td>$${parseFloat(order.total_amount).toFixed(2)}</td>
                    <td>
                        <select class="form-select form-select-sm status-select" 
                                data-order-id="${order.id}" 
                                onchange="updateOrderStatus(${order.id}, this.value)">
                            <option value="pending" ${order.status === 'pending' ? 'selected' : ''}>Pending</option>
                            <option value="processing" ${order.status === 'processing' ? 'selected' : ''}>Processing</option>
                            <option value="completed" ${order.status === 'completed' ? 'selected' : ''}>Completed</option>
                            <option value="cancelled" ${order.status === 'cancelled' ? 'selected' : ''}>Cancelled</option>
                        </select>
                    </td>
                    <td>${new Date(order.order_date).toLocaleString()}</td>
                `;
                tbody.appendChild(row);
            });
        } else {
            showNotification('error', data.message);
        }
    })
    .catch(error => {
        showNotification('error', 'Failed to load recent orders');
    });
}

// Load Popular Items
function loadPopularItems() {
    fetch('dashboard_actions.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            action: 'get_popular_items'
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const itemsList = document.getElementById('popular-items-list');
            itemsList.innerHTML = '';

            data.data.forEach(item => {
                const li = document.createElement('li');
                li.className = 'list-group-item d-flex justify-content-between align-items-center';
                li.innerHTML = `
                    ${item.name}
                    <div>
                        <span class="badge bg-primary rounded-pill me-2">Orders: ${item.order_count}</span>
                        <div class="form-check form-switch d-inline">
                            <input class="form-check-input" type="checkbox" 
                                   ${item.is_featured ? 'checked' : ''}
                                   onchange="updateFeaturedStatus(${item.id}, this.checked)">
                        </div>
                    </div>
                `;
                itemsList.appendChild(li);
            });
        } else {
            showNotification('error', data.message);
        }
    })
    .catch(error => {
        showNotification('error', 'Failed to load popular items');
    });
}

// Update Order Status
function updateOrderStatus(orderId, newStatus) {
    fetch('dashboard_actions.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            action: 'update_order_status',
            order_id: orderId,
            status: newStatus
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('success', 'Order status updated successfully');
        } else {
            showNotification('error', data.message);
        }
    })
    .catch(error => {
        showNotification('error', 'Failed to update order status');
    });
}

// Update Featured Status
function updateFeaturedStatus(foodId, featured) {
    fetch('dashboard_actions.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            action: 'update_featured_items',
            food_id: foodId,
            featured: featured ? 1 : 0
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('success', 'Featured status updated successfully');
        } else {
            showNotification('error', data.message);
            // Revert the checkbox if update failed
            event.target.checked = !featured;
        }
    })
    .catch(error => {
        showNotification('error', 'Failed to update featured status');
        // Revert the checkbox if update failed
        event.target.checked = !featured;
    });
}

// Delete Review
function deleteReview(reviewId) {
    if (confirm('Are you sure you want to delete this review?')) {
        fetch('dashboard_actions.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'delete_review',
                review_id: reviewId
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification('success', 'Review deleted successfully');
                // Remove the review element from the DOM
                document.querySelector(`[data-review-id="${reviewId}"]`).remove();
            } else {
                showNotification('error', data.message);
            }
        })
        .catch(error => {
            showNotification('error', 'Failed to delete review');
        });
    }
}

// Export Orders
function exportOrders() {
    window.location.href = 'dashboard_actions.php?action=export_orders';
}

// Notification Handler
function showNotification(type, message) {
    const toastContainer = document.getElementById('toast-container');
    if (!toastContainer) {
        const container = document.createElement('div');
        container.id = 'toast-container';
        container.className = 'position-fixed bottom-0 end-0 p-3';
        document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    toast.className = `toast align-items-center text-white bg-${type === 'success' ? 'success' : 'danger'} border-0`;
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

    toastContainer.appendChild(toast);
    const bsToast = new bootstrap.Toast(toast);
    bsToast.show();

    // Remove toast after it's hidden
    toast.addEventListener('hidden.bs.toast', () => {
        toast.remove();
    });
}
