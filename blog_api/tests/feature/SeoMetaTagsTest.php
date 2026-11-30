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

    public function testSeoPostEndpointRendersOpenGraphAndTwitterCardMetaTags(): void
    {
        $res = $this->get('/seo/blog/welcome-to-my-blog');
        $res->assertStatus(200);

        $body = $res->getBody();
        $this->assertStringContainsString('property="og:type" content="article"', $body);
        $this->assertStringContainsString('property="og:title" content="Welcome to My Personal Blog"', $body);
        $this->assertStringContainsString('property="og:image"', $body);
        $this->assertStringContainsString('name="twitter:card" content="summary_large_image"', $body);
        $this->assertStringContainsString('name="twitter:title" content="Welcome to My Personal Blog"', $body);
        $this->assertStringContainsString('name="twitter:image"', $body);
    }

    public function testSeoPostEndpointReturns404ForMissingPost(): void
    {
        $res = $this->get('/seo/blog/non-existent-slug');
        $res->assertStatus(404);
    }
}
