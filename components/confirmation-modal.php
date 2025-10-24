<!-- Confirmation Modal Component -->
<div class="modal fade" id="confirmationModal" tabindex="-1" aria-labelledby="confirmationModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="confirmationModalLabel">Confirm Action</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body py-4">
                <div class="text-center mb-3">
                    <i class="fas fa-exclamation-triangle text-warning" style="font-size: 3rem;"></i>
                </div>
                <p class="text-center mb-0" id="confirmationMessage">
                    Are you sure you want to perform this action?
                </p>
                <div class="text-center mt-2">
                    <small class="text-muted" id="confirmationSubtext">This action cannot be undone.</small>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmActionBtn">Confirm</button>
            </div>
        </div>
    </div>
</div>

<style>
/* Confirmation Modal Styles */
#confirmationModal .modal-content {
    border: none;
    border-radius: 12px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.3);
}

#confirmationModal .modal-header {
    background: linear-gradient(135deg, #000000ff 100%);
    border-top-left-radius: 12px;
    border-top-right-radius: 12px;
}

#confirmationModal .modal-title {
    color: #000; /* Force black title */
    font-size: 1.25rem;
}

#confirmationModal .modal-body {
    background: white;
    padding: 2rem 1.5rem;
}

#confirmationModal .modal-footer {
    background: white;
    border-bottom-left-radius: 12px;
    border-bottom-right-radius: 12px;
    padding: 1rem 1.5rem 1.5rem;
}

#confirmationModal .btn {
    border-radius: 8px;
    padding: 0.5rem 1.5rem;
    font-weight: 500;
    transition: all 0.3s ease;
}

#confirmationModal .btn-danger {
    background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
    border: none;
}

#confirmationModal .btn-danger:hover {
    background: linear-gradient(135deg, #c82333 0%, #a71e2a 100%);
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(220, 53, 69, 0.4);
}

#confirmationModal .btn-secondary {
    background: #6c757d;
    border: none;
}

#confirmationModal .btn-secondary:hover {
    background: #545b62;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(108, 117, 125, 0.4);
}

#confirmationModal .text-warning {
    filter: drop-shadow(0 2px 4px rgba(255, 193, 7, 0.3));
}

/* Animation */
@keyframes modalPulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.02); }
    100% { transform: scale(1); }
}

#confirmationModal.show .modal-dialog {
    animation: modalPulse 0.3s ease-out;
}
</style>

<script>
// Confirmation Modal JavaScript
class ConfirmationModal {
    constructor() {
        this.modal = null;
        this.confirmCallback = null;
        this.init();
    }

    init() {
        // Initialize Bootstrap modal
        const modalElement = document.getElementById('confirmationModal');
        if (modalElement) {
            this.modal = new bootstrap.Modal(modalElement);
            this.bindEvents();
        }
    }

    bindEvents() {
        // Confirm button click
        document.getElementById('confirmActionBtn')?.addEventListener('click', () => {
            if (this.confirmCallback && typeof this.confirmCallback === 'function') {
                this.confirmCallback();
            }
            this.hide();
        });

        // Reset callback when modal is hidden
        document.getElementById('confirmationModal')?.addEventListener('hidden.bs.modal', () => {
            this.confirmCallback = null;
        });
    }

    show(options = {}) {
        const {
            title = 'Confirm Action',
            message = 'Are you sure you want to perform this action?',
            subtext = 'This action cannot be undone.',
            confirmText = 'Confirm',
            confirmClass = 'btn-danger',
            icon = 'fas fa-exclamation-triangle text-warning',
            onConfirm = null
        } = options;

        // Update modal content
        document.getElementById('confirmationModalLabel').textContent = title;
        document.getElementById('confirmationMessage').textContent = message;
        document.getElementById('confirmationSubtext').textContent = subtext;
        
        const confirmBtn = document.getElementById('confirmActionBtn');
        confirmBtn.textContent = confirmText;
        confirmBtn.className = `btn ${confirmClass}`;

        // Update icon
        const iconElement = document.querySelector('#confirmationModal .modal-body i');
        iconElement.className = icon;

        // Set callback
        this.confirmCallback = onConfirm;

        // Show modal
        if (this.modal) {
            this.modal.show();
        }
    }

    hide() {
        if (this.modal) {
            this.modal.hide();
        }
    }
}

// Global instance
window.confirmationModal = new ConfirmationModal();

// Global helper function
window.showConfirmation = function(options) {
    if (window.confirmationModal) {
        window.confirmationModal.show(options);
    }
};
</script>