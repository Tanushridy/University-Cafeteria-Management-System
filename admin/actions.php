<?php
require_once '../includes/db_connect.php';
session_start();

// Check if user is logged in and is an admin
if (!isset($_SESSION['logged_in']) || (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) && (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin')) {
    header('Location: ../login.php');
    exit();
}

include '../includes/head.php';
?>

<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-2 d-none d-md-block bg-light sidebar">
                <div class="position-sticky pt-3">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="dashboard.php">
                                <i class="fas fa-home"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="actions.php">
                                <i class="fas fa-cogs"></i> Actions
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-10 ms-sm-auto px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1>Dashboard Actions</h1>
                </div>

                <!-- Quick Actions Section -->
                <section class="mb-4">
                    <h3>Quick Actions</h3>
                    <div class="row g-3">
                        <div class="col-md-3">
                            <div class="card">
                                <div class="card-body">
                                    <h5 class="card-title">Export Orders</h5>
                                    <p class="card-text">Download all orders as CSV file.</p>
                                    <button onclick="exportOrders()" class="btn btn-primary">
                                        <i class="fas fa-download"></i> Export
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card">
                                <div class="card-body">
                                    <h5 class="card-title">Pending Orders</h5>
                                    <p class="card-text">View and manage pending orders.</p>
                                    <button onclick="filterOrders('pending')" class="btn btn-warning">
                                        <i class="fas fa-clock"></i> View Pending
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card">
                                <div class="card-body">
                                    <h5 class="card-title">Featured Items</h5>
                                    <p class="card-text">Manage featured menu items.</p>
                                    <button onclick="showFeaturedItems()" class="btn btn-success">
                                        <i class="fas fa-star"></i> Manage
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card">
                                <div class="card-body">
                                    <h5 class="card-title">Reviews</h5>
                                    <p class="card-text">Manage customer reviews.</p>
                                    <button onclick="showReviews()" class="btn btn-info">
                                        <i class="fas fa-comments"></i> Manage
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Orders Management Section -->
                <section class="mb-4" id="ordersSection" style="display: none;">
                    <h3>Orders Management</h3>
                    <div class="table-responsive">
                        <table class="table table-striped table-sm" id="ordersTable">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Customer</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Orders will be loaded here -->
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- Featured Items Section -->
                <section class="mb-4" id="featuredSection" style="display: none;">
                    <h3>Featured Items Management</h3>
                    <div class="row" id="featuredItems">
                        <!-- Featured items will be loaded here -->
                    </div>
                </section>

                <!-- Reviews Section -->
                <section class="mb-4" id="reviewsSection" style="display: none;">
                    <h3>Reviews Management</h3>
                    <div class="list-group" id="reviewsList">
                        <!-- Reviews will be loaded here -->
                    </div>
                </section>
            </main>
        </div>
    </div>

    <!-- Toast Container for Notifications -->
    <div id="toast-container" class="position-fixed bottom-0 end-0 p-3"></div>

    <?php include '../includes/footer.php'; ?>

    <!-- Additional JavaScript for Actions Page -->
    <script>
        // Filter Orders
        function filterOrders(status) {
            document.getElementById('ordersSection').style.display = 'block';
            document.getElementById('featuredSection').style.display = 'none';
            document.getElementById('reviewsSection').style.display = 'none';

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
                    const tbody = document.querySelector('#ordersTable tbody');
                    tbody.innerHTML = '';
                    
                    data.data.filter(order => !status || order.status === status).forEach(order => {
                        const row = document.createElement('tr');
                        row.innerHTML = `
                            <td>#${order.id}</td>
                            <td>${order.full_name}</td>
                            <td>$${parseFloat(order.total_amount).toFixed(2)}</td>
                            <td>
                                <select class="form-select form-select-sm" onchange="updateOrderStatus(${order.id}, this.value)">
                                    <option value="pending" ${order.status === 'pending' ? 'selected' : ''}>Pending</option>
                                    <option value="processing" ${order.status === 'processing' ? 'selected' : ''}>Processing</option>
                                    <option value="completed" ${order.status === 'completed' ? 'selected' : ''}>Completed</option>
                                    <option value="cancelled" ${order.status === 'cancelled' ? 'selected' : ''}>Cancelled</option>
                                </select>
                            </td>
                            <td>${new Date(order.order_date).toLocaleString()}</td>
                            <td>
                                <button class="btn btn-sm btn-info" onclick="viewOrderDetails(${order.id})">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </td>
                        `;
                        tbody.appendChild(row);
                    });
                }
            });
        }

        // Show Featured Items
        function showFeaturedItems() {
            document.getElementById('ordersSection').style.display = 'none';
            document.getElementById('featuredSection').style.display = 'block';
            document.getElementById('reviewsSection').style.display = 'none';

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
                    const container = document.getElementById('featuredItems');
                    container.innerHTML = '';

                    data.data.forEach(item => {
                        const col = document.createElement('div');
                        col.className = 'col-md-4 mb-3';
                        col.innerHTML = `
                            <div class="card">
                                <div class="card-body">
                                    <h5 class="card-title">${item.name}</h5>
                                    <p class="card-text">Orders: ${item.order_count}</p>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" 
                                               ${item.is_featured ? 'checked' : ''}
                                               onchange="updateFeaturedStatus(${item.id}, this.checked)">
                                        <label class="form-check-label">Featured</label>
                                    </div>
                                </div>
                            </div>
                        `;
                        container.appendChild(col);
                    });
                }
            });
        }

        // Show Reviews
        function showReviews() {
            document.getElementById('ordersSection').style.display = 'none';
            document.getElementById('featuredSection').style.display = 'none';
            document.getElementById('reviewsSection').style.display = 'block';

            // Fetch reviews from the server
            fetch('dashboard_actions.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'get_reviews'
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const container = document.getElementById('reviewsList');
                    container.innerHTML = '';

                    data.data.forEach(review => {
                        const div = document.createElement('div');
                        div.className = 'list-group-item';
                        div.setAttribute('data-review-id', review.id);
                        div.innerHTML = `
                            <div class="d-flex w-100 justify-content-between">
                                <h5 class="mb-1">${review.name}</h5>
                                <small>${new Date(review.date_posted).toLocaleDateString()}</small>
                            </div>
                            <p class="mb-1">${review.comment}</p>
                            <div class="d-flex justify-content-between align-items-center">
                                <small>Rating: ${review.rating}/5</small>
                                <button class="btn btn-sm btn-danger" onclick="deleteReview(${review.id})">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </div>
                        `;
                        container.appendChild(div);
                    });
                }
            });
        }

        // View Order Details
        function viewOrderDetails(orderId) {
            // Implement order details view
            // This could open a modal with detailed order information
        }
    </script>
</body>
</html> 