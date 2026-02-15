const API_BASE_URL = 'http://localhost:8000/api';
const APP_NAME = 'Prezzto';
const VERSION = '1.0.0';

const ROUTES = {
    home: '/',
    login: '/pages/login.html',
    register: '/pages/register.html',
    dashboard: '/pages/dashboard.html',
    queue: '/pages/queue.html',
    branches: '/pages/branches.html',
    analytics: '/pages/analytics.html',
    reports: '/pages/reports.html',
    admin: '/pages/admin.html'
};

const MENU_CONFIG = {
    customer: [
        { name: 'Dashboard', icon: 'Dashboard', path: ROUTES.dashboard },
        { name: 'My Queue', icon: 'Queue', path: ROUTES.queue }
    ],
    staff: [
        { name: 'Dashboard', icon: 'Dashboard', path: ROUTES.dashboard },
        { name: 'Queue Management', icon: 'Queue', path: ROUTES.queue },
        { name: 'Orders', icon: 'Orders', path: '/pages/orders.html' }
    ],
    manager: [
        { name: 'Dashboard', icon: 'Dashboard', path: ROUTES.dashboard },
        { name: 'Queue Management', icon: 'Queue', path: ROUTES.queue },
        { name: 'Branches', icon: 'Branches', path: ROUTES.branches },
        { name: 'Analytics', icon: 'Analytics', path: ROUTES.analytics },
        { name: 'Reports', icon: 'Reports', path: ROUTES.reports }
    ],
    admin: [
        { name: 'Dashboard', icon: 'Dashboard', path: ROUTES.dashboard },
        { name: 'Restaurants', icon: 'Restaurants', path: '/pages/restaurants.html' },
        { name: 'Branches', icon: 'Branches', path: ROUTES.branches },
        { name: 'Users', icon: 'Users', path: '/pages/users.html' },
        { name: 'Analytics', icon: 'Analytics', path: ROUTES.analytics },
        { name: 'Admin Panel', icon: 'Admin', path: ROUTES.admin }
    ]
};

