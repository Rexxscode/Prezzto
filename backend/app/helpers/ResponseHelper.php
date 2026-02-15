<?php
namespace App\Helpers;

class ResponseHelper {
    
    /**
     * Success response
     */
    public static function success($data = [], $message = 'Success', $statusCode = 200) {
        http_response_code($statusCode);
        return [
            'status' => 'success',
            'message' => $message,
            'data' => $data
        ];
    }
    
    /**
     * Error response
     */
    public static function error($message = 'Error', $statusCode = 400, $errors = null) {
        http_response_code($statusCode);
        $response = [
            'status' => 'error',
            'message' => $message
        ];
        
        if ($errors) {
            $response['errors'] = $errors;
        }
        
        return $response;
    }
    
    /**
     * Not found response
     */
    public static function notFound($message = 'Resource not found') {
        return self::error($message, 404);
    }
    
    /**
     * Unauthorized response
     */
    public static function unauthorized($message = 'Unauthorized') {
        return self::error($message, 401);
    }
    
    /**
     * Forbidden response
     */
    public static function forbidden($message = 'Forbidden') {
        return self::error($message, 403);
    }
    
    /**
     * Validation error response
     */
    public static function validationError($errors, $message = 'Validation failed') {
        return self::error($message, 422, $errors);
    }
    
    /**
     * Paginated response
     */
    public static function paginated($data, $total, $page, $perPage, $message = 'Success') {
        $totalPages = ceil($total / $perPage);
        
        return self::success([
            'data' => $data,
            'pagination' => [
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => $totalPages,
                'has_next' => $page < $totalPages,
                'has_prev' => $page > 1
            ]
        ], $message);
    }
    
    /**
     * Log error
     */
    public static function logError($error, $context = []) {
        $logFile = __DIR__ . '/../storage/logs/error.log';
        $timestamp = date('Y-m-d H:i:s');
        $message = "[{$timestamp}] ERROR: {$error}" . PHP_EOL;
        
        if (!empty($context)) {
            $message .= "Context: " . json_encode($context, JSON_PRETTY_PRINT) . PHP_EOL;
        }
        
        $message .= str_repeat('-', 50) . PHP_EOL;
        
        file_put_contents($logFile, $message, FILE_APPEND);
    }
}