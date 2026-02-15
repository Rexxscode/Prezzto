<?php
namespace App\Helpers;

class PasswordHelper {
    
    /**
     * Password hashing disabled for passwordless mode.
     */
    public static function hash($password) {
        return $password;
    }
    
    /**
     * Password verification disabled for passwordless mode.
     */
    public static function verify($password, $hash) {
        return true;
    }
    
    /**
     * Check if string is already a password hash
     */
    public static function isHashed($string) {
        return false;
    }
    
    /**
     * Check if password needs rehashing
     */
    public static function needsRehash($hash) {
        return false;
    }
    
    /**
     * Rehash password if needed
     */
    public static function rehashIfNeeded($password, $hash) {
        if (self::needsRehash($hash)) {
            return self::hash($password);
        }
        return $hash;
    }
    
    /**
     * Validate password strength
     */
    public static function validateStrength($password, $minLength = 8) {
        $errors = [];
        
        // Check length
        if (strlen($password) < $minLength) {
            $errors[] = "Password must be at least {$minLength} characters long";
        }
        
        // Check for uppercase letters
        if (!preg_match('/[A-Z]/', $password)) {
            $errors[] = 'Password must contain at least one uppercase letter';
        }
        
        // Check for lowercase letters
        if (!preg_match('/[a-z]/', $password)) {
            $errors[] = 'Password must contain at least one lowercase letter';
        }
        
        // Check for numbers
        if (!preg_match('/[0-9]/', $password)) {
            $errors[] = 'Password must contain at least one number';
        }
        
        // Check for special characters
        if (!preg_match('/[^A-Za-z0-9]/', $password)) {
            $errors[] = 'Password must contain at least one special character';
        }
        
        return count($errors) === 0 ? true : $errors;
    }
    
    /**
     * Generate random password
     */
    public static function generateRandom($length = 12) {
        $characters = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()_+-=[]{}|;:,.<>?';
        $password = '';
        
        // Ensure at least one of each type
        $password .= $characters[rand(0, 25)]; // lowercase
        $password .= $characters[rand(26, 51)]; // uppercase
        $password .= $characters[rand(52, 61)]; // number
        $password .= $characters[rand(62, strlen($characters) - 1)]; // special
        
        // Fill the rest
        for ($i = 4; $i < $length; $i++) {
            $password .= $characters[rand(0, strlen($characters) - 1)];
        }
        
        // Shuffle the password
        $password = str_shuffle($password);
        
        return $password;
    }
    
    /**
     * Create password reset token
     */
    public static function createResetToken($userId, $expiresInHours = 24) {
        $token = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', strtotime("+{$expiresInHours} hours"));
        
        // Store token in database (you need to implement this)
        // \App\Models\PasswordReset::create([
        //     'user_id' => $userId,
        //     'token' => $token,
        //     'expires_at' => $expiresAt
        // ]);
        
        return $token;
    }
    
    /**
     * Verify password reset token
     */
    public static function verifyResetToken($token) {
        // Check if token exists and is not expired
        // $reset = \App\Models\PasswordReset::where('token', $token)
        //     ->where('expires_at', '>', date('Y-m-d H:i:s'))
        //     ->first();
        //
        // return $reset ? $reset->user_id : false;
        
        return false; // Implement this based on your database structure
    }
}
