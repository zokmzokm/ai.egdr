<?php

namespace App\Console\Commands;

use App\Services\Ai\AiService;
use App\Services\Ai\GeminiAiProvider;
use Illuminate\Console\Command;

class TestAiSearchCommand extends Command
{
    protected $signature = 'test:ai-search {query=أفضل طبيب تغذية علاجية في دمنهور} {domain=egdr.net}';
    protected $description = 'Test live AI search presence inspection using Gemini and Google Search Grounding';

    public function handle()
    {
        $query = $this->argument('query');
        $domain = $this->argument('domain');

        $this->info("Testing AI Search Grounding live with Gemini API...");
        $this->line("Query: {$query}");
        $this->line("Target Domain: {$domain}");

        try {
            $provider = AiService::resolveProvider('gemini');
            $this->info("Provider resolved: " . get_class($provider));

            $start = microtime(true);
            $inspection = $provider->inspectPresence($query, [$domain]);
            $latency = round((microtime(true) - $start) * 1000);

            $this->info("Execution Successful! (Latency: {$latency}ms)");
            $this->line("Brand Mentioned: " . ($inspection['brand_mentioned'] ? 'YES' : 'NO'));
            $this->line("URL Cited: " . ($inspection['url_cited'] ? 'YES' : 'NO'));
            if ($inspection['citation_url']) {
                $this->line("Citation URL: " . $inspection['citation_url']);
            }

            $this->info("\n--- Answer Snippet ---");
            $this->line($inspection['answer']);

            $this->info("\n--- Live Competitors / Sources Found by Google Grounding ---");
            foreach ($inspection['competitors'] as $i => $comp) {
                $this->line(($i + 1) . ". {$comp['title']} -> {$comp['url']}");
            }

            return Command::SUCCESS;
        } catch (\Throwable $e) {
            $this->error("FAILED: " . $e->getMessage());
            $this->line($e->getTraceAsString());
            return Command::FAILURE;
        }
    }
}
