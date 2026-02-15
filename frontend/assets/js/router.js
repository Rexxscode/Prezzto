class Router {
    static routes = {};
    static notFoundHandler = null;
    
    static init() {
        // Handle initial page load
        this.handleRoute();
        
        // Handle browser navigation
        window.addEventListener('popstate', () => {
            this.handleRoute();
        });
    }
    
    static addRoute(path, handler) {
        this.routes[path] = handler;
    }
    
    static setNotFound(handler) {
        this.notFoundHandler = handler;
    }
    
    static navigate(path, state = {}) {
        // Update browser history
        window.history.pushState(state, '', path);
        
        // Handle the route
        this.handleRoute();
    }
    
    static handleRoute() {
        const path = window.location.pathname;
        
        // Find matching route
        const handler = this.routes[path] || this.notFoundHandler;
        
        if (handler) {
            handler();
        }
    }
    
    static redirect(path) {
        window.location.href = path;
    }
}

// Initialize router on page load
document.addEventListener('DOMContentLoaded', () => {
    Router.init();
});