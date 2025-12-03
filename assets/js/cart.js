/**
 * Cart functionality for My Little Cafe
 */
document.addEventListener('DOMContentLoaded', function() {
    // Add to cart buttons on menu and single food pages
    const addToCartButtons = document.querySelectorAll('a[href^="add_to_cart.php"]');
    
    addToCartButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            
            const href = this.getAttribute('href');
            
            // Show loading state
            const originalText = this.innerHTML;
            this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Adding...';
            this.classList.add('disabled');
            
            // Send AJAX request
            fetch(href)
                .then(response => response.text())
                .then(() => {
                    // Update cart count
                    updateCartCount();
                    
                    // Show success message
                    const successMessage = document.createElement('div');
                    successMessage.className = 'alert alert-success alert-dismissible fade show position-fixed';
                    successMessage.style.top = '80px';
                    successMessage.style.right = '20px';
                    successMessage.style.zIndex = '9999';
                    successMessage.innerHTML = `
                        <strong>Success!</strong> Item added to cart.
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    `;
                    document.body.appendChild(successMessage);
                    
                    // Remove message after 3 seconds
                    setTimeout(() => {
                        successMessage.remove();
                    }, 3000);
                    
                    // Reset button
                    this.innerHTML = originalText;
                    this.classList.remove('disabled');
                })
                .catch(error => {
                    console.error('Error adding to cart:', error);
                    
                    // Show error message
                    const errorMessage = document.createElement('div');
                    errorMessage.className = 'alert alert-danger alert-dismissible fade show position-fixed';
                    errorMessage.style.top = '80px';
                    errorMessage.style.right = '20px';
                    errorMessage.style.zIndex = '9999';
                    errorMessage.innerHTML = `
                        <strong>Error!</strong> Could not add item to cart.
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    `;
                    document.body.appendChild(errorMessage);
                    
                    // Reset button
                    this.innerHTML = originalText;
                    this.classList.remove('disabled');
                });
        });
    });
    
    // Function to update cart count
    function updateCartCount() {
        fetch('get_cart_count.php')
            .then(response => response.json())
            .then(data => {
                const cartCountElement = document.querySelector('.cart-count');
                
                if (data.count > 0) {
                    if (cartCountElement) {
                        cartCountElement.textContent = data.count;
                    } else {
                        const cartIcon = document.querySelector('.cart-icon');
                        if (cartIcon) {
                            const countSpan = document.createElement('span');
                            countSpan.className = 'cart-count';
                            countSpan.textContent = data.count;
                            cartIcon.appendChild(countSpan);
                        }
                    }
                } else {
                    if (cartCountElement) {
                        cartCountElement.remove();
                    }
                }
            })
            .catch(error => {
                console.error('Error updating cart count:', error);
            });
    }
    
    // Cart quantity update
    const quantityInputs = document.querySelectorAll('input[name^="quantity"]');
    
    quantityInputs.forEach(input => {
        input.addEventListener('change', function() {
            // Auto-submit the form when quantity changes
            if (this.form) {
                const updateButton = this.form.querySelector('button[name="update_cart"]');
                if (updateButton) {
                    updateButton.classList.add('btn-primary');
                    updateButton.classList.remove('btn-outline-primary');
                    updateButton.innerHTML = '<i class="fas fa-sync-alt fa-spin me-2"></i> Update Cart';
                }
            }
        });
    });
}); 