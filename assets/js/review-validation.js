// Enhanced review form validation and submission
const reviewForm = document.getElementById('reviewForm');
const reviewName = document.getElementById('reviewName');
const reviewComment = document.getElementById('reviewComment');
const ratingStars = document.querySelectorAll('.rating-selector i');

// Form validation functions
function checkRating() {
    let selectedRating = 0;
    document.querySelectorAll('.rating-selector i.selected').forEach(star => {
        selectedRating = Math.max(selectedRating, parseInt(star.getAttribute('data-rating')));
    });
    
    return selectedRating > 0;
}

function showValidationMessage(input, message, isValid) {
    const formGroup = input.closest('.mb-3');
    const feedback = formGroup.querySelector('.feedback-message') || document.createElement('div');
    
    feedback.className = `feedback-message ${isValid ? 'valid-feedback' : 'invalid-feedback'}`;
    feedback.textContent = message;
    
    if (!formGroup.querySelector('.feedback-message')) {
        formGroup.appendChild(feedback);
    }
    
    input.classList.toggle('is-valid', isValid);
    input.classList.toggle('is-invalid', !isValid);
    
    feedback.style.display = 'block';
}

// Real-time validation
reviewName.addEventListener('blur', function() {
    const isValid = this.value.trim().length >= 2;
    showValidationMessage(this, isValid ? 'Looks good!' : 'Please enter your name (min 2 characters)', isValid);
});

reviewComment.addEventListener('blur', function() {
    const isValid = this.value.trim().length >= 10;
    showValidationMessage(this, isValid ? 'Looks good!' : 'Please write a review (min 10 characters)', isValid);
});

// Create success message container
const successMessage = document.createElement('div');
successMessage.className = 'review-success';
successMessage.innerHTML = '<strong>Thank you for your review!</strong> Your feedback has been submitted and will be displayed after moderation.';
reviewForm.insertAdjacentElement('afterend', successMessage);

// Form submission with animation
reviewForm.addEventListener('submit', function(e) {
    e.preventDefault();
    
    const nameValid = reviewName.value.trim().length >= 2;
    const commentValid = reviewComment.value.trim().length >= 10;
    const ratingValid = checkRating();
    
    showValidationMessage(reviewName, nameValid ? 'Looks good!' : 'Please enter your name', nameValid);
    showValidationMessage(reviewComment, commentValid ? 'Looks good!' : 'Please write a review', commentValid);
    
    if (!ratingValid) {
        const ratingContainer = document.querySelector('.rating-selector').closest('.mb-3');
        const ratingFeedback = ratingContainer.querySelector('.rating-feedback') || document.createElement('div');
        ratingFeedback.className = 'rating-feedback invalid-feedback';
        ratingFeedback.textContent = 'Please select a rating';
        ratingFeedback.style.display = 'block';
        
        if (!ratingContainer.querySelector('.rating-feedback')) {
            ratingContainer.appendChild(ratingFeedback);
        }
    }
    
    if (nameValid && commentValid && ratingValid) {
        // Simulate submission with animation
        reviewForm.classList.add('submitting');
        
        setTimeout(() => {
            reviewForm.reset();
            reviewForm.classList.remove('submitting');
            
            // Reset validation classes
            reviewName.classList.remove('is-valid');
            reviewComment.classList.remove('is-valid');
            
            // Reset stars
            ratingStars.forEach(star => {
                star.classList.remove('fas');
                star.classList.add('far');
                star.classList.remove('selected');
            });
            
            // Show success message
            successMessage.classList.add('show');
            
            // Hide success message after 5 seconds
            setTimeout(() => {
                successMessage.classList.remove('show');
            }, 5000);
        }, 800);
    }
});