<?php
// Check if this is an AJAX request for more feedback first - before any includes or output
if (isset($_GET['ajax_load_more']) && $_GET['ajax_load_more'] == 1) {
    // This function handles AJAX requests for loading more feedback
    function handleAjaxRequest() {
        // Turn off output buffering
        while (ob_get_level()) {
            ob_end_clean();
        }
        
        // Make sure no errors or warnings are output before our JSON
        ini_set('display_errors', 0);
        error_reporting(0);
        
        // Clear any previous output
        if (ob_get_length()) ob_clean();
        
        // Only include the database connection for AJAX requests
        include 'includes/db_connect.php';
        
        // Set up pagination variables
        $feedbacks_per_page = 6;
        $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
        $offset = ($page - 1) * $feedbacks_per_page;
        
        // Check if the page number is valid (it should be >= 1)
        if ($page < 1) {
            $page = 1;
            $offset = 0;
        }
        
        // Get total number of public feedback entries first
        $count_query = "SELECT COUNT(*) as total FROM reviews WHERE is_public = 1";
        $count_result = mysqli_query($conn, $count_query);
        
        if (!$count_result) {
            $total_feedbacks = 0;
            $total_pages = 0;
        } else {
            $count_data = mysqli_fetch_assoc($count_result);
            $total_feedbacks = $count_data['total'];
            $total_pages = ceil($total_feedbacks / $feedbacks_per_page);
        }
        
        // Check if we're requesting a page beyond what's available
        if ($page > $total_pages && $total_pages > 0) {
            // Return empty result instead of an error
            header('Content-Type: application/json');
            echo json_encode([
                'feedbacks' => [],
                'has_more' => false,
                'current_page' => $page,
                'total_pages' => $total_pages,
                'count' => 0,
                'total_feedbacks' => $total_feedbacks
            ]);
            exit;
        }
        
        // Fetch feedback data with pagination
        $feedback_query = "SELECT name, DATE_FORMAT(date_posted, '%Y-%m-%d') as date, rating, comment, category 
                          FROM reviews 
                          WHERE is_public = 1 
                          ORDER BY id DESC
                          LIMIT {$offset}, {$feedbacks_per_page}";
        $feedback_result = mysqli_query($conn, $feedback_query);
        
        if (!$feedback_result) {
            $feedback_data = [];
        } else {
            $feedback_data = mysqli_fetch_all($feedback_result, MYSQLI_ASSOC);
        }
        
        // Return just the feedback items as JSON
        header('Content-Type: application/json');
        
        // Ensure we have an array to work with
        $feedback_data = is_array($feedback_data) ? $feedback_data : [];
        
        // Make sure to sanitize the output for JSON
        $safe_feedbacks = array_map(function($item) {
            return [
                'name' => htmlspecialchars($item['name']),
                'date' => htmlspecialchars($item['date']),
                'rating' => intval($item['rating']),
                'comment' => htmlspecialchars($item['comment']),
                'category' => htmlspecialchars($item['category'])
            ];
        }, $feedback_data);
        
        $response = [
            'feedbacks' => $safe_feedbacks,
            'has_more' => ($page < $total_pages),
            'current_page' => $page,
            'total_pages' => $total_pages,
            'count' => count($safe_feedbacks),
            'total_feedbacks' => $total_feedbacks
        ];
        
        // Make sure the response is clean JSON
        header('Content-Type: application/json');
        header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
        header("Cache-Control: post-check=0, pre-check=0", false);
        header("Pragma: no-cache");
        echo json_encode($response);
        exit;
    }
    
    // Call the function to handle the AJAX request
    handleAjaxRequest();
    exit; // Make sure we exit completely
}

// Regular page flow - include necessary files for normal page view
include 'includes/head.php';
include 'includes/db_connect.php';

// Set up pagination variables for the main page
$feedbacks_per_page = 6;
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$offset = ($page - 1) * $feedbacks_per_page;

// Check if the page number is valid (it should be >= 1)
if ($page < 1) {
    $page = 1;
    $offset = 0;
}

// Fetch feedback data with pagination
$feedback_query = "SELECT name, DATE_FORMAT(date_posted, '%Y-%m-%d') as date, rating, comment, category 
                   FROM reviews 
                   WHERE is_public = 1 
                   ORDER BY id DESC
                   LIMIT {$offset}, {$feedbacks_per_page}";
$feedback_result = mysqli_query($conn, $feedback_query);

if (!$feedback_result) {
    error_log("Database query error: " . mysqli_error($conn));
    $feedback_data = [];
} else {
    $feedback_data = mysqli_fetch_all($feedback_result, MYSQLI_ASSOC);
}

// Get total number of public feedback entries
$count_query = "SELECT COUNT(*) as total FROM reviews WHERE is_public = 1";
$count_result = mysqli_query($conn, $count_query);

if (!$count_result) {
    error_log("Count query error: " . mysqli_error($conn));
    $total_feedbacks = 0;
    $total_pages = 0;
} else {
    $count_data = mysqli_fetch_assoc($count_result);
    $total_feedbacks = $count_data['total'];
    $total_pages = ceil($total_feedbacks / $feedbacks_per_page);
}

// Handle form submission
$submission_success = $submission_error = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_feedback'])) {
    $name = sanitizeInput($_POST['name']);
    $email = sanitizeInput($_POST['email']);
    $rating = intval($_POST['rating']);
    $category = sanitizeInput($_POST['category']);
    $comment = sanitizeInput($_POST['comment']);
    $public = isset($_POST['public']) ? 1 : 0;
    $date = date('Y-m-d');
    
    // Insert query with properly formatted fields
    $insert_query = "INSERT INTO reviews (name, email, rating, category, comment, is_public, date_posted) 
                     VALUES ('$name', '$email', $rating, '$category', '$comment', $public, '$date')";

    if (mysqli_query($conn, $insert_query)) {
        // Redirect to avoid resubmission
        header("Location: feedback.php?success=1");
        exit;
    } else {
        $submission_error = true;
        $error_message = mysqli_error($conn);
    }
}

// Show success message if redirected
$submission_success = isset($_GET['success']) && $_GET['success'] == 1;
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Feedback</title>
    <?php include 'includes/head.php'; ?>
</head>

<body>
    <!-- Navigation Bar -->
    <?php include 'includes/navbar.php'; ?>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto text-center">
                    <h1 class="hero-title">Share Your Feedback</h1>
                    <p class="hero-subtitle">Help us improve your dining experience</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Feedback Form Section -->
    <section class="feedback-form-section py-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-7 mb-5 mb-lg-0">
                    <div class="card shadow-sm mb-5">
                        <div class="card-body p-4">
                            <h2 class="section-title mb-5">Submit Feedback</h2>
                            <?php if ($submission_success): ?>
                                <div class="alert alert-success" role="alert">
                                    <i class="fas fa-check-circle me-2"></i> Thank you for your feedback! We appreciate your input.
                                </div>
                            <?php endif; ?>
                            <?php if ($submission_error): ?>
                                <div class="alert alert-danger" role="alert">
                                    <i class="fas fa-exclamation-circle me-2"></i> There was an error submitting your feedback: <?php echo $error_message; ?>
                                </div>
                            <?php endif; ?>
                            <form method="POST" id="feedbackForm">
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="name" class="form-label">Your Name</label>
                                        <input type="text" class="form-control" id="name" name="name" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="email" class="form-label">Email Address</label>
                                        <input type="email" class="form-control" id="email" name="email" required>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Your Rating</label>
                                    <div class="rating-selector">
                                        <i class="far fa-star" data-rating="1"></i>
                                        <i class="far fa-star" data-rating="2"></i>
                                        <i class="far fa-star" data-rating="3"></i>
                                        <i class="far fa-star" data-rating="4"></i>
                                        <i class="far fa-star" data-rating="5"></i>
                                        <input type="hidden" name="rating" id="selected-rating" value="0" required>
                                    </div>
                                    <div class="invalid-feedback">Please select a rating</div>
                                </div>
                                <div class="mb-3">
                                    <label for="category" class="form-label">Feedback Category</label>
                                    <select class="form-select" id="category" name="category" required>
                                        <option value="">Select a category</option>
                                        <option value="Food Quality">Food Quality</option>
                                        <option value="Service">Service</option>
                                        <option value="Cleanliness">Cleanliness</option>
                                        <option value="Menu Options">Menu Options</option>
                                        <option value="Website/App">Website/App</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label for="comment" class="form-label">Your Feedback</label>
                                    <textarea class="form-control" id="comment" name="comment" rows="4"
                                        required></textarea>
                                </div>
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" id="public" name="public" checked>
                                    <label class="form-check-label" for="public">Make my feedback public</label>
                                </div>
                                <button type="submit" name="submit_feedback" class="btn btn-danger">
                                    <i class="fas fa-paper-plane me-2"></i>Submit Feedback
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="card shadow-sm">
                        <div class="card-body p-4">
                            <h3 class="card-title mb-4">Why Your Feedback Matters</h3>
                            <div class="d-flex mb-4">
                                <div class="me-3">
                                    <div class="bg-danger text-white rounded-circle d-flex align-items-center justify-content-center"
                                        style="width: 45px; height: 45px;">
                                        <i class="fas fa-utensils"></i>
                                    </div>
                                </div>
                                <div>
                                    <h5>Improve Our Menu</h5>
                                    <p class="mb-0">Your suggestions help us add new items and improve existing dishes.
                                    </p>
                                </div>
                            </div>
                            <div class="d-flex mb-4">
                                <div class="me-3">
                                    <div class="bg-danger text-white rounded-circle d-flex align-items-center justify-content-center"
                                        style="width: 45px; height: 45px;">
                                        <i class="fas fa-users"></i>
                                    </div>
                                </div>
                                <div>
                                    <h5>Enhance Service</h5>
                                    <p class="mb-0">We train our staff based on your experiences and comments.</p>
                                </div>
                            </div>
                            <div class="d-flex">
                                <div class="me-3">
                                    <div class="bg-danger text-white rounded-circle d-flex align-items-center justify-content-center"
                                        style="width: 45px; height: 45px;">
                                        <i class="fas fa-seedling"></i>
                                    </div>
                                </div>
                                <div>
                                    <h5>Promote Sustainability</h5>
                                    <p class="mb-0">Your ideas help us implement more eco-friendly practices.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Recent Feedback Section -->
    <section class="recent-feedback bg-light py-5">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="section-title mb-0">Recent Feedback</h2>
                <div class="dropdown">
                    <button class="btn btn-outline-secondary dropdown-toggle" type="button" id="filterDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fas fa-filter me-1"></i> Filter
                    </button>
                    <ul class="dropdown-menu" aria-labelledby="filterDropdown">
                        <li><a class="dropdown-item active" href="#" data-category="all">All Categories</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="#" data-category="Food Quality">Food Quality</a></li>
                        <li><a class="dropdown-item" href="#" data-category="Service">Service</a></li>
                        <li><a class="dropdown-item" href="#" data-category="Cleanliness">Cleanliness</a></li>
                        <li><a class="dropdown-item" href="#" data-category="Menu Options">Menu Options</a></li>
                        <li><a class="dropdown-item" href="#" data-category="Website/App">Website/App</a></li>
                        <li><a class="dropdown-item" href="#" data-category="Other">Other</a></li>
                    </ul>
                </div>
            </div>
            <div id="feedback-container" class="row row-cols-1 row-cols-md-2 g-4">
                <?php if (!empty($feedback_data)): ?>
                    <?php foreach ($feedback_data as $feedback): ?>
                        <div class="col feedback-item" data-category="<?php echo htmlspecialchars($feedback['category']); ?>">
                            <div class="card h-100 shadow-sm">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <h5 class="card-title"><?php echo htmlspecialchars($feedback['name']); ?></h5>
                                        <span class="badge bg-secondary"><?php echo htmlspecialchars($feedback['category']); ?></span>
                                    </div>
                                    <div class="mb-3">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="fas fa-star <?php echo $i <= $feedback['rating'] ? 'text-danger' : 'text-muted'; ?>"></i>
                                        <?php endfor; ?>
                                    </div>
                                    <p class="card-text"><?php echo htmlspecialchars($feedback['comment']); ?></p>
                                    <p class="text-muted"><small><?php echo htmlspecialchars($feedback['date']); ?></small></p>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12 text-center">
                        <p>No feedback available yet. Be the first to share your thoughts!</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <?php if ($page < $total_pages): ?>
            <div class="text-center mt-4">
                <button id="load-more-btn" class="btn btn-outline-danger" data-current-page="<?php echo $page; ?>" data-total-pages="<?php echo $total_pages; ?>">
                    <i class="fas fa-sync-alt me-2"></i>Load More Feedback
                </button>
                <div id="loading-spinner" class="d-none mt-3">
                    <div class="spinner-border text-danger" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <!-- JavaScript -->
    <?php
    if (function_exists('include_all_js')) {
        include_all_js();
    }
    ?>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Star rating functionality
        const stars = document.querySelectorAll('.rating-selector i');
        const ratingInput = document.getElementById('selected-rating');
        
        stars.forEach(star => {
            star.addEventListener('click', function() {
                const rating = parseInt(this.getAttribute('data-rating'));
                ratingInput.value = rating;
                
                // Reset all stars
                stars.forEach(s => {
                    s.classList.remove('fas');
                    s.classList.add('far');
                });
                
                // Set selected stars
                stars.forEach(s => {
                    const starRating = parseInt(s.getAttribute('data-rating'));
                    if (starRating <= rating) {
                        s.classList.remove('far');
                        s.classList.add('fas');
                    }
                });
            });
            
            // Hover effect
            star.addEventListener('mouseover', function() {
                const rating = parseInt(this.getAttribute('data-rating'));
                
                stars.forEach(s => {
                    const starRating = parseInt(s.getAttribute('data-rating'));
                    if (starRating <= rating) {
                        s.classList.add('text-danger');
                    }
                });
            });
            
            star.addEventListener('mouseout', function() {
                stars.forEach(s => {
                    s.classList.remove('text-danger');
                });
            });
        });
        
        // Form validation
        const form = document.getElementById('feedbackForm');
        
        form.addEventListener('submit', function(event) {
            if (ratingInput.value == 0) {
                event.preventDefault();
                document.querySelector('.rating-selector + .invalid-feedback').style.display = 'block';
            }
        });
        
        // Define helper functions first - before they are used
        
        // Helper function to generate star rating HTML
        function generateStarRating(rating) {
            let starsHtml = '';
            for (let i = 1; i <= 5; i++) {
                starsHtml += `<i class="fas fa-star ${i <= rating ? 'text-danger' : 'text-muted'}"></i>`;
            }
            return starsHtml;
        }
        
        // Filter function
        function applyFilter(category) {
            const items = document.querySelectorAll('.feedback-item');
            
            items.forEach(item => {
                if (category === 'all' || item.getAttribute('data-category') === category) {
                    item.classList.remove('d-none');
                } else {
                    item.classList.add('d-none');
                }
            });
        }
        
        // Variables for current state
        let currentFilter = 'all';
        
        // Load more functionality
        const loadMoreBtn = document.getElementById('load-more-btn');
        const feedbackContainer = document.getElementById('feedback-container');
        const loadingSpinner = document.getElementById('loading-spinner');
        
        if (loadMoreBtn) {
            console.log('Load more button found, setting up click handler');
            
            loadMoreBtn.addEventListener('click', function() {
                console.log('Load more button clicked');
                try {
                    const nextPage = parseInt(this.getAttribute('data-current-page')) + 1;
                    const totalPages = parseInt(this.getAttribute('data-total-pages'));
                    
                    console.log(`Loading page ${nextPage} of ${totalPages}`);
                    
                    // Disable button during load
                    this.disabled = true;
                    
                    // Show loading spinner
                    loadingSpinner.classList.remove('d-none');
                    
                    // Fetch more feedback
                    fetch(`feedback.php?page=${nextPage}&ajax_load_more=1`)
                        .then(response => {
                            if (!response.ok) {
                                throw new Error(`HTTP error! Status: ${response.status}`);
                            }
                            return response.text();
                        })
                        .then(text => {
                            // Try to parse the text response as JSON
                            try {
                                console.log("Raw response (first 200 chars):", text.substring(0, 200));
                                const data = JSON.parse(text);
                                
                                // Hide loading spinner
                                loadingSpinner.classList.add('d-none');
                                
                                // Re-enable button
                                loadMoreBtn.disabled = false;
                                
                                // Add new feedback items
                                if (data.feedbacks && data.feedbacks.length > 0) {
                                    // Keep track of how many we've loaded total
                                    const initialCount = document.querySelectorAll('.feedback-item').length;
                                    const newCount = data.feedbacks.length;
                                    const totalLoaded = initialCount + newCount;
                                    
                                    data.feedbacks.forEach(feedback => {
                                        const feedbackHtml = `
                                            <div class="col feedback-item" data-category="${feedback.category}">
                                                <div class="card h-100 shadow-sm">
                                                    <div class="card-body">
                                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                                            <h5 class="card-title">${feedback.name}</h5>
                                                            <span class="badge bg-secondary">${feedback.category}</span>
                                                        </div>
                                                        <div class="mb-3">
                                                            ${generateStarRating(feedback.rating)}
                                                        </div>
                                                        <p class="card-text">${feedback.comment}</p>
                                                        <p class="text-muted"><small>${feedback.date}</small></p>
                                                    </div>
                                                </div>
                                            </div>
                                        `;
                                        feedbackContainer.insertAdjacentHTML('beforeend', feedbackHtml);
                                    });
                                    
                                    // Apply current filter
                                    applyFilter(currentFilter);
                                    
                                    // Update button state
                                    loadMoreBtn.setAttribute('data-current-page', nextPage);
                                    
                                    // Hide button if we've loaded all reviews or no more pages
                                    if (nextPage >= totalPages || !data.has_more || totalLoaded >= data.total_feedbacks) {
                                        loadMoreBtn.classList.add('d-none');
                                    }
                                } else {
                                    // No feedback items returned
                                    console.log('No more feedback available or empty response');
                                    loadMoreBtn.classList.add('d-none');
                                }
                            } catch (e) {
                                console.error("Error parsing JSON:", e);
                                console.error("Raw response:", text);
                                throw new Error("Invalid JSON response from server: " + e.message);
                            }
                        })
                        .catch(error => {
                            console.error('Error loading more feedback:', error);
                            loadingSpinner.classList.add('d-none');
                            loadMoreBtn.disabled = false;
                            
                            // Remove any existing error message first
                            const existingError = document.querySelector('.alert.alert-danger.mt-3');
                            if (existingError) {
                                existingError.remove();
                            }
                            
                            // Show error message to user
                            const errorMessage = document.createElement('div');
                            errorMessage.className = 'alert alert-danger mt-3';
                            
                            // Try to provide a more helpful error message
                            let errorText = error.message;
                            
                            errorMessage.innerHTML = `<i class="fas fa-exclamation-circle me-2"></i>Failed to load more feedback: ${errorText}`;
                            loadMoreBtn.parentNode.insertBefore(errorMessage, loadMoreBtn.nextSibling);
                        });
                } catch (e) {
                    console.error('Error in load more click handler:', e);
                }
            });
        }
        
        // Filter functionality
        const filterLinks = document.querySelectorAll('.dropdown-item[data-category]');
        
        filterLinks.forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                
                // Update active state
                filterLinks.forEach(item => item.classList.remove('active'));
                this.classList.add('active');
                
                // Get selected category
                const category = this.getAttribute('data-category');
                currentFilter = category;
                
                // Apply filter
                applyFilter(category);
            });
        });
    });
    </script>
</body>

</html>