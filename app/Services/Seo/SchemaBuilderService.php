<?php

namespace App\Services\Seo;

class SchemaBuilderService
{
    /**
     * Build unified JSON-LD schema graph for an article.
     * Combines Article + FAQPage + Organization into a high-authority graph.
     */
    public static function buildArticleGraph(array $data): string
    {
        $graph = [];
        $niche = $data['niche'] ?? 'general';

        $orgType = match ($niche) {
            'medical' => ['Organization', 'MedicalBusiness'],
            'ecommerce' => ['Organization', 'OnlineStore'],
            'legal' => ['Organization', 'LegalService'],
            'realestate' => ['Organization', 'RealEstateAgent'],
            'local_services' => ['Organization', 'LocalBusiness'],
            'tourism' => ['Organization', 'TravelAgency'],
            'education' => ['Organization', 'EducationalOrganization'],
            default => 'Organization',
        };

        $articleType = match ($niche) {
            'medical' => ['Article', 'MedicalWebPage'],
            'tech' => ['Article', 'TechArticle'],
            default => 'Article',
        };

        // 1. Organization / Publisher
        $publisher = [
            '@type' => $orgType,
            '@id' => ($data['site_url'] ?? '').'/#organization',
            'name' => $data['site_name'] ?? 'Eyes Platform',
            'url' => $data['site_url'] ?? '',
        ];
        if (! empty($data['logo_url'])) {
            $publisher['logo'] = [
                '@type' => 'ImageObject',
                'url' => $data['logo_url'],
            ];
        }
        $graph[] = $publisher;

        // 2. Author (Person)
        $author = [
            '@type' => 'Person',
            '@id' => ($data['site_url'] ?? '').'/#author',
            'name' => $data['author_name'] ?? ($data['site_name'] ?? 'محرر خبير'),
        ];
        if (! empty($data['author_url'])) {
            $author['url'] = $data['author_url'];
        }
        $graph[] = $author;

        // 3. Article Object
        $article = [
            '@type' => $articleType,
            '@id' => ($data['url'] ?? '').'/#article',
            'isPartOf' => [
                '@type' => 'WebPage',
                '@id' => $data['url'] ?? '',
                'url' => $data['url'] ?? '',
                'name' => $data['title'] ?? '',
            ],
            'headline' => $data['title'] ?? '',
            'description' => $data['description'] ?? '',
            'inLanguage' => $data['locale'] ?? 'ar',
            'mainEntityOfPage' => $data['url'] ?? '',
            'datePublished' => $data['published_at'] ?? now()->toIso8601String(),
            'dateModified' => $data['modified_at'] ?? now()->toIso8601String(),
            'author' => ['@id' => ($data['site_url'] ?? '').'/#author'],
            'publisher' => ['@id' => ($data['site_url'] ?? '').'/#organization'],
        ];

        if (! empty($data['image_url'])) {
            $article['image'] = [
                '@type' => 'ImageObject',
                'url' => $data['image_url'],
            ];
        }

        if (! empty($data['keywords'])) {
            $article['keywords'] = is_array($data['keywords']) ? implode(', ', $data['keywords']) : $data['keywords'];
        }

        $graph[] = $article;

        // 4. FAQPage (Essential for Google snippet & ChatGPT/Perplexity direct citation)
        if (! empty($data['faqs']) && is_array($data['faqs'])) {
            $faqEntities = [];
            foreach ($data['faqs'] as $faq) {
                if (! empty($faq['question']) && ! empty($faq['answer'])) {
                    $faqEntities[] = [
                        '@type' => 'Question',
                        'name' => trim(strip_tags($faq['question'])),
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => trim(strip_tags($faq['answer'])),
                        ],
                    ];
                }
            }

            if (! empty($faqEntities)) {
                $graph[] = [
                    '@type' => 'FAQPage',
                    '@id' => ($data['url'] ?? '').'/#faq',
                    'mainEntity' => $faqEntities,
                ];
            }
        }

        return json_encode([
            '@context' => 'https://schema.org',
            '@graph' => $graph,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }
}
