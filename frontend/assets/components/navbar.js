class Navbar {
    static init() {
        this.setupEventListeners();
        this.updateUserInfo();
    }
    
    static setupEventListeners() {
        // Mobile menu toggle
        const mobileMenuBtn = document.getElementById('mobile-menu-btn');
        const mobileMenu = document.getElementById('mobile-menu');
        
        if (mobileMenuBtn && mobileMenu) {
            mobileMenuBtn.addEventListener('click', () => {
                mobileMenu.classList.toggle('show');
            });
        }
        
        // Close mobile menu when clicking outside
        document.addEventListener('click', (e) => {
            if (mobileMenu && mobileMenu.classList.contains('show')) {
                if (!e.target.closest('#mobile-menu') && !e.target.closest('#mobile-menu-btn')) {
                    mobileMenu.classList.remove('show');
                }
            }
        });
        
        // Search functionality
        const searchInput = document.getElementById('search-input');
        if (searchInput) {
            searchInput.addEventListener('input', this.debounce((e) => {
                this.handleSearch(e.target.value);
            }, 300));
        }
        
        // Notification bell
        const notificationBell = document.getElementById('notification-bell');
        if (notificationBell) {
            notificationBell.addEventListener('click', (e) => {
                e.stopPropagation();
                this.toggleNotifications();
            });
        }
        
        // Close notifications when clicking outside
        document.addEventListener('click', (e) => {
            const notifications = document.getElementById('notifications-dropdown');
            if (notifications && notifications.classList.contains('show')) {
                if (!e.target.closest('#notifications-dropdown') && !e.target.closest('#notification-bell')) {
                    notifications.classList.remove('show');
                }
            }
        });
        
        // User menu
        const userMenuBtn = document.getElementById('user-menu-btn');
        const userMenu = document.getElementById('user-menu');
        
        if (userMenuBtn && userMenu) {
            userMenuBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                userMenu.classList.toggle('show');
            });
        }
        
        // Close user menu when clicking outside
        document.addEventListener('click', (e) => {
            if (userMenu && userMenu.classList.contains('show')) {
                if (!e.target.closest('#user-menu') && !e.target.closest('#user-menu-btn')) {
                    userMenu.classList.remove('show');
                }
            }
        });
    }
    
    static updateUserInfo() {
        const user = AuthService.getUser();
        if (!user) return;
        
        // Update user name
        const userNameEl = document.getElementById('user-name');
        if (userNameEl) {
            userNameEl.textContent = user.name;
        }
        
        // Update user role badge
        const userRoleEl = document.getElementById('user-role');
        if (userRoleEl) {
            userRoleEl.textContent = user.role.toUpperCase();
            userRoleEl.className = `role-badge role-${user.role}`;
        }
        
        // Update avatar initials
        const avatarEl = document.getElementById('user-avatar');
        if (avatarEl) {
            const initials = user.name.split(' ').map(n => n[0]).join('').substring(0, 2).toUpperCase();
            avatarEl.textContent = initials;
        }
    }
    
    static handleSearch(query) {
        if (query.length > 2) {
            // Implement search logic here
            console.log('Searching for:', query);
            // This could trigger API call or filter local data
        }
    }
    
    static toggleNotifications() {
        const dropdown = document.getElementById('notifications-dropdown');
        if (dropdown) {
            dropdown.classList.toggle('show');
            this.loadNotifications();
        }
    }
    
    static async loadNotifications() {
        // Load notifications from API or local storage
        const notifications = [
            { id: 1, message: 'New queue added', time: '2 minutes ago', read: false },
            { id: 2, message: 'Order #1234 completed', time: '10 minutes ago', read: true },
            { id: 3, message: 'Low stock alert', time: '1 hour ago', read: false }
        ];
        
        const container = document.getElementById('notifications-list');
        if (!container) return;
        
        if (notifications.length === 0) {
            container.innerHTML = '<p class="text-gray-500 text-center py-4">No notifications</p>';
            return;
        }
        
        let html = '';
        notifications.forEach(notification => {
            html += `
                <div class="notification-item ${notification.read ? '' : 'unread'}">
                    <div class="notification-content">
                        <p class="notification-message">${notification.message}</p>
                        <span class="notification-time">${notification.time}</span>
                    </div>
                </div>
            `;
        });
        
        container.innerHTML = html;
        
        // Update notification count
        const unreadCount = notifications.filter(n => !n.read).length;
        const badge = document.getElementById('notification-badge');
        if (badge) {
            if (unreadCount > 0) {
                badge.textContent = unreadCount > 9 ? '9+' : unreadCount;
                badge.style.display = 'block';
            } else {
                badge.style.display = 'none';
            }
        }
    }
    
    static logout() {
        AuthService.logout();
    }
    
    static debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }
}

// Initialize navbar when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    Navbar.init();
});