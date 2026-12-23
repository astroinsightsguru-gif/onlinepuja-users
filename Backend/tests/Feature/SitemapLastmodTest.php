<?php

namespace Tests\Feature;

use App\Http\Controllers\frontend\SitemapController;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SitemapLastmodTest extends TestCase
{
    public function test_blogs_sitemap_uses_real_updated_at_per_post(): void
    {
        $blog = DB::table('blogs')
            ->where('isActive', 1)
            ->whereNotNull('slug')
            ->where('slug', '!=', '')
            ->whereNotNull('updated_at')
            ->orderByDesc('updated_at')
            ->first();

        $this->assertNotNull($blog, 'Expected at least one active blog with updated_at.');

        $response = (new SitemapController)->sitemapType('blogs');

        $this->assertStringContainsString('/blog/' . $blog->slug, $response->getContent());
        $this->assertStringContainsString(
            Carbon::parse($blog->updated_at)->toAtomString(),
            $response->getContent()
        );
    }

    public function test_sitemap_index_blogs_lastmod_matches_max_updated_at(): void
    {
        $max = DB::table('blogs')->where('isActive', 1)->max('updated_at');

        $this->assertNotNull($max);

        $response = (new SitemapController)->index();

        $this->assertStringContainsString(
            Carbon::parse($max)->toAtomString(),
            $response->getContent()
        );
    }
}
