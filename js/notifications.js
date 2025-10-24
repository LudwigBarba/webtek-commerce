class NotificationManager {
    constructor() {
        this.dropdownContainer = document.querySelector('.notifications-container');
        this.countBadge = document.querySelector('.notification-count');
        this.dropdownButton = document.querySelector('#notificationDropdown');
        // If essential elements are missing, avoid initializing to prevent errors on pages
        if (!this.dropdownContainer || !this.countBadge || !this.dropdownButton) {
            this.disabled = true;
            return;
        }
        this.loadNotifications();
        this.setupPolling();
        this.setupTimeUpdater();
        this.setupDropdownListener();
    }

    setupPolling() {
        // Check for new notifications every 30 seconds
        setInterval(() => this.loadNotifications(), 30000);
    }

    setupTimeUpdater() {
        // Update timestamps every minute
        setInterval(() => this.updateAllTimestamps(), 60000);
    }

    setupDropdownListener() {
        if (this.disabled) return;
        this.dropdownButton.addEventListener('click', () => {
            // Toggle the 'show' class to animate dropdown opening
            this.dropdownContainer.classList.toggle('show');
    
            // Immediately hide the badge when clicking the dropdown
            this.updateCount(0);
    
            // Mark notifications as read in the backend
            fetch('modules/mark_notifications_read.php')
                .then(response => response.json())
                .then(data => {
                    if (!data.success) {
                        console.error('Failed to mark notifications as read');
                    }
                })
                .catch(error => console.error('Error marking notifications as read:', error));
        });
    }
    

    timeAgo(datetime) {
        const now = new Date();
        const date = new Date(datetime);
        const diff = Math.floor((now - date) / 1000); // Difference in seconds

        if (diff < 60) return 'just now';
        if (diff < 3600) {
            const mins = Math.floor(diff / 60);
            return `${mins} ${mins === 1 ? 'min' : 'mins'} ago`;
        }
        if (diff < 86400) {
            const hours = Math.floor(diff / 3600);
            return `${hours} ${hours === 1 ? 'hour' : 'hours'} ago`;
        }
        if (diff < 604800) {
            const days = Math.floor(diff / 86400);
            return `${days} ${days === 1 ? 'day' : 'days'} ago`;
        }
        // If older than a week, return the actual date
        return date.toLocaleDateString();
    }

    updateAllTimestamps() {
        if (this.disabled) return;
        const timestamps = this.dropdownContainer.querySelectorAll('.notification-time');
        timestamps.forEach(timestamp => {
            const datetime = timestamp.getAttribute('data-time');
            timestamp.textContent = this.timeAgo(datetime);
        });
    }

    addNotification(notification) {
        if (this.disabled) return;
        const notifElement = document.createElement('div');
        notifElement.className = `dropdown-item d-flex align-items-center ${notification.is_read ? '' : 'unread'}`;
        
        const photoHtml = notification.from_user_photo 
            ? `<img src="data:image/jpeg;base64,${notification.from_user_photo}" 
                   class="rounded-circle me-2" 
                   style="width: 40px; height: 40px; object-fit: cover;">`
            : `<img src="IMG2/pfp.svg" 
                   class="rounded-circle me-2" 
                   style="width: 40px; height: 40px; object-fit: cover; background-color: white;">`;
        
        notifElement.innerHTML = `
            ${photoHtml}
            <div class="flex-grow-1">
                <div>${notification.message}</div>
                <small class="text-muted notification-time" data-time="${notification.created_at}">
                    ${this.timeAgo(notification.created_at)}
                </small>
            </div>
        `;

        notifElement.addEventListener('click', (e) => {
            // Remove clicked class from all items
            document.querySelectorAll('.dropdown-item').forEach(item => {
                item.classList.remove('clicked');
            });
            
            // Add clicked class to current item
            notifElement.classList.add('clicked');
            
            // Navigate after a small delay to show the click effect
            setTimeout(() => {
                // Store the comment ID in localStorage before redirecting
                localStorage.setItem('scrollToComment', notification.comment_id);
                // Redirect with highlight_comment in the URL
                window.location.href = `CONTACT.php?post_id=${notification.post_id}&highlight_comment=${notification.comment_id}`;
            }, 150);
        });

    this.dropdownContainer.insertBefore(notifElement, this.dropdownContainer.firstChild);
        
        // Animate the notification entry
        requestAnimationFrame(() => {
            notifElement.style.opacity = '1';
            notifElement.style.transform = 'translateY(0)';
        });
    }

    loadNotifications() {
        if (this.disabled) return;
        fetch('modules/get_notifications.php')
            .then(response => response.json())
            .then(notifications => {
                this.dropdownContainer.innerHTML = '';
                notifications.forEach(notification => this.addNotification(notification));
                this.updateCount(notifications.filter(n => !n.is_read).length);
            })
            .catch(error => console.error('Error loading notifications:', error));
    }

    updateCount(count) {
        if (this.disabled) return;
        if (count > 0) {
            this.countBadge.style.display = 'block';
            this.countBadge.classList.add('show');
            this.countBadge.textContent = count;
        } else {
            this.countBadge.style.display = 'none';
            this.countBadge.classList.remove('show');
        }
    }
}

// Initialize when document is ready
document.addEventListener('DOMContentLoaded', () => {
    new NotificationManager();
});