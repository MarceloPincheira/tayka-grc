<?php

return [
    'enabled' => env('MCP_ENABLED', false),
    'users' => array_map('trim', explode(',', env('MCP_USER_IDS', '*'))),
    'providers' => array_map('trim', explode(',', env('MCP_PROVIDERS', 'ChatGPT,Claude'))),
    'categories' => array_map('trim', explode(',', env('MCP_CATEGORIES', 'controls,maturity,risks,documents,evidence'))),
    'keys_path' => env('MCP_KEYS_PATH'),
];
