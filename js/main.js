(function ($) {
  "use strict";

  // Spinner
  var spinner = function () {
    setTimeout(function () {
      if ($("#spinner").length > 0) {
        $("#spinner").removeClass("show");
      }
    }, 1);
  };
  spinner();

  // Initiate the wowjs
  new WOW().init();

  // Sticky Navbar
  // Disable dropdown-on-scroll behavior; keep header static at the top
  // (No scroll handler needed. The navbar remains visible without animation.)

  // Back to top button
  $(window).scroll(function () {
    if ($(this).scrollTop() > 300) {
      $(".back-to-top").fadeIn("slow");
    } else {
      $(".back-to-top").fadeOut("slow");
    }
  });

  $(".back-to-top").click(function () {
    $("html, body").animate({ scrollTop: 0 }, 1500, "easeInOutExpo");
    return false;
  });

  // Testimonials carousel
  $(".testimonial-carousel").owlCarousel({
    autoplay: true,
    smartSpeed: 1000,
    loop: true,
    nav: false,
    dots: true,
    items: 1,
    dotsData: true,
  });
})(jQuery);

// Handle Option Selection for Dropdown
function selectOption(option) {
  document.querySelector(".dropdown-toggle").textContent = option;
}

// Post Submission Logic
function submitPost() {
  const title = document.getElementById("postTitle").value.trim();
  const content = document.getElementById("postContent").value.trim();

  if (!title || !content) {
    alert("Please fill out both the title and content fields before submitting.");
    return;
  }

  alert(`Post Submitted:\nTitle: ${title}\nContent: ${content}`);
  // Further submission logic (e.g., API calls) goes here
}

// Modal Initialization and Reset for Login and Register Forms
document.querySelectorAll('[data-bs-toggle="modal"]').forEach((toggle) => {
  toggle.addEventListener('click', function (event) {
    const sourceModal = event.target.closest('.modal');
    if (sourceModal) {
      const email = sourceModal.querySelector('input[name="email"]')?.value || '';
      const username = sourceModal.querySelector('input[name="username"]')?.value || '';
      const targetModalId = toggle.getAttribute('href').replace('#', '');
      const targetModal = document.getElementById(targetModalId);

      if (targetModal) {
        if (targetModal.querySelector('input[name="email"]')) {
          targetModal.querySelector('input[name="email"]').value = email;
        }
        if (targetModal.querySelector('input[name="username"]')) {
          targetModal.querySelector('input[name="username"]').value = username;
        }
      }
    }
  });
});

// Form Validation
(function () {
  const forms = document.querySelectorAll('.needs-validation');
  Array.from(forms).forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (!form.checkValidity()) {
        event.preventDefault();
        event.stopPropagation();
      }
      form.classList.add('was-validated');
    }, false);
  });
})();

// Toggle Password Visibility
function togglePasswordVisibility(passwordFieldId, eyeIconId) {
  const passwordField = document.getElementById(passwordFieldId);
  const eyeIcon = document.getElementById(eyeIconId);
  
  if (passwordField.type === 'password') {
    passwordField.type = 'text';
    eyeIcon.classList.remove('fa-eye-slash');
    eyeIcon.classList.add('fa-eye');
  } else {
    passwordField.type = 'password';
    eyeIcon.classList.remove('fa-eye');
    eyeIcon.classList.add('fa-eye-slash');
  }
}

document.getElementById('togglePassword').addEventListener('click', function () {
  togglePasswordVisibility('newPassword', 'eyeIcon');
});

document.getElementById('toggleConfirmPassword').addEventListener('click', function () {
  togglePasswordVisibility('confirmPassword', 'eyeIconConfirm');
});

// Feedback Functionality
document.addEventListener('DOMContentLoaded', function () {
  let selectedRating = 0;
  const feedbackIcons = document.querySelectorAll('.feedback-icon');
  const submitButton = document.getElementById('submitFeedback');
  
  // Initialize Bootstrap tooltips
  const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
  const tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
    return new bootstrap.Tooltip(tooltipTriggerEl);
  });
  
  // Handle Rating Selection
  feedbackIcons.forEach(icon => {
    icon.addEventListener('click', function () {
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
  
  // Handle Submit Feedback
  if (submitButton) {
    submitButton.addEventListener('click', function () {
      if (selectedRating === 0) {
        Swal.fire({
          title: 'Please Select a Rating',
          text: 'Click on one of the emoji faces to rate your experience.',
          icon: 'warning',
          confirmButtonColor: '#6B0000'
        });
        return;
      }

      Swal.fire({
        title: 'Thank You!',
        text: 'Your feedback has been submitted successfully.',
        icon: 'success',
        confirmButtonColor: '#6B0000',
        timer: 2000,
        showConfirmButton: false
      });
    });
  }
});

// Logout Confirmation
document.addEventListener('DOMContentLoaded', function () {
  const logoutBtn = document.getElementById('logoutBtn');
  if (logoutBtn) {
    logoutBtn.addEventListener('click', function (e) {
      e.preventDefault();
      Swal.fire({
        title: 'Are you sure you want to logout?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#6B0000',
        cancelButtonColor: '#7F7F7F',
        confirmButtonText: 'Yes, logout',
        background: '#ffffff',
        iconColor: '#6B0000'
      }).then((result) => {
        if (result.isConfirmed) {
          window.location.href = 'logout.php';
        }
      });
    });
  }
});

// Modal Initialization and Reset for Login and Register Modals
$(document).ready(function () {
  // Reset modal state when hidden
  $('#LOGINMODAL, #registerModal').on('hidden.bs.modal', function () {
    $(this).find('form').trigger('reset');
    $(this).find('button').prop('disabled', false);
    // Remove any leftover backdrop
    $('.modal-backdrop').remove();
    $('body').removeClass('modal-open');
    $('body').css('padding-right', '');
  });

  // Proper handling of modal triggers
  $('[data-bs-toggle="modal"]').on('click', function (e) {
    e.preventDefault();
    const targetModal = $($(this).attr('href') || $(this).data('bs-target'));
    // Remove any existing backdrop and reset body state
    $('.modal-backdrop').remove();
    $('body').removeClass('modal-open');
    $('body').css('padding-right', '');
    targetModal.modal('show');
  });
});

// Add this function to handle password toggles for both login and register forms
function initializePasswordToggles() {
    // Login form password toggle
    const loginPasswordField = document.getElementById('inputPassword1');
    const loginEyeSlash = document.getElementById('eye-slash-login');
    const loginEyeOpen = document.getElementById('eye-open-login');
    
    if (loginPasswordField && loginEyeSlash && loginEyeOpen) {
        const loginToggle = loginEyeSlash.parentElement;
        loginToggle.addEventListener('click', () => {
            const type = loginPasswordField.type === 'password' ? 'text' : 'password';
            loginPasswordField.type = type;
            loginEyeSlash.classList.toggle('d-none');
            loginEyeOpen.classList.toggle('d-none');
        });
    }

    // Register form password toggle
    const registerPasswordField = document.getElementById('inputPassword2');
    const registerEyeSlash = document.getElementById('eye-slash-register');
    const registerEyeOpen = document.getElementById('eye-open-register');
    
    if (registerPasswordField && registerEyeSlash && registerEyeOpen) {
        const registerToggle = registerEyeSlash.parentElement;
        registerToggle.addEventListener('click', () => {
            const type = registerPasswordField.type === 'password' ? 'text' : 'password';
            registerPasswordField.type = type;
            registerEyeSlash.classList.toggle('d-none');
            registerEyeOpen.classList.toggle('d-none');
        });
    }
}

// Initialize password toggles when DOM loads
document.addEventListener('DOMContentLoaded', initializePasswordToggles);

// Initialize toggles when modals are shown
document.getElementById('LOGINMODAL')?.addEventListener('shown.bs.modal', initializePasswordToggles);
document.getElementById('registerModal')?.addEventListener('shown.bs.modal', initializePasswordToggles);
