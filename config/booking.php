<?php

return [
    'venue_name' => env('APP_NAME', 'Shuttle Hub'),
    'open_hour' => 8,
    'close_hour' => 24,
    'pay_minutes' => (int) env('BOOKING_PAY_MINUTES', 15),
    'max_hours' => (int) env('BOOKING_MAX_HOURS', 4),
    'max_days_ahead' => (int) env('BOOKING_MAX_DAYS_AHEAD', 30),
    'max_pending_per_user' => (int) env('BOOKING_MAX_PENDING_PER_USER', 2),
    'refund_percent' => (int) env('REFUND_PERCENT', 50),
    'refund_min_hours' => (int) env('REFUND_MIN_HOURS', 24),
    'qris_image' => env('PAYMENT_QR_IMAGE', '/images/qris-demo.svg'),
    'merchant_name' => env('PAYMENT_MERCHANT_NAME', 'Shuttle Hub Demo'),
    'admin_email' => env('ADMIN_EMAIL', 'admin@shuttlehub.com'),
    'admin_password' => env('ADMIN_PASSWORD', 'change-me'),
];
