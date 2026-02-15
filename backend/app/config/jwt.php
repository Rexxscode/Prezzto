<?php
return [
    'secret_key' => getenv('JWT_SECRET_KEY') ?: 'your-secret-key-change-in-production',
    'issuer' => 'RestaurantPlatformAPI',
    'audience' => 'RestaurantPlatformClient',
    'expires_in' => 86400, // 24 hours
    'refresh_expires_in' => 604800, // 7 days
];