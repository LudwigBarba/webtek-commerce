// Prevent hash changes in URL
function removeHash() { 
    history.pushState("", document.title, window.location.pathname + window.location.search);
}

// Make sure functions are available globally
window.showEditForm = function(commentId, event) {
    if (event) {
        event.preventDefault();
    }
    return handleEdit(commentId);
};

window.showReplyEditForm = function(replyId, event) {
    if (event) {
        event.preventDefault();
    }
    return handleEdit(replyId);
};

window.deleteComment = function(commentId, event) {
    if (event) {
        event.preventDefault();
    }
    return handleDelete(commentId);
};

window.deleteReply = function(replyId, event) {
    if (event) {
        event.preventDefault();
    }
    return handleDelete(replyId);
};

// Core functions
function handleEdit(id) {
    // Get the current scroll position
    const scrollPosition = window.scrollY;
    
    // Fetch current content
    fetch(`modules/edit_comment.php?comment_id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                Swal.fire({
                    title: 'Edit',
                    input: 'textarea',
                    inputValue: data.content,
                    inputAttributes: {
                        required: true
                    },
                    showCancelButton: true,
                    confirmButtonText: 'Save',
                    cancelButtonText: 'Cancel',
                    confirmButtonColor: '#000000',
                    cancelButtonColor: '#dc3545',
                    showLoaderOnConfirm: true,
                    allowOutsideClick: false,
                    didOpen: () => {
                        // Maintain scroll position
                        window.scrollTo(0, scrollPosition);
                    },
                    preConfirm: (content) => {
                        if (!content.trim()) {
                            Swal.showValidationMessage('Please enter content');
                            return false;
                        }
                        
                        const formData = new FormData();
                        formData.append('comment_id', id);
                        formData.append('content', content);
                        
                        return fetch('modules/edit_comment.php', {
                            method: 'POST',
                            body: formData
                        })
                        .then(response => response.json())
                        .then(result => {
                            if (!result.success) {
                                throw new Error(result.message || 'Failed to update');
                            }
                            return result;
                        });
                    }
                }).then((result) => {
                    if (result.isConfirmed && result.value) {
                        // Update content in DOM
                        const element = document.querySelector(`#comment-${id} .comment-text`);
                        if (element) {
                            element.textContent = result.value.content;
                            
                            // Highlight update
                            element.style.transition = 'background-color 0.3s ease';
                            element.style.backgroundColor = '#fff3cd';
                            setTimeout(() => {
                                element.style.backgroundColor = '';
                            }, 1000);
                        }
                        
                        // Show success message
                        Swal.fire({
                            toast: true,
                            position: 'bottom-end',
                            icon: 'success',
                            title: 'Updated successfully',
                            showConfirmButton: false,
                            timer: 1500
                        });
                    }
                    // Maintain scroll position
                    window.scrollTo(0, scrollPosition);
                }).catch(error => {
                    Swal.fire({
                        toast: true,
                        position: 'bottom-end',
                        icon: 'error',
                        title: error.message,
                        showConfirmButton: false,
                        timer: 3000
                    });
                    // Maintain scroll position
                    window.scrollTo(0, scrollPosition);
                });
            }
        });
    return false;
}

function handleDelete(id) {
    // Get the current scroll position
    const scrollPosition = window.scrollY;
    
    Swal.fire({
        title: 'Delete?',
        text: "This cannot be undone",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#000000',
        cancelButtonColor: '#dc3545',
        confirmButtonText: 'Yes, delete',
        cancelButtonText: 'Cancel',
        allowOutsideClick: false,
        didOpen: () => {
            // Maintain scroll position
            window.scrollTo(0, scrollPosition);
        }
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('comment_id', id);

            fetch('modules/delete_comment.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Remove from DOM
                    const element = document.querySelector(`#comment-${id}`);
                    if (element) {
                        // Update reply count if needed
                        const parent = element.closest('.comment-container');
                        if (parent) {
                            const countElement = parent.querySelector('.reply-count');
                            if (countElement) {
                                const count = parseInt(countElement.textContent) || 0;
                                countElement.textContent = Math.max(0, count - 1);
                            }
                        }
                        
                        // Animate removal
                        element.style.transition = 'all 0.3s ease';
                        element.style.opacity = '0';
                        element.style.transform = 'translateX(-20px)';
                        setTimeout(() => {
                            element.remove();
                        }, 300);
                    }

                    // Show success message
                    Swal.fire({
                        toast: true,
                        position: 'bottom-end',
                        icon: 'success',
                        title: 'Deleted successfully',
                        showConfirmButton: false,
                        timer: 1500
                    });
                } else {
                    throw new Error(data.message || 'Failed to delete');
                }
            })
            .catch(error => {
                Swal.fire({
                    toast: true,
                    position: 'bottom-end',
                    icon: 'error',
                    title: error.message,
                    showConfirmButton: false,
                    timer: 3000
                });
            });
        }
        // Maintain scroll position
        window.scrollTo(0, scrollPosition);
    });
    return false;
}

// Prevent hash changes
window.addEventListener('hashchange', function(e) {
    e.preventDefault();
    // Maintain scroll position
    const scrollPosition = window.scrollY;
    history.pushState("", document.title, window.location.pathname + window.location.search);
    window.scrollTo(0, scrollPosition);
}, false);

// Remove hash on page load
document.addEventListener('DOMContentLoaded', removeHash);

// Prevent default behavior for all edit/delete buttons
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.edit-btn, .delete-btn').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            removeHash();
            return false;
        });
    });
}); 