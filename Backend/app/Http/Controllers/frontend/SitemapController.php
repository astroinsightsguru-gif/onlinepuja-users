<?php

namespace App\Http\Controllers\frontend;

use App\Http\Controllers\Controller;
use App\Models\AstrologerModel\Astrologer;
use App\Models\Blog;
use App\Models\HoroscopeSign;
use App\Models\Puja;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SitemapController extends Controller
{
    /**
     * Master Sitemap Index: /sitemap.xml
     */
    public function index(): Response
    {
        $baseUrl = url('/');
        $now = date('Y-m-d\TH:i:sP');

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        $types = ['pujas', 'pandits', 'astrologers', 'blogs', 'dailyhoroscope', 'pages'];

        $typeLastmod = [
            'pujas' => DB::table('pujas')->where('puja_status', 1)->max('updated_at'),
            'blogs' => DB::table('blogs')->where('isActive', 1)->max('updated_at'),
            'astrologers' => DB::table('astrologers')->where('isVerified', 1)->max('updated_at'),
        ];

        foreach ($types as $type) {
            $rawLastmod = $typeLastmod[$type] ?? null;
            $lastmod = $rawLastmod ? \Carbon\Carbon::parse($rawLastmod)->toAtomString() : $now;
            $xml .= "  <sitemap>\n";
            $xml .= "    <loc>{$baseUrl}/sitemap-{$type}.xml</loc>\n";
            $xml .= "    <lastmod>{$lastmod}</lastmod>\n";
            $xml .= "  </sitemap>\n";
        }

        $xml .= '</sitemapindex>';

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=utf-8']);
    }

    /**
     * Sub-sitemaps: /sitemap-{type}.xml
     */
    public function sitemapType(string $type): Response
    {
        $baseUrl = url('/');
        $now = date('Y-m-d\TH:i:sP');

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        switch ($type) {
            case 'pujas':
                $pujas = Puja::where('puja_status', 1)->get();
                foreach ($pujas as $p) {
                    if (!empty($p->slug)) {
                        $lastmod = $p->updated_at ? $p->updated_at->toAtomString() : $now;
                        $xml .= "  <url>\n";
                        $xml .= "    <loc>{$baseUrl}/puja/{$p->slug}</loc>\n";
                        $xml .= "    <lastmod>{$lastmod}</lastmod>\n";
                        $xml .= "    <changefreq>daily</changefreq>\n";
                        $xml .= "    <priority>0.9</priority>\n";
                        $xml .= "  </url>\n";
                    }
                }
                break;

            case 'pandits':
                $cities = ['delhi', 'mumbai', 'bengaluru', 'pune', 'hyderabad', 'kolkata', 'ahmedabad', 'jaipur', 'lucknow', 'varanasi', 'haridwar', 'ujjain', 'patna'];
                
                // National Hub
                $xml .= "  <url>\n";
                $xml .= "    <loc>{$baseUrl}/book-pandit</loc>\n";
                $xml .= "    <lastmod>{$now}</lastmod>\n";
                $xml .= "    <changefreq>daily</changefreq>\n";
                $xml .= "    <priority>1.0</priority>\n";
                $xml .= "  </url>\n";

                foreach ($cities as $city) {
                    $xml .= "  <url>\n";
                    $xml .= "    <loc>{$baseUrl}/book-pandit/{$city}</loc>\n";
                    $xml .= "    <lastmod>{$now}</lastmod>\n";
                    $xml .= "    <changefreq>weekly</changefreq>\n";
                    $xml .= "    <priority>0.9</priority>\n";
                    $xml .= "  </url>\n";
                }
                break;

            case 'astrologers':
                $profession = strtolower(getProfessionTitle() ?: 'partner');
                $astros = Astrologer::where('isVerified', 1)->get();
                foreach ($astros as $a) {
                    if (!empty($a->slug)) {
                        $lastmod = $a->updated_at ? $a->updated_at->toAtomString() : $now;
                        $xml .= "  <url>\n";
                        $xml .= "    <loc>{$baseUrl}/{$profession}-details/{$a->slug}</loc>\n";
                        $xml .= "    <lastmod>{$lastmod}</lastmod>\n";
                        $xml .= "    <changefreq>weekly</changefreq>\n";
                        $xml .= "    <priority>0.8</priority>\n";
                        $xml .= "  </url>\n";
                    }
                }
                break;

            case 'blogs':
                if (\Illuminate\Support\Facades\Schema::hasTable('blogs')) {
                    $blogs = DB::table('blogs')->whereNotNull('slug')->where('slug', '!=', '')
                        ->when(\Illuminate\Support\Facades\Schema::hasColumn('blogs', 'isActive'), fn ($q) => $q->where('isActive', 1))->get();
                    foreach ($blogs as $b) {
                        if (!empty($b->slug)) {
                            $lastmod = !empty($b->updated_at) ? \Carbon\Carbon::parse($b->updated_at)->toAtomString() : $now;
                            $xml .= "  <url>\n";
                            $xml .= "    <loc>{$baseUrl}/blog/{$b->slug}</loc>\n";
                            $xml .= "    <lastmod>{$lastmod}</lastmod>\n";
                            $xml .= "    <changefreq>monthly</changefreq>\n";
                            $xml .= "    <priority>0.7</priority>\n";
                            $xml .= "  </url>\n";
                        }
                    }
                }
                break;

            case 'dailyhoroscope':
                $signs = ['aries', 'taurus', 'gemini', 'cancer', 'leo', 'virgo', 'libra', 'scorpio', 'sagittarius', 'capricorn', 'aquarius', 'pisces'];
                foreach ($signs as $sign) {
                    $xml .= "  <url>\n";
                    $xml .= "    <loc>{$baseUrl}/dailyhoroscope/{$sign}</loc>\n";
                    $xml .= "    <lastmod>{$now}</lastmod>\n";
                    $xml .= "    <changefreq>daily</changefreq>\n";
                    $xml .= "    <priority>0.8</priority>\n";
                    $xml .= "  </url>\n";
                }
                break;

            case 'pages':
            default:
                $pages = [
                    '/' => ['priority' => '1.0', 'freq' => 'daily'],
                    '/nashik-kumbh-mela-2027' => ['priority' => '1.0', 'freq' => 'weekly'],
                    '/pujas' => ['priority' => '0.9', 'freq' => 'daily'],
                    '/panchang' => ['priority' => '0.9', 'freq' => 'daily'],
                    '/kundali' => ['priority' => '0.9', 'freq' => 'weekly'],
                    '/kundali-matching' => ['priority' => '0.8', 'freq' => 'weekly'],
                    '/horoscope' => ['priority' => '0.8', 'freq' => 'daily'],
                    '/blog' => ['priority' => '0.8', 'freq' => 'daily'],
                    '/products' => ['priority' => '0.8', 'freq' => 'weekly'],
                    '/about-us' => ['priority' => '0.5', 'freq' => 'monthly'],
                    '/contact' => ['priority' => '0.5', 'freq' => 'monthly'],
                    '/privacy-policy' => ['priority' => '0.3', 'freq' => 'monthly'],
                    '/terms-condition' => ['priority' => '0.3', 'freq' => 'monthly'],
                ];

                foreach ($pages as $path => $meta) {
                    $xml .= "  <url>\n";
                    $xml .= "    <loc>{$baseUrl}{$path}</loc>\n";
                    $xml .= "    <lastmod>{$now}</lastmod>\n";
                    $xml .= "    <changefreq>{$meta['freq']}</changefreq>\n";
                    $xml .= "    <priority>{$meta['priority']}</priority>\n";
                    $xml .= "  </url>\n";
                }
                break;
        }

        $xml .= '</urlset>';

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=utf-8']);
    }
}
