async function checkUserRestriction(userId) {
    try {
        const response = await fetch('includes/check_restriction.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=check_restriction&userId=${userId}`
        });
        
        const data = await response.json();
        
        if (data.restricted) {
            Swal.fire({
                title: 'Access Restricted',
                text: data.message,
                icon: 'warning',
                confirmButtonColor: '#000',
                confirmButtonText: 'OK'
            });
            return true; // User is restricted
        }
        return false; // User is not restricted
    } catch (error) {
        console.error('Error checking restriction:', error);
        return false;
    }
}

// Function to be called before posting or commenting
async function canUserInteract(userId) {
    const isRestricted = await checkUserRestriction(userId);
    return !isRestricted;
}

// Add event listeners to forms when document is ready
document.addEventListener('DOMContentLoaded', function() {
    // For comment forms
    const commentForms = document.querySelectorAll('.comment-form, #commentForm, form[action*="add_comment"]');
    commentForms.forEach(form => {
        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            const userId = this.querySelector('[name="user_id"]').value;
            
            if (await canUserInteract(userId)) {
                this.submit(); // Proceed with form submission
            }
            // If restricted, the SweetAlert will show automatically
        });
    });

    // For post/discussion forms
    const postForms = document.querySelectorAll('.post-form, #postForm, form[action*="add_post"]');
    postForms.forEach(form => {
        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            const userId = this.querySelector('[name="user_id"]').value;
            
            if (await canUserInteract(userId)) {
                this.submit(); // Proceed with form submission
            }
            // If restricted, the SweetAlert will show automatically
        });
    });

    // For comment buttons/links
    const commentButtons = document.querySelectorAll('.comment-btn, .reply-btn, [onclick*="comment"]');
    commentButtons.forEach(button => {
        const originalOnClick = button.onclick;
        button.onclick = async function(e) {
            e.preventDefault();
            const userId = this.dataset.userId || document.querySelector('[name="user_id"]').value;
            
            if (await canUserInteract(userId)) {
                if (originalOnClick) {
                    originalOnClick.call(this);
                }
            }
        };
    });

    // For post/create discussion buttons
    const postButtons = document.querySelectorAll('.post-btn, .create-post-btn, [onclick*="post"]');
    postButtons.forEach(button => {
        const originalOnClick = button.onclick;
        button.onclick = async function(e) {
            e.preventDefault();
            const userId = this.dataset.userId || document.querySelector('[name="user_id"]').value;
            
            if (await canUserInteract(userId)) {
                if (originalOnClick) {
                    originalOnClick.call(this);
                }
            }
        };
    });
}); 