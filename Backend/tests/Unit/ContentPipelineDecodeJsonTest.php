<?php

namespace Tests\Unit;

use App\Brain\ContentPipeline;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;

class ContentPipelineDecodeJsonTest extends TestCase
{
    private function decode(string $text): ?array
    {
        $pipeline = (new ReflectionClass(ContentPipeline::class))->newInstanceWithoutConstructor();
        $method = new ReflectionMethod(ContentPipeline::class, 'decodeJson');
        $method->setAccessible(true);

        return $method->invoke($pipeline, $text);
    }

    public function test_bare_json_object_is_decoded(): void
    {
        $j = $this->decode('{"title":"T","slug":"t","meta_description":"m","html":"<h2>X</h2><p>Body</p>"}');

        $this->assertIsArray($j);
        $this->assertSame('T', $j['title']);
        $this->assertStringContainsString('<p>Body</p>', $j['html']);
    }

    public function test_fenced_json_is_decoded(): void
    {
        $j = $this->decode("```json\n{\"title\":\"T\",\"html\":\"<p>Body</p>\"}\n```");

        $this->assertIsArray($j);
        $this->assertSame('T', $j['title']);
    }

    public function test_json_embedded_in_prose_is_extracted(): void
    {
        $j = $this->decode('Sure, here is the article: {"title":"T","html":"<p>Body</p>"} Hope that helps!');

        $this->assertIsArray($j);
        $this->assertSame('T', $j['title']);
    }

    public function test_html_with_escaped_quotes_survives_extraction(): void
    {
        $j = $this->decode('{"title":"T","html":"<p>He said \\"Om\\" loudly</p>","extra":1}');

        $this->assertIsArray($j);
        $this->assertStringContainsString('He said "Om" loudly', $j['html']);
    }

    public function test_markdown_fallback_produces_title_and_html(): void
    {
        $j = $this->decode("# My Title\n\nFirst paragraph of the article.");

        $this->assertIsArray($j);
        $this->assertSame('My Title', $j['title']);
        $this->assertStringContainsString('First paragraph', $j['html']);
    }

    public function test_empty_and_garbage_return_null(): void
    {
        $this->assertNull($this->decode(''));
        $this->assertNull($this->decode('no json in here at all'));
    }
}
