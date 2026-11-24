<?php

declare(strict_types=1);

namespace App\Services\AI;

/**
 * Factory resolving the configured AI provider implementation without scattering vendor logic.
 */
class AIProviderFactory
{
    public static function make(): AIProviderInterface
    {
        $cfg = app_config('ai');
        $provider = strtolower(trim((string) ($cfg['provider'] ?? 'none')));
        $apiKey = trim((string) ($cfg['api_key'] ?? ''));

        if ($provider === 'none' || $provider === '' || $apiKey === '') {
            return new NullAIProvider();
        }

        // Future provider adapters (e.g., OpenAI, Gemini, Anthropic, local LLM) plug in here.
        return new NullAIProvider();
    }
}
