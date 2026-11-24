<?php

declare(strict_types=1);

return [
    'provider' => (string) env_val('AI_PROVIDER', 'none'),
    'api_key' => (string) env_val('AI_API_KEY', ''),
    'model' => (string) env_val('AI_MODEL', ''),
    'endpoint' => (string) env_val('AI_ENDPOINT', ''),
    'timeout_seconds' => max(3, min(60, (int) env_val('AI_TIMEOUT_SECONDS', 15))),
    'max_prompt_chars' => max(200, (int) env_val('AI_MAX_PROMPT_CHARS', 4000)),
];
