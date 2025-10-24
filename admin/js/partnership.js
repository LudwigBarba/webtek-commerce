document.addEventListener('DOMContentLoaded', function() {
    const addPartnerForm = document.getElementById('addPartnerForm');
    const addPartnerInput = document.getElementById('addPartnerInput');
    const deleteToggleBtn = document.getElementById('deleteToggleBtn');
    let deleteMode = false;

    // Handle file upload with preview
    addPartnerInput.addEventListener('change', function(e) {
        if (this.files && this.files[0]) {
            const formData = new FormData();
            formData.append('partner_image', this.files[0]);

            // Show loading state
            Swal.fire({
                title: 'Uploading...',
                text: 'Please wait while we upload your image',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            fetch('partnership_actions.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    Swal.fire({
                        title: 'Success!',
                        text: 'Partnership added successfully',
                        icon: 'success',
                        confirmButtonColor: '#000'
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire({
                        title: 'Error!',
                        text: data.message,
                        icon: 'error',
                        confirmButtonColor: '#000'
                    });
                }
            })
            .catch(error => {
                Swal.fire({
                    title: 'Error!',
                    text: 'An error occurred while uploading',
                    icon: 'error',
                    confirmButtonColor: '#000'
                });
            });
        }
    });

    // Handle delete mode
    deleteToggleBtn.addEventListener('click', function() {
        deleteMode = !deleteMode;
        document.querySelectorAll('.position-relative').forEach(container => {
            if (deleteMode) {
                container.classList.add('show-delete');
            } else {
                container.classList.remove('show-delete');
            }
        });
    });

    // Handle delete action
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('delete-overlay')) {
            const container = e.target.closest('.position-relative');
            const partnerId = container.dataset.partnerId;

            Swal.fire({
                title: 'Delete Partnership?',
                text: 'Are you sure you want to remove this partnership?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#000',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('partnership_actions.php', {
                        method: 'DELETE',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({ partner_id: partnerId })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.status === 'success') {
                            container.remove();
                            Swal.fire({
                                title: 'Deleted!',
                                text: 'Partnership has been removed.',
                                icon: 'success',
                                confirmButtonColor: '#000'
                            });
                        }
                    });
                }
            });
        }
    });
}); 