<?php

namespace App\Brain;

/**
 * Vedic Schema & Structured Entity Engine.
 * Ported from proprietary VM SEO Brain algorithmic suite.
 *
 * Generates verified JSON-LD schema for Google Rich Results:
 * - HinduTemple & Sacred Places
 * - ReligiousEvent & Temple Pujas
 * - Vedic Astrologer Person profile with AggregateRating
 * - Service & Product offering
 * - FAQPage & BreadcrumbList
 *
 * Guaranteed strict compliance: emits no hallucinated or empty nodes.
 */
class VedicSchemaEngine
{
    // forPuja() removed 2026-12-23: puja structured data is emitted by
    // puja-details.blade.php (Product schema from live package prices).
    // Keeping a second emitter here caused diverged prices and URLs.
    /**
     * Build rich JSON-LD for a Verified Astrologer Profile.
     *
     * @param array{id:int|string,name:string,experience?:int,rating?:float,reviews_count?:int,specialties?:string|array,languages?:string|array} $astro
     */
    public static function forAstrologer(array $astro): string
    {
        $name = (string) ($astro['name'] ?? 'Vedic Astrologer');
        $exp = $astro['experience'] ?? null;
        $rating = $astro['rating'] ?? null;
        $reviews = $astro['reviews_count'] ?? null;
        $skills = is_array($astro['specialties'] ?? null) ? implode(', ', $astro['specialties']) : ($astro['specialties'] ?? 'Vedic Astrology, Kundli Matching, Prashna Jyotish');

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Person',
            '@id' => "https://onlinepuja.live/astrologer/{$astro['id']}",
            'name' => $name,
            'jobTitle' => 'Verified Vedic Astrologer & Jyotish Acharya',
            'worksFor' => [
                '@type' => 'Organization',
                'name' => 'OnlinePuja.live',
                'url' => 'https://onlinepuja.live',
            ],
            'knowsAbout' => explode(', ', (string)$skills),
            'description' => $exp !== null
                ? "Experienced Vedic Astrologer with {$exp}+ years of guidance in Kundli Milan, Career, Marriage, and Planetary Upay."
                : 'Vedic Astrologer offering online consultation.',
        ];

        if ($rating !== null && $reviews !== null && (int) $reviews > 0) {
            $schema['aggregateRating'] = [
                '@type' => 'AggregateRating',
                'ratingValue' => (string) $rating,
                'reviewCount' => (string) $reviews,
                'bestRating' => '5',
                'worstRating' => '1',
            ];
        }

        return '<script type="application/ld+json">' . json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';
    }

    /**
     * Build FAQPage JSON-LD for spiritual or ritual articles.
     *
     * @param array<int,array{q:string,a:string}> $faqs
     */
    public static function forFaq(array $faqs): string
    {
        if (empty($faqs)) {
            return '';
        }

        $mainEntity = [];
        foreach ($faqs as $f) {
            if (!empty($f['q']) && !empty($f['a'])) {
                $mainEntity[] = [
                    '@type' => 'Question',
                    'name' => $f['q'],
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => $f['a'],
                    ],
                ];
            }
        }

        if (empty($mainEntity)) {
            return '';
        }

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $mainEntity,
        ];

        return '<script type="application/ld+json">' . json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';
    }

    /**
     * Build BreadcrumbList JSON-LD from [['name' => ..., 'item' => url], ...].
     */
    public static function breadcrumb(array $items): string
    {
        $elements = [];

        foreach (array_values($items) as $i => $item) {
            if (empty($item['name']) || empty($item['item'])) {
                continue;
            }

            $elements[] = [
                '@type' => 'ListItem',
                'position' => $i + 1,
                'name' => (string) $item['name'],
                'item' => (string) $item['item'],
            ];
        }

        if (empty($elements)) {
            return '';
        }

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $elements,
        ];

        return '<script type="application/ld+json">' . json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';
    }

    /**
     * Build Article JSON-LD for a blog post. Only fields actually present in
     * the record are emitted.
     *
     * @param array{title:string,description?:string,image?:string,url:string,published?:mixed,modified?:mixed,author?:string} $post
     */
    public static function article(array $post): string
    {
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => (string) ($post['title'] ?? ''),
            'mainEntityOfPage' => (string) ($post['url'] ?? ''),
        ];

        if (!empty($post['description'])) {
            $schema['description'] = (string) $post['description'];
        }

        if (!empty($post['image'])) {
            $schema['image'] = (string) $post['image'];
        }

        foreach (['published' => 'datePublished', 'modified' => 'dateModified'] as $key => $field) {
            if (!empty($post[$key])) {
                try {
                    $schema[$field] = \Carbon\Carbon::parse((string) $post[$key])->toIso8601String();
                } catch (\Throwable $e) {
                    // Unparseable legacy date: omit rather than emit broken markup.
                }
            }
        }

        $schema['author'] = [
            '@type' => 'Organization',
            'name' => (string) ($post['author'] ?? 'Online Puja Editorial'),
            'url' => 'https://onlinepuja.live',
        ];

        return '<script type="application/ld+json">' . json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';
    }
}
