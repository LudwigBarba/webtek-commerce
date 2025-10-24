<!-- Feedback Modal -->
<div class="modal fade" id="feedbackModal" tabindex="-1" aria-labelledby="feedbackModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content" style="background-color: black; color: white; border: none; border-radius: 20px;">
            <div class="modal-header border-0">
                <h2 class="modal-title" id="feedbackModalLabel">Submit Feedback</h2>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="feedbackForm" method="post">
                    <div class="mb-3">
                        <label for="feedbackType" class="form-label">Feedback Type</label>
                        <select class="form-select" id="feedbackType" name="feedbackType" required>
                            <option value="" selected disabled>Select type...</option>
                            <option value="bug">Bug Report</option>
                            <option value="feature">Feature Request</option>
                            <option value="general">General Feedback</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="feedbackMessage" class="form-label">Your Feedback</label>
                        <textarea class="form-control" id="feedbackMessage" name="feedbackMessage" rows="4" required></textarea>
                    </div>
                    <!-- Google Material Icons CDN -->
                    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet">
                    
                    <div class="mb-3">
                        <label class="form-label">Rate your experience</label>
                        <div class="d-flex justify-content-center gap-4 mb-4">
                            <span class="material-icons-round feedback-icon" data-rating="1" data-bs-toggle="tooltip" data-bs-placement="top" title="Very Dissatisfied" style="font-size: 48px; color: #FF4D4D; opacity: 0.7; cursor: pointer; transition: all 0.3s ease-in-out;" onmouseover="this.style.transform='scale(1.2) rotate(-5deg)'; this.style.color='#FF0000';" onmouseout="this.style.transform='scale(1) rotate(0deg)'; this.style.color='#FF4D4D';">sentiment_very_dissatisfied</span>
                            <span class="material-icons-round feedback-icon" data-rating="2" data-bs-toggle="tooltip" data-bs-placement="top" title="Dissatisfied" style="font-size: 48px; color: #FFA64D; opacity: 0.7; cursor: pointer; transition: all 0.3s ease-in-out;" onmouseover="this.style.transform='scale(1.2) rotate(-3deg)'; this.style.color='#FF8C00';" onmouseout="this.style.transform='scale(1) rotate(0deg)'; this.style.color='#FFA64D';">sentiment_dissatisfied</span>
                            <span class="material-icons-round feedback-icon" data-rating="3" data-bs-toggle="tooltip" data-bs-placement="top" title="Neutral" style="font-size: 48px; color: #FFD700; opacity: 0.7; cursor: pointer; transition: all 0.3s ease-in-out;" onmouseover="this.style.transform='scale(1.2)'; this.style.color='#FFC000';" onmouseout="this.style.transform='scale(1)'; this.style.color='#FFD700';">sentiment_neutral</span>
                            <span class="material-icons-round feedback-icon" data-rating="4" data-bs-toggle="tooltip" data-bs-placement="top" title="Satisfied" style="font-size: 48px; color: #90EE90; opacity: 0.7; cursor: pointer; transition: all 0.3s ease-in-out;" onmouseover="this.style.transform='scale(1.2) rotate(3deg)'; this.style.color='#32CD32';" onmouseout="this.style.transform='scale(1) rotate(0deg)'; this.style.color='#90EE90';">sentiment_satisfied</span>
                            <span class="material-icons-round feedback-icon" data-rating="5" data-bs-toggle="tooltip" data-bs-placement="top" title="Very Satisfied" style="font-size: 48px; color: #FF69B4; opacity: 0.7; cursor: pointer; transition: all 0.3s ease-in-out;" onmouseover="this.style.transform='scale(1.2) rotate(5deg)'; this.style.color='#FF1493';" onmouseout="this.style.transform='scale(1) rotate(0deg)'; this.style.color='#FF69B4';">sentiment_very_satisfied</span>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="submit" class="btn btn-light">Submit Feedback</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div> 

<script>
$(document).ready(function() {
    let selectedRating = 0;
    
    // Handle rating icon clicks
    $('.feedback-icon').click(function() {
        $('.feedback-icon').css('opacity', '0.7');
        $(this).css('opacity', '1');
        selectedRating = $(this).data('rating');
    });

    // Handle form submission
    $('#feedbackForm').on('submit', function(e) {
        e.preventDefault();
        
        const formData = {
            feedbackType: $('#feedbackType').val(),
            feedbackMessage: $('#feedbackMessage').val(),
            rating: selectedRating
        };

        $.ajax({
            type: 'POST',
            url: '../ajax/submit_feedback.php',
            data: formData,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        title: 'Thank You!',
                        text: 'Your feedback has been submitted successfully.',
                        icon: 'success',
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => {
                        $('#feedbackModal').modal('hide');
                        $('#feedbackForm')[0].reset();
                        $('.feedback-icon').css('opacity', '0.7');
                    });
                } else {
                    Swal.fire({
                        title: 'Error',
                        text: response.message || 'Error submitting feedback',
                        icon: 'error'
                    });
                }
            },
            error: function(xhr, status, error) {
                Swal.fire({
                    title: 'Error',
                    text: 'An error occurred while submitting feedback',
                    icon: 'error'
                });
            }
        });
    });
});
</script> 
