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
        $cleanPrompt = trim($prompt);
        $maxChars = (int) app_config('ai', 'max_prompt_chars', 4000);
        if ($cleanPrompt === '') {
            return [
                'ok' => false,
                'provider' => 'none',
                'mode' => 'curated_offline',
                'content' => '',
                'message' => 'Prompt input cannot be empty.',
            ];
        }
        if (mb_strlen($cleanPrompt) > $maxChars) {
            return [
                'ok' => false,
                'provider' => 'none',
                'mode' => 'curated_offline',
                'content' => '',
                'message' => 'Prompt exceeds maximum allowed length of ' . $maxChars . ' characters.',
            ];
        }

        return [
            'ok' => false,
            'provider' => 'none',
            'mode' => 'curated_offline',
            'content' => '',
            'message' => 'Live external AI provider integration is not yet configured. AIWise is operating in curated offline mode using built-in educational examples.',
        ];
    }
}
