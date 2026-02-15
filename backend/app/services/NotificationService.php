<?php
namespace App\Services;

class NotificationService {
    
    /**
     * Send email notification
     */
    public static function sendEmail($to, $subject, $body, $from = null) {
        // Configure from address
        if ($from === null) {
            $from = \App\Config\Constants['EMAIL_FROM_ADDRESS'] ?? 'noreply@restaurantplatform.com';
        }
        
        // Create email headers
        $headers = "From: Prezzto <{$from}>\r\n";
        $headers .= "Reply-To: {$from}\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        
        // Send email
        try {
            $sent = mail($to, $subject, $body, $headers);
            
            if ($sent) {
                // Log successful email
                \App\Models\AuditLog::create([
                    'user_id' => $GLOBALS['auth']->id ?? 0,
                    'restaurant_id' => $GLOBALS['auth']->restaurant_id ?? 0,
                    'action' => 'EMAIL_SENT',
                    'entity_type' => 'notification',
                    'new_values' => json_encode([
                        'to' => $to,
                        'subject' => $subject,
                        'success' => true
                    ])
                ]);
                
                return true;
            } else {
                throw new \Exception('Failed to send email');
            }
            
        } catch (\Exception $e) {
            \App\Helpers\ResponseHelper::logError("Email sending failed: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send SMS notification
     */
    public static function sendSMS($to, $message) {
        $provider = \App\Config\CONSTANTS['SMS_PROVIDER'] ?? 'twilio';
        
        try {
            switch ($provider) {
                case 'twilio':
                    return self::sendTwilioSMS($to, $message);
                case 'nexmo':
                    return self::sendNexmoSMS($to, $message);
                default:
                    throw new \Exception("Unsupported SMS provider: {$provider}");
            }
            
        } catch (\Exception $e) {
            \App\Helpers\ResponseHelper::logError("SMS sending failed: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send WhatsApp notification
     */
    public static function sendWhatsApp($to, $message) {
        try {
            // Implement WhatsApp API integration
            // This is a placeholder - integrate with WhatsApp Business API
            
            // Log WhatsApp notification
            \App\Models\AuditLog::create([
                'user_id' => $GLOBALS['auth']->id ?? 0,
                'restaurant_id' => $GLOBALS['auth']->restaurant_id ?? 0,
                'action' => 'WHATSAPP_SENT',
                'entity_type' => 'notification',
                'new_values' => json_encode([
                    'to' => $to,
                    'message' => $message,
                    'success' => true
                ])
            ]);
            
            return true;
            
        } catch (\Exception $e) {
            \App\Helpers\ResponseHelper::logError("WhatsApp sending failed: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send queue notification to customer
     */
    public static function sendQueueNotification($queue, $notificationType = 'waiting') {
        if (!$queue->customer_phone) {
            return false;
        }
        
        $message = self::getQueueMessage($queue, $notificationType);
        
        return self::sendSMS($queue->customer_phone, $message);
    }
    
    /**
     * Get queue notification message
     */
    private static function getQueueMessage($queue, $type) {
        $branch = \App\Models\Branch::find($queue->branch_id);
        $branchName = $branch ? $branch->name : 'Restaurant';
        
        switch ($type) {
            case 'waiting':
                return "Thank you for choosing {$branchName}! Your queue number is {$queue->queue_number}. Estimated wait time: {$queue->estimated_wait_time} minutes.";
            
            case 'seated':
                return "Good news! Your table is ready at {$branchName}. Please proceed to seat number {$queue->seat_number}. Your queue number: {$queue->queue_number}.";
            
            case 'served':
                return "Your order is ready at {$branchName}! Thank you for dining with us. Queue number: {$queue->queue_number}.";
            
            case 'cancelled':
                return "We're sorry, your reservation at {$branchName} has been cancelled. Queue number: {$queue->queue_number}.";
            
            default:
                return "Update from {$branchName}: Your queue number {$queue->queue_number} status has been updated.";
        }
    }
    
    /**
     * Send order notification
     */
    public static function sendOrderNotification($order, $status) {
        if (!$order->customer_phone) {
            return false;
        }
        
        $message = self::getOrderMessage($order, $status);
        
        return self::sendSMS($order->customer_phone, $message);
    }
    
    /**
     * Get order notification message
     */
    private static function getOrderMessage($order, $status) {
        $branch = \App\Models\Branch::find($order->branch_id);
        $branchName = $branch ? $branch->name : 'Restaurant';
        
        switch ($status) {
            case 'pending':
                return "Thank you for your order at {$branchName}! Order #{$order->order_number} is being prepared.";
            
            case 'preparing':
                return "Your order #{$order->order_number} at {$branchName} is currently being prepared.";
            
            case 'ready':
                return "Great! Your order #{$order->order_number} at {$branchName} is ready for pickup/delivery.";
            
            case 'delivered':
                return "Your order #{$order->order_number} has been delivered. Thank you for choosing {$branchName}!";
            
            default:
                return "Update on your order #{$order->order_number} at {$branchName}: Status changed to {$status}.";
        }
    }
    
    /**
     * Send subscription expiry warning
     */
    public static function sendSubscriptionExpiryWarning($restaurant, $daysRemaining) {
        $owner = \App\Models\User::find($restaurant->owner_id);
        
        if (!$owner || !$owner->email) {
            return false;
        }
        
        $subject = "Subscription Expiring Soon - {$restaurant->name}";
        $body = self::getSubscriptionExpiryEmail($restaurant, $daysRemaining);
        
        return self::sendEmail($owner->email, $subject, $body);
    }
    
    /**
     * Get subscription expiry email body
     */
    private static function getSubscriptionExpiryEmail($restaurant, $daysRemaining) {
        $subscription = $restaurant->subscription();
        
        return "
        <html>
        <body style='font-family: Arial, sans-serif;'>
            <h2>Subscription Expiry Notice</h2>
            <p>Dear {$restaurant->name} Team,</p>
            <p>This is a reminder that your subscription will expire in <strong>{$daysRemaining} days</strong>.</p>
            <div style='background: #f5f5f5; padding: 15px; margin: 20px 0; border-left: 4px solid #ff9800;'>
                <p><strong>Plan:</strong> {$subscription->plan_name}</p>
                <p><strong>Tier:</strong> {$subscription->plan_tier}</p>
                <p><strong>Expiry Date:</strong> {$subscription->end_date}</p>
                <p><strong>Days Remaining:</strong> {$daysRemaining}</p>
            </div>
            <p>Please renew your subscription to continue enjoying all premium features.</p>
            <p>Thank you for using Prezzto!</p>
            <hr>
            <p style='color: #888; font-size: 12px;'>
                This is an automated message. Please do not reply directly to this email.
            </p>
        </body>
        </html>
        ";
    }
    
    /**
     * Send low balance notification
     */
    public static function sendLowBalanceNotification($restaurant, $currentBalance, $threshold) {
        $owner = \App\Models\User::find($restaurant->owner_id);
        
        if (!$owner || !$owner->email) {
            return false;
        }
        
        $subject = "Low Balance Alert - {$restaurant->name}";
        $body = "
        <html>
        <body style='font-family: Arial, sans-serif;'>
            <h2>Low Balance Alert</h2>
            <p>Dear {$restaurant->name} Team,</p>
            <p>Your account balance is running low.</p>
            <div style='background: #f5f5f5; padding: 15px; margin: 20px 0; border-left: 4px solid #f44336;'>
                <p><strong>Current Balance:</strong> Rp " . number_format($currentBalance, 0, ',', '.') . "</p>
                <p><strong>Threshold:</strong> Rp " . number_format($threshold, 0, ',', '.') . "</p>
            </div>
            <p>Please top up your account to avoid service interruption.</p>
            <p>Thank you for using Prezzto!</p>
        </body>
        </html>
        ";
        
        return self::sendEmail($owner->email, $subject, $body);
    }
    
    /**
     * Send daily report email
     */
    public static function sendDailyReport($restaurant, $reportData) {
        $owner = \App\Models\User::find($restaurant->owner_id);
        
        if (!$owner || !$owner->email) {
            return false;
        }
        
        $subject = "Daily Report - {$restaurant->name} - " . date('Y-m-d');
        $body = self::getDailyReportEmail($restaurant, $reportData);
        
        return self::sendEmail($owner->email, $subject, $body);
    }
    
    /**
     * Get daily report email body
     */
    private static function getDailyReportEmail($restaurant, $reportData) {
        return "
        <html>
        <body style='font-family: Arial, sans-serif;'>
            <h2>Daily Business Report</h2>
            <p>Restaurant: <strong>{$restaurant->name}</strong></p>
            <p>Date: <strong>" . date('F j, Y') . "</strong></p>
            
            <div style='background: #f5f5f5; padding: 15px; margin: 20px 0;'>
                <h3>Today's Summary</h3>
                <p><strong>Total Queues:</strong> {$reportData['total_queues']}</p>
                <p><strong>Total Orders:</strong> {$reportData['total_orders']}</p>
                <p><strong>Total Revenue:</strong> Rp " . number_format($reportData['total_revenue'], 0, ',', '.') . "</p>
                <p><strong>Average Wait Time:</strong> {$reportData['avg_wait_time']} minutes</p>
            </div>
            
            <div style='background: #e8f5e9; padding: 15px; margin: 20px 0;'>
                <h3>Performance Metrics</h3>
                <p><strong>Queue Completion Rate:</strong> {$reportData['completion_rate']}%</p>
                <p><strong>Average Order Value:</strong> Rp " . number_format($reportData['avg_order_value'], 0, ',', '.') . "</p>
                <p><strong>Peak Hour:</strong> {$reportData['peak_hour']}:00</p>
            </div>
            
            <p>For detailed analytics, please login to your dashboard.</p>
            <p>Thank you for using Prezzto!</p>
        </body>
        </html>
        ";
    }
    
    /**
     * Send Twilio SMS (implementation)
     */
    private static function sendTwilioSMS($to, $message) {
        // Get Twilio credentials from environment
        $sid = getenv('TWILIO_SID');
        $token = getenv('TWILIO_TOKEN');
        $from = getenv('TWILIO_FROM');
        
        if (!$sid || !$token || !$from) {
            throw new \Exception('Twilio credentials not configured');
        }
        
        // Format phone number
        $to = self::formatPhoneNumber($to);
        
        // Prepare data
        $data = [
            'To' => $to,
            'From' => $from,
            'Body' => $message
        ];
        
        // Initialize cURL session
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json");
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_USERPWD, "{$sid}:{$token}");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        
        // Execute request
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode === 201) {
            return true;
        } else {
            throw new \Exception("Twilio API error: HTTP {$httpCode}");
        }
    }
    
    /**
     * Format phone number for SMS
     */
    private static function formatPhoneNumber($phone) {
        // Remove all non-digit characters
        $phone = preg_replace('/[^0-9+]/', '', $phone);
        
        // Add +62 for Indonesian numbers if not present
        if (substr($phone, 0, 1) === '0') {
            $phone = '+62' . substr($phone, 1);
        } elseif (substr($phone, 0, 2) === '62' && substr($phone, 0, 1) !== '+') {
            $phone = '+' . $phone;
        }
        
        return $phone;
    }
    
    /**
     * Send Nexmo SMS (implementation)
     */
    private static function sendNexmoSMS($to, $message) {
        // Get Nexmo credentials from environment
        $apiKey = getenv('NEXMO_API_KEY');
        $apiSecret = getenv('NEXMO_API_SECRET');
        $from = getenv('NEXMO_FROM') ?: 'Restaurant';
        
        if (!$apiKey || !$apiSecret) {
            throw new \Exception('Nexmo credentials not configured');
        }
        
        // Format phone number
        $to = self::formatPhoneNumber($to);
        
        // Prepare data
        $data = [
            'api_key' => $apiKey,
            'api_secret' => $apiSecret,
            'to' => $to,
            'from' => $from,
            'text' => $message
        ];
        
        // Initialize cURL session
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'https://rest.nexmo.com/sms/json');
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        
        // Execute request
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        $result = json_decode($response, true);
        
        if ($httpCode === 200 && isset($result['messages'][0]['status']) && $result['messages'][0]['status'] === '0') {
            return true;
        } else {
            throw new \Exception("Nexmo API error: " . ($result['messages'][0]['error-text'] ?? 'Unknown error'));
        }
    }
}
