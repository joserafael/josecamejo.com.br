<?php

namespace Tests\Feature;

use App\Database\Seeds\BlogSeeder;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

final class SeoMetaTagsTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = BlogSeeder::class;

    public function testSeoPostEndpointRendersOpenGraphTwitterCardAndJsonLd(): void
    {
        $res = $this->get('/seo/blog/welcome-to-my-blog');
        $res->assertStatus(200);

        $body = $res->getBody();
        $this->assertStringContainsString('name="robots" content="index, follow"', $body);
        $this->assertStringContainsString('property="og:type" content="article"', $body);
        $this->assertStringContainsString('property="og:title" content="Welcome to My Personal Blog"', $body);
        $this->assertStringContainsString('property="og:image"', $body);
        $this->assertStringContainsString('name="twitter:card" content="summary_large_image"', $body);
        $this->assertStringContainsString('name="twitter:title" content="Welcome to My Personal Blog"', $body);
        $this->assertStringContainsString('name="twitter:image"', $body);
        $this->assertStringContainsString('<script type="application/ld+json">', $body);
        $this->assertStringContainsString('"@type":"BlogPosting"', $body);
        $this->assertStringContainsString('"@type":"BreadcrumbList"', $body);
    }

    public function testSeoPostEndpointReturns404WithNoindexForMissingPost(): void
    {
        $res = $this->get('/seo/blog/non-existent-slug');
        $res->assertStatus(404);
        $this->assertStringContainsString('noindex', $res->getBody());
    }

    public function testSitemapXmlIncludesStaticRoutesAndPublishedPosts(): void
    {
        $res = $this->get('/sitemap.xml');
        $res->assertStatus(200);
        $this->assertStringContainsString('application/xml', $res->response()->getHeaderLine('Content-Type'));

        $body = (string) $res->response()->getBody();
        $this->assertStringContainsString('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', $body);
        $this->assertStringContainsString('/blog</loc>', $body);
        $this->assertStringContainsString('/privacy-policy</loc>', $body);
        $this->assertStringContainsString('/blog/welcome-to-my-blog</loc>', $body);
    }

    public function testRssXmlIncludesPublishedPosts(): void
    {
        $res = $this->get('/rss.xml');
        $res->assertStatus(200);
        $this->assertStringContainsString('application/rss+xml', $res->response()->getHeaderLine('Content-Type'));

        $body = (string) $res->response()->getBody();
        $this->assertStringContainsString('<rss version="2.0"', $body);
        $this->assertStringContainsString('<title>Welcome to My Personal Blog</title>', $body);
        $this->assertStringContainsString('/blog/welcome-to-my-blog</link>', $body);
    }
}
