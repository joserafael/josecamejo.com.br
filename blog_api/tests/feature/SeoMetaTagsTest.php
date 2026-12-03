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

    public function testRssXmlFiltersByLanguage(): void
    {
        $postModel = new \App\Models\BlogPostModel();
        $enPost    = $postModel->where('slug', 'welcome-to-my-blog')->first();

        $postModel->insert([
            'title'            => 'Bem-vindo ao Blog',
            'slug'             => 'bem-vindo-ao-blog',
            'excerpt'          => 'Primeiro post em português.',
            'content'          => 'Conteúdo em português.',
            'language'         => 'pt',
            'status'           => 'published',
            'published_at'     => date('Y-m-d H:i:s'),
            'blog_category_id' => $enPost['blog_category_id'],
            'user_id'          => $enPost['user_id'],
        ]);

        $resEn = $this->get('/rss/en.xml');
        $resEn->assertStatus(200);
        $bodyEn = (string) $resEn->response()->getBody();
        $this->assertStringContainsString('<language>en-US</language>', $bodyEn);
        $this->assertStringContainsString('/rss/en.xml', $bodyEn);
        $this->assertStringContainsString('<title>Welcome to My Personal Blog</title>', $bodyEn);
        $this->assertStringNotContainsString('Bem-vindo ao Blog', $bodyEn);

        $resPt = $this->get('/rss/pt.xml');
        $resPt->assertStatus(200);
        $bodyPt = (string) $resPt->response()->getBody();
        $this->assertStringContainsString('<language>pt-BR</language>', $bodyPt);
        $this->assertStringContainsString('/rss/pt.xml', $bodyPt);
        $this->assertStringContainsString('<title>Bem-vindo ao Blog</title>', $bodyPt);
        $this->assertStringNotContainsString('Welcome to My Personal Blog', $bodyPt);

        $resEs = $this->get('/rss/es.xml');
        $resEs->assertStatus(200);
        $bodyEs = (string) $resEs->response()->getBody();
        $this->assertStringContainsString('<language>es-ES</language>', $bodyEs);
        $this->assertStringContainsString('/rss/es.xml', $bodyEs);
        $this->assertStringNotContainsString('Welcome to My Personal Blog', $bodyEs);
        $this->assertStringNotContainsString('Bem-vindo ao Blog', $bodyEs);

        $resInvalid = $this->get('/rss.xml?lang=fr');
        $resInvalid->assertStatus(404);
    }
}
