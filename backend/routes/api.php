<?php
require_once __DIR__ . '/../vendor/autoload.php';

use App\Middleware\AuthMiddleware;
use App\Middleware\TenantMiddleware;
use App\Middleware\RoleMiddleware;
use App\Controllers\AuthController;
use App\Controllers\UserController;
use App\Controllers\RestaurantController;
use App\Controllers\BranchController;
use App\Controllers\QueueController;
use App\Controllers\OrderController;
use App\Controllers\AnalyticsController;
use App\Controllers\AdminController;

header('Content-Type: application/json');
$allowedOrigin = getenv('FRONTEND_URL') ?: 'http://localhost:3000';
header('Access-Control-Allow-Origin: ' . $allowedOrigin);
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Route definitions
$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = str_replace('/api', '', $path);
$requestData = getRequestData();

function getRequestData() {
    if (!empty($_POST)) {
        return $_POST;
    }

    $rawBody = file_get_contents('php://input');
    if (!$rawBody) {
        return [];
    }

    $jsonData = json_decode($rawBody, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($jsonData)) {
        return $jsonData;
    }

    parse_str($rawBody, $formData);
    return is_array($formData) ? $formData : [];
}

// Public routes
if ($path === '/auth/login' && $method === 'POST') {
    echo json_encode((new AuthController())->login($requestData));
    exit;
}

if ($path === '/auth/register' && $method === 'POST') {
    echo json_encode((new AuthController())->register($requestData));
    exit;
}

// Protected routes - require authentication
AuthMiddleware::handle();

// Apply tenant isolation middleware
TenantMiddleware::handle();

// Route mapping
$routes = [
    // Auth routes
    'GET /auth/me' => [AuthController::class, 'getProfile'],
    'POST /auth/logout' => [AuthController::class, 'logout'],
    'POST /auth/refresh' => [AuthController::class, 'refreshToken'],
    
    // User routes
    'GET /users' => [UserController::class, 'index'],
    'GET /users/{id}' => [UserController::class, 'show'],
    'POST /users' => [UserController::class, 'store'],
    'PUT /users/{id}' => [UserController::class, 'update'],
    'DELETE /users/{id}' => [UserController::class, 'destroy'],
    
    // Restaurant routes
    'GET /restaurants' => [RestaurantController::class, 'index'],
    'GET /restaurants/{id}' => [RestaurantController::class, 'show'],
    'PUT /restaurants/{id}' => [RestaurantController::class, 'update'],
    
    // Branch routes
    'GET /branches' => [BranchController::class, 'index'],
    'GET /branches/{id}' => [BranchController::class, 'show'],
    'POST /branches' => [BranchController::class, 'store'],
    'PUT /branches/{id}' => [BranchController::class, 'update'],
    'DELETE /branches/{id}' => [BranchController::class, 'destroy'],
    
    // Queue routes
    'GET /queues' => [QueueController::class, 'index'],
    'GET /queues/stats' => [QueueController::class, 'getStats'],
    'GET /queues/{id}' => [QueueController::class, 'show'],
    'POST /queues' => [QueueController::class, 'store'],
    'PUT /queues/{id}' => [QueueController::class, 'update'],
    'PUT /queues/{id}/status' => [QueueController::class, 'updateStatus'],
    'DELETE /queues/{id}' => [QueueController::class, 'destroy'],
    
    // Order routes
    'GET /orders' => [OrderController::class, 'index'],
    'GET /orders/{id}' => [OrderController::class, 'show'],
    'POST /orders' => [OrderController::class, 'store'],
    'PUT /orders/{id}' => [OrderController::class, 'update'],
    'DELETE /orders/{id}' => [OrderController::class, 'destroy'],
    
    // Analytics routes
    'GET /analytics/revenue' => [AnalyticsController::class, 'getRevenue'],
    'GET /analytics/branches/ranking' => [AnalyticsController::class, 'getBranchRanking'],
    'GET /analytics/busy-hours' => [AnalyticsController::class, 'getBusyHours'],
    'GET /analytics/bottlenecks' => [AnalyticsController::class, 'detectBottlenecks'],
    'GET /analytics/profit' => [AnalyticsController::class, 'getProfitPerBranch'],
    
    // Admin routes (role-based)
    'GET /admin/users' => [RoleMiddleware::class, 'adminOnly', AdminController::class, 'getUsers'],
    'GET /admin/restaurants' => [RoleMiddleware::class, 'adminOnly', AdminController::class, 'getRestaurants'],
    'PUT /admin/users/{id}/status' => [RoleMiddleware::class, 'adminOnly', AdminController::class, 'updateUserStatus'],
];

// Route matching and execution
foreach ($routes as $route => $handler) {
    $routeParts = explode(' ', $route);
    $routeMethod = $routeParts[0];
    $routePath = $routeParts[1];
    
    // Convert route path to regex pattern
    $pattern = '#^' . preg_replace('/\{[^}]+\}/', '([^/]+)', $routePath) . '$#';
    
    if ($method === $routeMethod && preg_match($pattern, $path, $matches)) {
        array_shift($matches); // Remove full match
        
        // Handle middleware in handler definition
        if (is_array($handler) && $handler[0] === RoleMiddleware::class) {
            $middlewareMethod = $handler[1];
            $controllerClass = $handler[2];
            $controllerMethod = $handler[3];
            
            // Apply role middleware
            RoleMiddleware::$middlewareMethod();
            
            // Execute controller method
            $controller = new $controllerClass();
            $reflectionMethod = new \ReflectionMethod($controller, $controllerMethod);
            if ($reflectionMethod->getNumberOfParameters() > count($matches)) {
                $matches[] = $requestData;
            }
            echo json_encode(call_user_func_array([$controller, $controllerMethod], $matches));
        } else {
            $controller = new $handler[0]();
            $reflectionMethod = new \ReflectionMethod($controller, $handler[1]);
            if ($reflectionMethod->getNumberOfParameters() > count($matches)) {
                $matches[] = $requestData;
            }
            echo json_encode(call_user_func_array([$controller, $handler[1]], $matches));
        }
        
        exit;
    }
}

// 404 Not Found
http_response_code(404);
echo json_encode([
    'status' => 'error',
    'message' => 'Route not found'
]);
