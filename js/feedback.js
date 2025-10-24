document.addEventListener('DOMContentLoaded', function() {
    let selectedRating = 0;
    const feedbackIcons = document.querySelectorAll('.feedback-icon');
    const feedbackForm = document.getElementById('feedbackForm');
    
    // Initialize Bootstrap tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    const tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
    
    // Handle Rating Selection
    feedbackIcons.forEach(icon => {
        icon.addEventListener('click', function() {
            const rating = parseInt(this.dataset.rating);
            
            // Reset all icons
            feedbackIcons.forEach(i => {
                i.style.opacity = '0.7';
                i.classList.remove('selected');
                i.style.transform = 'scale(1)';
                i.style.filter = 'drop-shadow(0 0 2px rgba(0,0,0,0.1))';
            });
            
            // Update selected rating
            selectedRating = rating === selectedRating ? 0 : rating;
            
            if (selectedRating !== 0) {
                this.classList.add('selected');
                
                // Add glow effect
                const glowColors = {
                    1: 'rgba(255,0,0,0.5)',
                    2: 'rgba(255,140,0,0.5)',
                    3: 'rgba(255,215,0,0.5)',
                    4: 'rgba(50,205,50,0.5)',
                    5: 'rgba(255,20,147,0.5)'
                };
                
                this.style.filter = `drop-shadow(0 0 8px ${glowColors[rating]})`;
                this.style.animation = 'pulse 2s ease-in-out infinite';
            }
        });
    });
    
    // Remove any existing submit handlers
    $('#feedbackForm').off('submit');
    
    // Handle Submit Feedback
    $('#feedbackForm').on('submit', function(e) {
        e.preventDefault();
        
        if (selectedRating === 0) {
            Swal.fire({
                title: 'Please Select a Rating',
                text: 'Click on one of the emoji faces to rate your experience.',
                icon: 'warning',
                confirmButtonColor: '#6B0000'
            });
            return;
        }

        const feedbackType = document.getElementById('feedbackType').value;
        const feedbackMessage = document.getElementById('feedbackMessage').value;

        if (!feedbackType) {
            Swal.fire({
                title: 'Please Select a Feedback Type',
                text: 'Choose a category for your feedback.',
                icon: 'warning',
                confirmButtonColor: '#6B0000'
            });
            return;
        }

        if (!feedbackMessage.trim()) {
            Swal.fire({
                title: 'Please Enter Your Feedback',
                text: 'Write your feedback message before submitting.',
                icon: 'warning',
                confirmButtonColor: '#6B0000'
            });
            return;
        }

        // Disable submit button to prevent double submission
        const submitButton = $(this).find('button[type="submit"]');
        submitButton.prop('disabled', true);

        // Create FormData object
        const formData = new FormData();
        formData.append('feedbackType', feedbackType);
        formData.append('feedbackMessage', feedbackMessage);
        formData.append('rating', selectedRating);
        
        // Send AJAX request
        $.ajax({
            type: 'POST',
            url: 'submit_feedback.php',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                try {
                    const result = JSON.parse(response);
                    if (result.success) {
                        // First close the modal properly
                        const feedbackModal = bootstrap.Modal.getInstance(document.getElementById('feedbackModal'));
                        feedbackModal.hide();
                        
                        // Remove modal backdrop and reset body styles
                        $('.modal-backdrop').remove();
                        $('body').removeClass('modal-open').css({
                            'overflow': '',
                            'padding-right': ''
                        });
                        
                        // Then show success message
                        Swal.fire({
                            title: 'Thank You!',
                            text: 'Your feedback has been submitted successfully.',
                            icon: 'success',
                            confirmButtonColor: '#6B0000',
                            background: '#ffffff',
                            color: '#000000'
                        });
                        
                        // Reset form
                        $('#feedbackType').val('');
                        $('#feedbackMessage').val('');
                        selectedRating = 0;
                        feedbackIcons.forEach(i => {
                            i.style.opacity = '0.7';
                            i.classList.remove('selected');
                            i.style.transform = 'scale(1)';
                            i.style.filter = 'none';
                            i.style.animation = 'none';
                        });
                        
                    } else {
                        Swal.fire({
                            title: 'Error',
                            text: result.message || 'Failed to submit feedback. Please try again.',
                            icon: 'error',
                            confirmButtonColor: '#6B0000',
                            background: '#ffffff',
                            color: '#000000'
                        });
                    }
                } catch (e) {
                    console.error('Error parsing response:', e);
                    Swal.fire({
                        title: 'Error',
                        text: 'An unexpected error occurred. Please try again.',
                        icon: 'error',
                        confirmButtonColor: '#6B0000',
                        background: '#ffffff',
                        color: '#000000'
                    });
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', status, error);
                console.error('Response:', xhr.responseText);
                Swal.fire({
                    title: 'Error',
                    text: 'Failed to submit feedback. Please try again.',
                    icon: 'error',
                    confirmButtonColor: '#6B0000',
                    background: '#ffffff',
                    color: '#000000'
                });
            },
            complete: function() {
                // Re-enable submit button
                submitButton.prop('disabled', false);
            }
        });
    });
    
    // Handle modal hidden event to clean up
    $('#feedbackModal').on('hidden.bs.modal', function () {
        // Reset form
        $('#feedbackForm')[0].reset();
        selectedRating = 0;
        feedbackIcons.forEach(i => {
            i.style.opacity = '0.7';
            i.classList.remove('selected');
            i.style.transform = 'scale(1)';
            i.style.filter = 'none';
            i.style.animation = 'none';
        });
        
        // Clean up any leftover modal artifacts
        $('.modal-backdrop').remove();
        $('body').removeClass('modal-open').css({
            'overflow': '',
            'padding-right': ''
        });
    });
}); 