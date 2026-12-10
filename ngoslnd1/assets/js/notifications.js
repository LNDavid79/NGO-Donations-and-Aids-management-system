// Create assets/js/notifications.js
class NotificationManager {
    constructor() {
        this.checkInterval = 30000; // 30 seconds
        this.lastCheck = 0;
        this.init();
    }

    init() {
        // Check notifications on page load
        this.checkNotifications();
        
        // Set up periodic checking
        setInterval(() => this.checkNotifications(), this.checkInterval);
        
        // Set up click handler for notification bell
        $(document).on('click', '.notification-bell', (e) => {
            this.toggleNotificationsPanel();
        });
        
        // Mark as read when clicked
        $(document).on('click', '.notification-item', (e) => {
            const notificationId = $(e.currentTarget).data('id');
            if (notificationId) {
                this.markAsRead(notificationId);
            }
        });
    }

    async checkNotifications() {
        try {
            const response = await fetch(`/api/notifications.php?action=count&_=${Date.now()}`);
            const data = await response.json();
            
            if (data.count !== undefined) {
                this.updateNotificationCount(data.count);
            }
        } catch (error) {
            console.error('Error checking notifications:', error);
        }
    }

    updateNotificationCount(count) {
        const $badge = $('.notification-badge');
        if (count > 0) {
            $badge.text(count > 99 ? '99+' : count).show();
        } else {
            $badge.hide();
        }
    }

    async loadNotifications() {
        try {
            const response = await fetch(`/api/notifications.php?action=recent&limit=10&_=${Date.now()}`);
            const data = await response.json();
            
            if (data.notifications) {
                this.displayNotifications(data.notifications);
            }
        } catch (error) {
            console.error('Error loading notifications:', error);
        }
    }

    displayNotifications(notifications) {
        const $container = $('.notifications-panel .list-group');
        $container.empty();
        
        if (notifications.length === 0) {
            $container.append('<div class="list-group-item text-center text-muted">No notifications</div>');
            return;
        }
        
        notifications.forEach(notif => {
            const isUnread = !notif.is_read;
            const itemClass = isUnread ? 'list-group-item-unread' : '';
            
            $container.append(`
                <div class="list-group-item notification-item ${itemClass}" data-id="${notif.id}">
                    <div class="d-flex justify-content-between">
                        <h6 class="mb-1">${this.escapeHtml(notif.title)}</h6>
                        <small class="text-muted">${notif.created_at}</small>
                    </div>
                    <p class="mb-1">${this.escapeHtml(notif.message)}</p>
                    <small class="text-muted">From: ${this.escapeHtml(notif.sender || 'System')}</small>
                </div>
            `);
        });
    }

    async markAsRead(notificationId) {
        try {
            const formData = new FormData();
            formData.append('notification_id', notificationId);
            
            await fetch('/api/notifications.php?action=mark_read', {
                method: 'POST',
                body: formData
            });
            
            // Update UI
            $(`.notification-item[data-id="${notificationId}"]`).removeClass('list-group-item-unread');
            this.checkNotifications(); // Update count
        } catch (error) {
            console.error('Error marking notification as read:', error);
        }
    }

    async markAllAsRead() {
        try {
            await fetch('/api/notifications.php?action=mark_all_read', {
                method: 'POST'
            });
            
            // Update UI
            $('.notification-item').removeClass('list-group-item-unread');
            this.checkNotifications(); // Update count
        } catch (error) {
            console.error('Error marking all notifications as read:', error);
        }
    }

    toggleNotificationsPanel() {
        const $panel = $('.notifications-panel');
        if ($panel.is(':visible')) {
            $panel.hide();
        } else {
            $panel.show();
            this.loadNotifications();
        }
    }

    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
}

// Initialize when document is ready
$(document).ready(() => {
    window.notificationManager = new NotificationManager();
});