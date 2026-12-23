<?php

namespace Tests\Unit;

use App\Brain\VedicSchemaEngine;
use PHPUnit\Framework\TestCase;

class SchemaEngineTest extends TestCase
{
    public function test_faq_schema_is_emitted_for_valid_faqs(): void
    {
        $out = VedicSchemaEngine::forFaq([
            ['q' => 'Question one?', 'a' => 'Answer one.'],
            ['q' => 'Question two?', 'a' => 'Answer two.'],
        ]);

        $this->assertStringContainsString('FAQPage', $out);
        $this->assertStringContainsString('Question one?', $out);
        $this->assertStringContainsString('Answer two.', $out);
    }

    public function test_faq_schema_empty_for_no_valid_faqs(): void
    {
        $this->assertSame('', VedicSchemaEngine::forFaq([]));
        $this->assertSame('', VedicSchemaEngine::forFaq([['q' => '', 'a' => '']]));
    }

    public function test_astrologer_schema_never_fabricates_ratings(): void
    {
        $bare = VedicSchemaEngine::forAstrologer([
            'id' => 7,
            'name' => 'Test Acharya',
            'experience' => null,
            'rating' => null,
            'reviews_count' => null,
        ]);

        $this->assertStringContainsString('Test Acharya', $bare);
        $this->assertStringNotContainsString('AggregateRating', $bare);

        $rated = VedicSchemaEngine::forAstrologer([
            'id' => 7,
            'name' => 'Test Acharya',
            'experience' => 12,
            'rating' => 4.8,
            'reviews_count' => 41,
        ]);

        $this->assertStringContainsString('AggregateRating', $rated);
        $this->assertStringContainsString('4.8', $rated);
        $this->assertStringContainsString('41', $rated);
    }

    public function test_puja_schema_has_single_canonical_emitter(): void
    {
        // Puja Product schema is emitted by puja-details.blade.php from live
        // package prices. A second engine emitter caused diverged prices.
        $this->assertFalse(method_exists(VedicSchemaEngine::class, 'forPuja'));
    }

    public function test_breadcrumb_schema(): void
    {
        $out = VedicSchemaEngine::breadcrumb([
            ['name' => 'Home', 'item' => 'https://onlinepuja.live/'],
            ['name' => 'Blog', 'item' => 'https://onlinepuja.live/blog'],
        ]);

        $this->assertStringContainsString('BreadcrumbList', $out);
        $this->assertStringContainsString('Home', $out);
        $this->assertSame('', VedicSchemaEngine::breadcrumb([]));
    }

    public function test_article_schema_uses_real_dates_only(): void
    {
        $out = VedicSchemaEngine::article([
            'title' => 'Test Post',
            'url' => 'https://onlinepuja.live/blog/test-post',
            'published' => '2026-01-15 10:00:00',
            'modified' => 'not-a-date',
        ]);

        $this->assertStringContainsString('Article', $out);
        $this->assertStringContainsString('2026-01-15', $out);
        $this->assertStringNotContainsString('not-a-date', $out);
    }
}
