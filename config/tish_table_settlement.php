<?php

return [
    'approval_enabled' => env(
        'TISH_TABLE_CREDIT_APPROVAL_ENABLED',
        false
    ),

    'enabled' => env(
        'TISH_TABLE_SETTLEMENT_ENABLED',
        false
    ),
];
