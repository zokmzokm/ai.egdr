<?php

namespace App\Contracts;

interface AiProvider
{
    /**
     * Generate content / article / rewrite based on prompt.
     *
     * @param string $prompt
     * @param array $options (model, temperature, max_tokens, etc.)
     * @return array ['text' => string, 'input_tokens' => int, 'output_tokens' => int, 'cost_usd' => float]
     */
    public function generate(string $prompt, array $options = []): array;

    /**
     * Check presence / citation in AI responses (for GEO runner).
     *
     * @param string $question
     * @param array $targetDomains
     * @param array $options
     * @return array ['answer' => string, 'brand_mentioned' => bool, 'url_cited' => bool, 'citation_url' => ?string, 'competitors' => array]
     */
    public function inspectPresence(string $question, array $targetDomains = [], array $options = []): array;
}
