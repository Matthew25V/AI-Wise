<?php

declare(strict_types=1);

namespace App\Services\AI;

/**
 * Default offline implementation used while no external AI provider is selected or configured.
 */
class NullAIProvider implements AIProviderInterface
{
    public function isConfigured(): bool
    {
        return false;
    }

    public function getProviderName(): string
    {
        return 'Offline Curated Mode (No External Provider Configured)';
    }

    public function generateEducationalFeedback(string $prompt, array $options = []): array
    {
        return [
            'ok' => false,
            'provider' => 'none',
            'mode' => 'curated_offline',
            'content' => '',
            'message' => 'Live external AI provider integration is not yet configured. AIWise is operating in curated offline mode using built-in educational examples.',
        ];
    }
}
