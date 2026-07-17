<?php

return [
    'broadcast_pool_size' => (int) env('JOB_BROADCAST_POOL_SIZE', 10),
    'dispatch_ttl_minutes' => (int) env('JOB_DISPATCH_TTL_MINUTES', 30),
    /** Auto-cancel published jobs stuck in `dispatching` longer than this (hours). */
    'stale_dispatch_cancel_hours' => max(1, (int) env('JOB_STALE_DISPATCH_CANCEL_HOURS', 72)),
];
