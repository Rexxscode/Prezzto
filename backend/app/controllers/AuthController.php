<?php
namespace App\Controllers;

use App\Models\User;
use App\Models\Restaurant;
use App\Models\Branch;
use App\Models\Subscription;
use App\Helpers\ResponseHelper;
use Firebase\JWT\JWT;

class AuthController {
    public function login($request = null) {
        $request = $this->normalizeRequestData($request);
        $email = trim((string)($request['email'] ?? ''));
        
        // Validation
        if (empty($email)) {
            return ResponseHelper::error('Email is required', 400);
        }
        
        // Find user
        $user = User::where('email', $email);
        
        if (!$user) {
            return ResponseHelper::error('Account not found. Please register first.', 404);
        }
        
        if (!$user->is_active) {
            return ResponseHelper::error('Account is deactivated', 403);
        }
        
        // Generate JWT token
        $payload = [
            'iss' => JWT_CONFIG['issuer'],
            'aud' => JWT_CONFIG['audience'],
            'iat' => time(),
            'exp' => time() + JWT_CONFIG['expires_in'],
            'data' => [
                'user_id' => $user->id,
                'restaurant_id' => $user->restaurant_id,
                'branch_id' => $user->branch_id,
                'role' => $user->role,
                'email' => $user->email
            ]
        ];
        
        $token = JWT::encode($payload, JWT_CONFIG['secret_key'], 'HS256');
        
        // Update last login
        $user->last_login = date('Y-m-d H:i:s');
        $user->save();
        
        // Log audit
        \App\Models\AuditLog::create([
            'user_id' => $user->id,
            'restaurant_id' => $user->restaurant_id,
            'action' => 'LOGIN',
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? ''
        ]);
        
        return ResponseHelper::success([
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'restaurant_id' => $user->restaurant_id,
                'branch_id' => $user->branch_id
            ]
        ], 'Login successful');
    }
    
    public function register($request = null) {
        $request = $this->normalizeRequestData($request);
        
        $name = trim((string)($request['name'] ?? ''));
        $email = trim((string)($request['email'] ?? ''));
        $restaurantName = trim((string)($request['restaurant_name'] ?? ''));
        $phone = trim((string)($request['phone'] ?? ''));
        $address = trim((string)($request['address'] ?? ''));
        $branchName = trim((string)($request['branch_name'] ?? $restaurantName));

        if ($name === '' || $email === '' || $restaurantName === '' || $phone === '' || $address === '') {
            return ResponseHelper::error('Name, email, restaurant name, phone, and address are required', 400);
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ResponseHelper::error('Email format is invalid', 400);
        }

        if (User::where('email', $email)) {
            return ResponseHelper::error('Email already registered', 400);
        }

        try {
            $restaurant = new Restaurant();
            $restaurant->name = $restaurantName;
            $restaurant->address = $address;
            $restaurant->phone = $phone;
            $restaurant->email = $email;
            $restaurant->subscription_tier = 'free';
            $restaurant->subscription_status = 'active';
            $restaurant->max_branches = 1;
            $restaurant->max_users = 5;
            $restaurantId = $restaurant->save();

            if (!$restaurantId) {
                return ResponseHelper::error('Failed to create restaurant', 500);
            }

            $branch = new Branch();
            $branch->restaurant_id = $restaurantId;
            $branch->name = $branchName !== '' ? $branchName : $restaurantName;
            $branch->code = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $restaurant->name), 0, 3)) . '001';
            $branch->address = $address;
            $branch->phone = $phone;
            $branch->capacity = intval($request['capacity'] ?? 50);
            $branch->is_active = true;
            $branchId = $branch->save();

            if (!$branchId) {
                return ResponseHelper::error('Failed to create branch', 500);
            }

            $user = new User();
            $user->restaurant_id = $restaurantId;
            $user->branch_id = $branchId;
            $user->name = $name;
            $user->email = $email;
            $user->password = '';
            $user->role = 'manager';
            $user->phone = $phone;
            $user->is_active = true;
            $userId = $user->save();

            if (!$userId) {
                return ResponseHelper::error('Failed to create user', 500);
            }

            // Link owner now that user exists
            $restaurant->owner_id = $userId;
            $restaurant->save();

            $subscription = new Subscription();
            $subscription->restaurant_id = $restaurantId;
            $subscription->plan_name = 'Free Plan';
            $subscription->plan_tier = 'free';
            $subscription->price = 0;
            $subscription->billing_cycle = 'monthly';
            $subscription->start_date = date('Y-m-d');
            $subscription->end_date = date('Y-m-d', strtotime('+30 days'));
            $subscription->status = 'active';
            $subscription->auto_renew = true;
            $subscription->save();

            $payload = [
                'iss' => JWT_CONFIG['issuer'],
                'aud' => JWT_CONFIG['audience'],
                'iat' => time(),
                'exp' => time() + JWT_CONFIG['expires_in'],
                'data' => [
                    'user_id' => $user->id,
                    'restaurant_id' => $user->restaurant_id,
                    'branch_id' => $user->branch_id,
                    'role' => $user->role,
                    'email' => $user->email
                ]
            ];

            $token = JWT::encode($payload, JWT_CONFIG['secret_key'], 'HS256');

            \App\Models\AuditLog::create([
                'user_id' => $user->id,
                'restaurant_id' => $user->restaurant_id,
                'branch_id' => $user->branch_id,
                'action' => 'REGISTER'
            ]);

            return ResponseHelper::success([
                'token' => $token,
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'restaurant_id' => $user->restaurant_id,
                    'branch_id' => $user->branch_id
                ]
            ], 'Registration successful', 201);
        } catch (\Exception $e) {
            ResponseHelper::logError($e->getMessage(), ['context' => 'auth_register']);
            return ResponseHelper::error('Registration failed', 500);
        }
    }
    
    public function refreshToken($request = null) {
        $request = $this->normalizeRequestData($request);
        $auth = $GLOBALS['auth'] ?? null;

        if (!$auth || empty($auth->id)) {
            return ResponseHelper::unauthorized('Unauthorized');
        }

        $user = User::find($auth->id);
        if (!$user) {
            return ResponseHelper::notFound('User not found');
        }

        $payload = [
            'iss' => JWT_CONFIG['issuer'],
            'aud' => JWT_CONFIG['audience'],
            'iat' => time(),
            'exp' => time() + JWT_CONFIG['expires_in'],
            'data' => [
                'user_id' => $user->id,
                'restaurant_id' => $user->restaurant_id,
                'branch_id' => $user->branch_id,
                'role' => $user->role,
                'email' => $user->email
            ]
        ];

        return ResponseHelper::success([
            'token' => JWT::encode($payload, JWT_CONFIG['secret_key'], 'HS256')
        ], 'Token refreshed');
    }
    
    public function logout($request = null) {
        $request = $this->normalizeRequestData($request);
        // Client-side token removal
        return ResponseHelper::success([], 'Logout successful');
    }

    public function getProfile() {
        $auth = $GLOBALS['auth'] ?? null;
        if (!$auth || empty($auth->id)) {
            return ResponseHelper::unauthorized('Unauthorized');
        }

        $user = User::find($auth->id);
        if (!$user) {
            return ResponseHelper::notFound('User not found');
        }

        $userData = $user->toArray();
        return ResponseHelper::success($userData, 'Profile retrieved successfully');
    }

    private function normalizeRequestData($request) {
        if (is_array($request)) {
            return $request;
        }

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
}
