<?php

namespace Tests\Feature;

use App\Models\Article;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoOptimizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_render_unique_seo_meta_json_ld_and_noscript_html(): void
    {
        $home = $this->get('/');
        $home->assertOk();
        $home->assertSee('Thuê Cloud VPS Việt Nam &amp; Proxy IPv4', false);
        $home->assertSee('<meta name="robots" content="index, follow">', false);
        $home->assertSee('AggregateOffer', false);
        $home->assertSee('FAQPage', false);
        $home->assertSee('support@lugiacloud.com', false);
        $home->assertSee('<noscript><main><h1>', false);

        $pricing = $this->get('/pricing');
        $pricing->assertOk();
        $pricing->assertSee('Bảng Giá Thuê Cloud VPS SSD Việt Nam', false);
        $pricing->assertSee('BreadcrumbList', false);
        $pricing->assertSee('ItemList', false);
        $pricing->assertSee('<noscript><main><h1>Bảng giá thuê Cloud VPS', false);

        $support = $this->get('/support');
        $support->assertOk();
        $support->assertSee('Trung Tâm Hỗ Trợ Kỹ Thuật 24/7', false);
        $support->assertSee('ContactPage', false);

        $dedicated = $this->get('/servers/store');
        $dedicated->assertOk();
        $dedicated->assertSee('Thuê Máy Chủ Vật Lý (Dedicated Server)', false);
    }

    public function test_auth_pages_output_noindex_follow_meta(): void
    {
        foreach (['/login', '/register', '/password/reset'] as $uri) {
            $res = $this->get($uri);
            $res->assertOk();
            $res->assertSee('<meta name="robots" content="noindex, follow">', false);
        }
    }

    public function test_blog_and_sitemap_expose_articles_and_noscript_content(): void
    {
        $article = Article::create([
            'title' => 'Hướng dẫn đăng nhập Cloud VPS Windows & Linux',
            'slug' => 'huong-dan-dang-nhap-vps',
            'category' => 'vps',
            'excerpt' => 'Cách kết nối RDP Windows và SSH Linux trong 1 phút.',
            'content' => "## Bước 1\nMở Remote Desktop Connection và nhập IP máy chủ.",
            'is_published' => true,
            'published_at' => now()->subHour(),
        ]);

        $blogIndex = $this->get('/blog');
        $blogIndex->assertOk();
        $blogIndex->assertSee('<meta name="robots" content="index, follow">', false);
        $blogIndex->assertSee('CollectionPage', false);
        $blogIndex->assertSee('huong-dan-dang-nhap-vps', false);

        $blogFiltered = $this->get('/blog?search=vps');
        $blogFiltered->assertOk();
        $blogFiltered->assertSee('<meta name="robots" content="noindex, follow">', false);

        $blogShow = $this->get('/blog/' . $article->slug);
        $blogShow->assertOk();
        $blogShow->assertSee('<meta name="robots" content="index, follow">', false);
        $blogShow->assertSee('<noscript><main><article><h1>Hướng dẫn đăng nhập Cloud VPS', false);
        $blogShow->assertSee('Mở Remote Desktop Connection', false);

        $sitemap = $this->get('/sitemap.xml');
        $sitemap->assertOk();
        $sitemap->assertSee('/pricing', false);
        $sitemap->assertSee('/servers/store', false);
        $sitemap->assertSee('/blog/huong-dan-dang-nhap-vps', false);
    }
}
