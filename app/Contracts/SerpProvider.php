<?php

namespace App\Contracts;

interface SerpProvider
{
    /**
     * Fetch SERP results for a given keyword.
     *
     * @param string $keyword
     * @param int $locationCode (e.g. 2818 for Egypt)
     * @param string $languageCode (e.g. 'ar')
     * @return array ['raw' => array, 'ai_overview' => ?array, 'results' => array]
     */
    public function fetchSerp(string $keyword, int $locationCode = 2818, string $languageCode = 'ar'): array;

    /**
     * Check current Google ranking position for a target URL.
     *
     * @param string $keyword
     * @param string $targetUrl
     * @param int $locationCode
     * @return int|null Rank position (1-100) or null if not found in top 100
     */
    public function checkRank(string $keyword, string $targetUrl, int $locationCode = 2818): ?int;
}
