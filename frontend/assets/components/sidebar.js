class Sidebar {
    static init() {
        this.renderSidebar();
        this.setupEventListeners();
    }
    
    static renderSidebar() {
        const sidebar = document.getElementById('sidebar');
        if (!sidebar) return;
        
        const user = AuthService.getUser();
        if (!user) return;
        
        const menuItems = MENU_CONFIG[user.role] || MENU_CONFIG.customer;
        
        let html = `
            <div class="sidebar-header">
                <h3>${APP_NAME}</h3>
                <p class="version">v${VERSION}</p>
            </div>
            <nav class="sidebar-nav">
                <ul>
        `;
        
        menuItems.forEach(item => {
            const iconText = (item.icon || item.name || '?').toString().charAt(0).toUpperCase();
            html += `
                <li>
                    <a href="${item.path}" class="nav-link">
                        <span class="nav-icon" aria-hidden="true">${iconText}</span>
                        <span class="nav-text">${item.name}</span>
                    </a>
                </li>
            `;
        });
        
        html += `
                </ul>
            </nav>
            <div class="sidebar-footer">
                <p class="user-role">${user.role.toUpperCase()}</p>
            </div>
        `;
        
        sidebar.innerHTML = html;
        
        // Highlight active link
        this.highlightActiveLink();
    }
    
    static highlightActiveLink() {
        const currentPath = window.location.pathname;
        const links = document.querySelectorAll('.nav-link');
        
        links.forEach(link => {
            const href = link.getAttribute('href');
            if (href === currentPath || currentPath.endsWith(href)) {
                link.classList.add('active');
            } else {
                link.classList.remove('active');
            }
        });
    }
    
    static setupEventListeners() {
        // Reserved for future sidebar interactions.
    }
}
