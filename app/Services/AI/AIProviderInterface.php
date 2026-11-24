<?php

declare(strict_types=1);

namespace App\Services\AI;

/**
 * Provider-independent boundary for future external Generative AI provider integration.
 * All external AI calls in future phases must go through implementations of this interface.
 */
interface AIProviderInterface
{
    public function isConfigured(): bool;

    public function getProviderName(): string;

    /**
     * Generate an educational response when a provider is configured.
     *
     * @param array<string, mixed> $options
     * @return array{ok: bool, provider: string, mode: string, content: string, message: string}
     */
    public function generateEducationalFeedback(string $prompt, array $options = []): array;
}
