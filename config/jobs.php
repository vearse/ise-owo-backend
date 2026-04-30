<?php

return [
    'broadcast_pool_size' => (int) env('JOB_BROADCAST_POOL_SIZE', 5),
    'dispatch_ttl_minutes' => (int) env('JOB_DISPATCH_TTL_MINUTES', 30),
];
