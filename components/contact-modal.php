<?php
// Initialize session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>

<!-- Floating Contact Button -->

<?php if (basename($_SERVER['SCRIPT_NAME']) === 'contact-logout.php'): ?>
<div class="contact-map-wrapper">
    <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d2044.7847445376012!2d121.02907324656277!3d14.653695633284782!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3397b7508b941e5b%3A0x416cfcb984b5251!2sJPS%20Construction%20Supplies%20Trading!5e0!3m2!1sen!2sph!4v1759733902342!5m2!1sen!2sph"
        width="100%" height="400" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
</div>
<?php endif; ?>

<div class="floating-contact-btn">
    <button class="btn btn-danger rounded-circle shadow-lg" data-bs-toggle="modal" data-bs-target="#contactModal">
        <i class="bi bi-envelope-fill"></i>
    </button>
</div>

<!-- Contact Modal -->
<div class="modal fade" id="contactModal" tabindex="-1" aria-labelledby="contactModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="contactModalLabel">Get in touch with us.</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted mb-4">We're here to help with your questions or concerns.</p>
                <form id="contactForm" action="process_contact.php" method="POST">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="firstName" class="form-label">First Name</label>
                            <input type="text" class="form-control" id="firstName" name="firstName" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="lastName" class="form-label">Last Name</label>
                            <input type="text" class="form-control" id="lastName" name="lastName" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                        <input type="email" class="form-control" id="email" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label for="message" class="form-label">Your Message <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="message" name="message" rows="4" required></textarea>
                    </div>
                    <div class="text-end">
                        <button type="submit" class="btn btn-danger">Submit</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
.contact-map-wrapper {
    max-width: 600px;
    margin: 0 auto 20px;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 10px 20px rgba(0, 0, 0, 0.19), 0 6px 6px rgba(0, 0, 0, 0.23);
}

.floating-contact-btn {
    position: fixed;
    bottom: 100px;
    right: 20px;
    z-index: 999;
}

.floating-contact-btn .btn {
    width: 60px;
    height: 60px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    transition: all 0.3s ease;
}

.floating-contact-btn .btn:hover {
    transform: scale(1.1);
    box-shadow: 0 10px 20px rgba(0,0,0,0.19), 0 6px 6px rgba(0,0,0,0.23);
}

#contactModal .modal-content {
    border: none;
    border-radius: 10px;
}

#contactModal .modal-header {
    border-radius: 10px 10px 0 0;
}

#contactModal .form-control {
    border: 1px solid #ddd;
    border-radius: 5px;
    padding: 10px 15px;
}

#contactModal .form-control:focus {
    border-color: #dc3545;
    box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25);
}

@media (max-width: 768px) {
    .floating-contact-btn {
        bottom: 20px;
    }
    
    .floating-contact-btn .btn {
        width: 50px;
        height: 50px;
        font-size: 20px;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const contactForm = document.getElementById('contactForm');
    
    contactForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        // Get form data
        const formData = new FormData(contactForm);
        
        // Send form data using fetch
        fetch(contactForm.action, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Show success message using SweetAlert2
                Swal.fire({
                    title: 'Thank You!',
                    text: 'Your message has been sent successfully.',
                    icon: 'success',
                    confirmButtonColor: '#dc3545'
                }).then(() => {
                    // Close the modal
                    $('#contactModal').modal('hide');
                    // Reset the form
                    contactForm.reset();
                });
            } else {
                // Show error message
                Swal.fire({
                    title: 'Error!',
                    text: data.message || 'Something went wrong. Please try again.',
                    icon: 'error',
                    confirmButtonColor: '#dc3545'
                });
            }
        })
        .catch(error => {
            console.error('Error:', error);
            Swal.fire({
                title: 'Error!',
                text: 'Something went wrong. Please try again.',
                icon: 'error',
                confirmButtonColor: '#dc3545'
            });
        });
    });
});
</script>