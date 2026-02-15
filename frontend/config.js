const express = require('express');
const path = require('path');

const app = express();
const PORT = 3000;

/* ===============================
   API & App Configuration
================================ */
const API_BASE_URL = 'http://localhost:8000/api';
const APP_NAME = 'Prezzto';
const VERSION = '1.0.0';

/* ===============================
   Role-based Menu Configuration
================================ */
const MENU_CONFIG = {
    customer: [
        { name: 'Dashboard', icon: 'Dashboard', path: '/pages/dashboard.html' },
        { name: 'My Queue', icon: 'Queue', path: '/pages/queue.html' }
    ],
    staff: [
        { name: 'Dashboard', icon: 'Dashboard', path: '/pages/dashboard.html' },
        { name: 'Queue Management', icon: 'Queue', path: '/pages/queue.html' },
        { name: 'Orders', icon: 'Orders', path: '/pages/orders.html' }
    ],
    manager: [
        { name: 'Dashboard', icon: 'Dashboard', path: '/pages/dashboard.html' },
        { name: 'Queue Management', icon: 'Queue', path: '/pages/queue.html' },
        { name: 'Branches', icon: 'Branches', path: '/pages/branches.html' },
        { name: 'Analytics', icon: 'Analytics', path: '/pages/analytics.html' },
        { name: 'Reports', icon: 'Reports', path: '/pages/reports.html' }
    ],
    admin: [
        { name: 'Dashboard', icon: 'Dashboard', path: '/pages/dashboard.html' },
        { name: 'Restaurants', icon: 'Restaurants', path: '/pages/restaurants.html' },
        { name: 'Branches', icon: 'Branches', path: '/pages/branches.html' },
        { name: 'Users', icon: 'Users', path: '/pages/users.html' },
        { name: 'Analytics', icon: 'Analytics', path: '/pages/analytics.html' },
        { name: 'Admin Panel', icon: 'Admin', path: '/pages/admin.html' }
    ]
};

/* ===============================
   Other Config
================================ */
const CHART_CONFIG = {
    colors: {
        primary: '#3B82F6',
        secondary: '#10B981',
        success: '#10B981',
        warning: '#F59E0B',
        danger: '#EF4444',
        info: '#3B82F6'
    },
    fontFamily: "'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto"
};

const NOTIFICATION_CONFIG = {
    duration: 3000,
    position: 'top-right'
};

/* ===============================
   Express Setup
================================ */

// Serve static files (HTML, CSS, JS)
app.use(express.static(path.join(__dirname)));

// Backward-compatible route aliases for moved pages.
const routeAliases = {
    '/login': '/pages/login.html',
    '/login.html': '/pages/login.html',
    '/register': '/pages/register.html',
    '/register.html': '/pages/register.html',
    '/dashboard': '/pages/dashboard.html',
    '/dashboard.html': '/pages/dashboard.html',
    '/queue': '/pages/queue.html',
    '/queue.html': '/pages/queue.html',
    '/analytics': '/pages/analytics.html',
    '/analytics.html': '/pages/analytics.html',
    '/reports': '/pages/reports.html',
    '/reports.html': '/pages/reports.html',
    '/branches': '/pages/branches.html',
    '/branches.html': '/pages/branches.html',
    '/admin': '/pages/admin.html',
    '/admin.html': '/pages/admin.html'
};

Object.entries(routeAliases).forEach(([route, target]) => {
    app.get(route, (req, res) => {
        res.sendFile(path.join(__dirname, target));
    });
});

// Optional: expose config as API endpoint
app.get('/config', (req, res) => {
    res.json({
        APP_NAME,
        VERSION,
        API_BASE_URL,
        MENU_CONFIG,
        CHART_CONFIG,
        NOTIFICATION_CONFIG
    });
});

// Start server
app.listen(PORT, () => {
    console.log(`Frontend running at http://localhost:${PORT}`);
});
