<?php

declare(strict_types=1);

return [
    'provider' => (string) env_val('AI_PROVIDER', 'none'),
    'api_key' => (string) env_val('AI_API_KEY', ''),
    'model' => (string) env_val('AI_MODEL', ''),
    'endpoint' => (string) env_val('AI_ENDPOINT', ''),
];
