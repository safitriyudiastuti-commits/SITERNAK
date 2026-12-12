<?php

return [
    'platform_fee_percent' => (float) env('PLATFORM_FEE_PERCENT', 3),
    'order_auto_cancel_pending_hours' => (int) env('ORDER_AUTO_CANCEL_PENDING_HOURS', 24),
    'order_auto_cancel_unpaid_hours' => (int) env('ORDER_AUTO_CANCEL_UNPAID_HOURS', 24),
    'order_auto_complete_shipped_days' => (int) env('ORDER_AUTO_COMPLETE_SHIPPED_DAYS', 7),
];
