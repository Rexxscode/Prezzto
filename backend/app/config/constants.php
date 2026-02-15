<?php
/**
 * Application Constants
 */

// Role Constants
define('ROLE_ADMIN', 'admin');
define('ROLE_MANAGER', 'manager');
define('ROLE_STAFF', 'staff');
define('ROLE_CUSTOMER', 'customer');

// Role Hierarchy (higher number = higher privilege)
define('ROLE_HIERARCHY', [
    'customer' => 0,
    'staff' => 1,
    'manager' => 2,
    'admin' => 3
]);

// Queue Status Constants
define('QUEUE_STATUS_WAITING', 'waiting');
define('QUEUE_STATUS_SEATED', 'seated');
define('QUEUE_STATUS_SERVED', 'served');
define('QUEUE_STATUS_CANCELLED', 'cancelled');
define('QUEUE_STATUS_NO_SHOW', 'no-show');

// Order Status Constants
define('ORDER_STATUS_PENDING', 'pending');
define('ORDER_STATUS_PREPARING', 'preparing');
define('ORDER_STATUS_READY', 'ready');
define('ORDER_STATUS_DELIVERED', 'delivered');
define('ORDER_STATUS_CANCELLED', 'cancelled');

// Payment Status Constants
define('PAYMENT_STATUS_PENDING', 'pending');
define('PAYMENT_STATUS_PAID', 'paid');
define('PAYMENT_STATUS_REFUNDED', 'refunded');

// Payment Method Constants
define('PAYMENT_METHOD_CASH', 'cash');
define('PAYMENT_METHOD_CREDIT_CARD', 'credit_card');
define('PAYMENT_METHOD_DEBIT_CARD', 'debit_card');
define('PAYMENT_METHOD_ONLINE', 'online');

// Subscription Tier Constants
define('SUBSCRIPTION_TIER_FREE', 'free');
define('SUBSCRIPTION_TIER_BASIC', 'basic');
define('SUBSCRIPTION_TIER_PREMIUM', 'premium');
define('SUBSCRIPTION_TIER_ENTERPRISE', 'enterprise');

// Subscription Status Constants
define('SUBSCRIPTION_STATUS_ACTIVE', 'active');
define('SUBSCRIPTION_STATUS_EXPIRED', 'expired');
define('SUBSCRIPTION_STATUS_SUSPENDED', 'suspended');
define('SUBSCRIPTION_STATUS_CANCELLED', 'cancelled');

// Audit Action Constants
define('AUDIT_ACTION_LOGIN', 'LOGIN');
define('AUDIT_ACTION_LOGOUT', 'LOGOUT');
define('AUDIT_ACTION_USER_CREATED', 'USER_CREATED');
define('AUDIT_ACTION_USER_UPDATED', 'USER_UPDATED');
define('AUDIT_ACTION_USER_DELETED', 'USER_DELETED');
define('AUDIT_ACTION_BRANCH_CREATED', 'BRANCH_CREATED');
define('AUDIT_ACTION_BRANCH_UPDATED', 'BRANCH_UPDATED');
define('AUDIT_ACTION_BRANCH_DELETED', 'BRANCH_DELETED');
define('AUDIT_ACTION_QUEUE_ADDED', 'QUEUE_ADDED');
define('AUDIT_ACTION_QUEUE_STATUS_UPDATED', 'QUEUE_STATUS_UPDATED');
define('AUDIT_ACTION_QUEUE_DELETED', 'QUEUE_DELETED');
define('AUDIT_ACTION_ORDER_CREATED', 'ORDER_CREATED');
define('AUDIT_ACTION_ORDER_UPDATED', 'ORDER_UPDATED');
define('AUDIT_ACTION_ORDER_DELETED', 'ORDER_DELETED');
define('AUDIT_ACTION_EXPENSE_CREATED', 'EXPENSE_CREATED');
define('AUDIT_ACTION_EXPENSE_UPDATED', 'EXPENSE_UPDATED');
define('AUDIT_ACTION_EXPENSE_DELETED', 'EXPENSE_DELETED');

// Pagination Constants
define('DEFAULT_PAGE_SIZE', 20);
define('MAX_PAGE_SIZE', 100);

// Date Format Constants
define('DATE_FORMAT', 'Y-m-d');
define('DATETIME_FORMAT', 'Y-m-d H:i:s');
define('TIME_FORMAT', 'H:i:s');
define('DISPLAY_DATE_FORMAT', 'M d, Y');
define('DISPLAY_DATETIME_FORMAT', 'M d, Y h:i A');

// Timezone Constant
define('APP_TIMEZONE', getenv('APP_TIMEZONE') ?: 'Asia/Jakarta');

// Currency Constants
define('CURRENCY_CODE', 'IDR');
define('CURRENCY_SYMBOL', 'Rp');

// File Upload Constants
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif', 'webp']);
define('ALLOWED_DOCUMENT_EXTENSIONS', ['pdf', 'doc', 'docx', 'xls', 'xlsx']);

// Queue Number Format Constants
define('QUEUE_NUMBER_PREFIX_LENGTH', 3);
define('QUEUE_NUMBER_DATE_LENGTH', 6);
define('QUEUE_NUMBER_SEQUENCE_LENGTH', 3);

// Wait Time Constants
define('DEFAULT_ESTIMATED_WAIT_TIME', 15); // in minutes
define('WAIT_TIME_BUFFER_MINUTES', 10); // buffer for overdue detection

// Analytics Cache Constants
define('ANALYTICS_CACHE_TTL', 3600); // 1 hour in seconds
define('ANALYTICS_CACHE_LONG_TTL', 86400); // 24 hours in seconds

// Notification Constants
define('NOTIFICATION_QUEUE_UPDATE', 'queue_update');
define('NOTIFICATION_ORDER_UPDATE', 'order_update');
define('NOTIFICATION_LOW_STOCK', 'low_stock');
define('NOTIFICATION_SUBSCRIPTION_EXPIRING', 'subscription_expiring');

// Email Constants
define('EMAIL_FROM_NAME', getenv('EMAIL_FROM_NAME') ?: 'Prezzto');
define('EMAIL_FROM_ADDRESS', getenv('EMAIL_FROM_ADDRESS') ?: 'noreply@restaurantplatform.com');

// API Response Constants
define('API_SUCCESS', 'success');
define('API_ERROR', 'error');
define('API_UNAUTHORIZED', 'unauthorized');
define('API_FORBIDDEN', 'forbidden');
define('API_NOT_FOUND', 'not_found');
define('API_VALIDATION_ERROR', 'validation_error');

// HTTP Status Codes
define('HTTP_OK', 200);
define('HTTP_CREATED', 201);
define('HTTP_BAD_REQUEST', 400);
define('HTTP_UNAUTHORIZED', 401);
define('HTTP_FORBIDDEN', 403);
define('HTTP_NOT_FOUND', 404);
define('HTTP_UNPROCESSABLE_ENTITY', 422);
define('HTTP_INTERNAL_SERVER_ERROR', 500);

// Application Version
define('APP_VERSION', '1.0.0');
define('APP_NAME', 'Prezzto');

// Session Constants
define('SESSION_LIFETIME', 86400); // 24 hours in seconds

// JWT Constants
define('JWT_ISSUER', 'RestaurantPlatformAPI');
define('JWT_AUDIENCE', 'RestaurantPlatformClient');
define('JWT_EXPIRES_IN', 86400); // 24 hours
define('JWT_REFRESH_EXPIRES_IN', 604800); // 7 days

// Branch Constants
define('DEFAULT_BRANCH_CAPACITY', 50);
define('MAX_BRANCHES_FREE_TIER', 1);
define('MAX_BRANCHES_BASIC_TIER', 3);
define('MAX_BRANCHES_PREMIUM_TIER', 10);
define('MAX_BRANCHES_ENTERPRISE_TIER', -1); // Unlimited

// User Constants
define('MAX_USERS_FREE_TIER', 5);
define('MAX_USERS_BASIC_TIER', 10);
define('MAX_USERS_PREMIUM_TIER', 25);
define('MAX_USERS_ENTERPRISE_TIER', -1); // Unlimited

// Expense Categories
define('EXPENSE_CATEGORIES', [
    'food_supplies' => 'Food Supplies',
    'beverage_supplies' => 'Beverage Supplies',
    'utilities' => 'Utilities',
    'rent' => 'Rent',
    'salaries' => 'Salaries',
    'marketing' => 'Marketing',
    'maintenance' => 'Maintenance',
    'equipment' => 'Equipment',
    'other' => 'Other'
]);

// Analytics Metric Types
define('METRIC_TYPE_REVENUE', 'revenue');
define('METRIC_TYPE_ORDERS', 'orders');
define('METRIC_TYPE_CUSTOMERS', 'customers');
define('METRIC_TYPE_PROFIT', 'profit');
define('METRIC_TYPE_EXPENSES', 'expenses');

// Report Types
define('REPORT_TYPE_DAILY', 'daily');
define('REPORT_TYPE_WEEKLY', 'weekly');
define('REPORT_TYPE_MONTHLY', 'monthly');
define('REPORT_TYPE_YEARLY', 'yearly');
define('REPORT_TYPE_CUSTOM', 'custom');

// Export Formats
define('EXPORT_FORMAT_CSV', 'csv');
define('EXPORT_FORMAT_EXCEL', 'excel');
define('EXPORT_FORMAT_PDF', 'pdf');

// Cache Keys
define('CACHE_KEY_PREFIX', 'restaurant_platform:');
define('CACHE_KEY_USER_PERMISSIONS', CACHE_KEY_PREFIX . 'user_permissions:');
define('CACHE_KEY_BRANCH_STATS', CACHE_KEY_PREFIX . 'branch_stats:');
define('CACHE_KEY_ANALYTICS', CACHE_KEY_PREFIX . 'analytics:');

// Error Messages
define('ERROR_UNAUTHORIZED', 'Unauthorized access');
define('ERROR_FORBIDDEN', 'Insufficient permissions');
define('ERROR_NOT_FOUND', 'Resource not found');
define('ERROR_VALIDATION_FAILED', 'Validation failed');
define('ERROR_INTERNAL_SERVER', 'Internal server error');
define('ERROR_DATABASE_CONNECTION', 'Database connection failed');

// Success Messages
define('SUCCESS_CREATED', 'Resource created successfully');
define('SUCCESS_UPDATED', 'Resource updated successfully');
define('SUCCESS_DELETED', 'Resource deleted successfully');
define('SUCCESS_RETRIEVED', 'Resource retrieved successfully');

// Configuration Array
return [
    'roles' => [
        ROLE_ADMIN,
        ROLE_MANAGER,
        ROLE_STAFF,
        ROLE_CUSTOMER
    ],
    'queue_statuses' => [
        QUEUE_STATUS_WAITING,
        QUEUE_STATUS_SEATED,
        QUEUE_STATUS_SERVED,
        QUEUE_STATUS_CANCELLED,
        QUEUE_STATUS_NO_SHOW
    ],
    'order_statuses' => [
        ORDER_STATUS_PENDING,
        ORDER_STATUS_PREPARING,
        ORDER_STATUS_READY,
        ORDER_STATUS_DELIVERED,
        ORDER_STATUS_CANCELLED
    ],
    'payment_methods' => [
        PAYMENT_METHOD_CASH,
        PAYMENT_METHOD_CREDIT_CARD,
        PAYMENT_METHOD_DEBIT_CARD,
        PAYMENT_METHOD_ONLINE
    ],
    'subscription_tiers' => [
        SUBSCRIPTION_TIER_FREE,
        SUBSCRIPTION_TIER_BASIC,
        SUBSCRIPTION_TIER_PREMIUM,
        SUBSCRIPTION_TIER_ENTERPRISE
    ],
    'expense_categories' => EXPENSE_CATEGORIES,
    'max_file_size' => MAX_FILE_SIZE,
    'default_page_size' => DEFAULT_PAGE_SIZE,
    'app_timezone' => APP_TIMEZONE,
    'currency' => [
        'code' => CURRENCY_CODE,
        'symbol' => CURRENCY_SYMBOL
    ],
    'version' => APP_VERSION,
    'name' => APP_NAME
];
