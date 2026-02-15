<?php
namespace App\Middleware;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class AuthMiddleware {
    public static function handle() {
        $token = self::getBearerToken();
        
        if (!$token) {
            http_response_code(401);
            echo json_encode([
                'status' => 'error',
                'message' => 'Unauthorized: No token provided'
            ]);
            exit;
        }
        
        try {
            $decoded = JWT::decode($token, new Key(JWT_CONFIG['secret_key'], 'HS256'));
            
            // Verify issuer and audience
            if ($decoded->iss !== JWT_CONFIG['issuer'] || $decoded->aud !== JWT_CONFIG['audience']) {
                throw new \Exception('Invalid token');
            }
            
            // Store user info in global auth object
            $GLOBALS['auth'] = (object) [
                'id' => $decoded->data->user_id,
                'restaurant_id' => $decoded->data->restaurant_id,
                'branch_id' => $decoded->data->branch_id ?? null,
                'role' => $decoded->data->role,
                'email' => $decoded->data->email
            ];
            
        } catch (\Exception $e) {
            http_response_code(401);
            echo json_encode([
                'status' => 'error',
                'message' => 'Invalid or expired token: ' . $e->getMessage()
            ]);
            exit;
        }
    }
    
    private static function getBearerToken() {
        $headers = [];
        if (function_exists('getallheaders')) {
            $headers = getallheaders();
        } elseif (function_exists('apache_request_headers')) {
            $headers = apache_request_headers();
        }

        if (isset($headers['Authorization'])) {
            if (preg_match('/Bearer\s(\S+)/', $headers['Authorization'], $matches)) {
                return $matches[1];
            }
        }

        if (isset($headers['authorization'])) {
            if (preg_match('/Bearer\s(\S+)/', $headers['authorization'], $matches)) {
                return $matches[1];
            }
        }

        if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
            if (preg_match('/Bearer\s(\S+)/', $_SERVER['HTTP_AUTHORIZATION'], $matches)) {
                return $matches[1];
            }
        }
        
        // Try GET parameter as fallback
        if (isset($_GET['token'])) {
            return $_GET['token'];
        }
        
        return null;
    }
}
