<?php

namespace Tests\Feature;

use App\Database\Seeds\BlogSeeder;
use App\Libraries\MathChallenge;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

final class BlogPostsAndCommentsApiTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = BlogSeeder::class;

    private function loginAsAdmin(): string
    {
        $res = $this->withBodyFormat('json')->post('/api/v1/auth/login', [
            'email'    => 'admin@blog.local',
            'password' => 'password',
        ]);

        return json_decode($res->getJSON(), true)['token'];
    }

    /**
     * @return array{token: string, answer: int}
     */
    private function solvedChallenge(): array
    {
        $c = MathChallenge::generate();
        preg_match('/(\d+)\s*\+\s*(\d+)/', $c['question'], $m);

        return ['token' => $c['token'], 'answer' => (int) $m[1] + (int) $m[2]];
    }

    public function testPublicPostsListAndDetailIncrementViews(): void
    {
        $list = $this->get('/api/v1/posts');
        $list->assertStatus(200);
        $listJson = json_decode($list->getJSON(), true);
        $this->assertCount(1, $listJson['data']);
        $this->assertSame('welcome-to-my-blog', $listJson['data'][0]['slug']);

        $show = $this->get('/api/v1/posts/welcome-to-my-blog');
        $show->assertStatus(200);
        $showJson = json_decode($show->getJSON(), true);
        $this->assertSame(1, $showJson['data']['views_count']);
        $this->assertSame(0, (int) $showJson['data']['shares_count']);
        $this->assertNotEmpty($showJson['data']['tags']);
    }

    public function testSharePostIncrementsCounterAndStoresShareEvent(): void
    {
        $first = $this->post('/api/v1/posts/welcome-to-my-blog/share');
        $first->assertStatus(201);
        $firstJson = json_decode($first->getJSON(), true);
        $this->assertSame('welcome-to-my-blog', $firstJson['data']['slug']);
        $this->assertSame(1, $firstJson['data']['shares_count']);

        $second = $this->post('/api/v1/posts/welcome-to-my-blog/share');
        $second->assertStatus(201);
        $secondJson = json_decode($second->getJSON(), true);
        $this->assertSame(2, $secondJson['data']['shares_count']);

        $show = $this->get('/api/v1/posts/welcome-to-my-blog');
        $show->assertStatus(200);
        $showJson = json_decode($show->getJSON(), true);
        $this->assertSame(2, (int) $showJson['data']['shares_count']);

        $missing = $this->post('/api/v1/posts/does-not-exist/share');
        $missing->assertStatus(404);
    }

    public function testAdminPostCrudLifecycle(): void
    {
        $token = $this->loginAsAdmin();

        $created = $this->withHeaders(['Authorization' => "Bearer {$token}"])
            ->withBodyFormat('json')
            ->post('/api/v1/admin/posts', [
                'title'            => 'Testing Markdown Post',
                'content'          => "## Hello\n\nThis is **Markdown**.",
                'language'         => 'pt',
                'status'           => 'draft',
                'blog_category_id' => 1,
                'tag_ids'          => [1, 2],
            ]);
        $created->assertStatus(201);
        $post = json_decode($created->getJSON(), true)['data'];
        $id   = $post['id'];

        // Draft must not appear in public list
        $publicList = json_decode($this->get('/api/v1/posts')->getJSON(), true);
        $this->assertCount(1, $publicList['data']);

        // Publish post
        $updated = $this->withHeaders(['Authorization' => "Bearer {$token}"])
            ->withBodyFormat('json')
            ->patch("/api/v1/admin/posts/{$id}", ['status' => 'published']);
        $updated->assertStatus(200);

        $publicListAfter = json_decode($this->get('/api/v1/posts')->getJSON(), true);
        $this->assertCount(2, $publicListAfter['data']);

        // Delete post
        $deleted = $this->withHeaders(['Authorization' => "Bearer {$token}"])
            ->delete("/api/v1/admin/posts/{$id}");
        $deleted->assertStatus(200);
    }

    public function testCommentModerationAndAutoApprovalAfterTwoApproved(): void
    {
        $token = $this->loginAsAdmin();

        // Wrong math sum -> 400
        $cWrong  = $this->solvedChallenge();
        $badResp = $this->withBodyFormat('json')->post('/api/v1/posts/welcome-to-my-blog/comments', [
            'author_name'    => 'Jane Reader',
            'author_email'   => 'jane@example.com',
            'content'        => 'Wrong captcha test',
            'captcha_token'  => $cWrong['token'],
            'captcha_answer' => $cWrong['answer'] + 5,
        ]);
        $badResp->assertStatus(400);

        // Comment #1 -> pending -> approve
        $c1   = $this->solvedChallenge();
        $res1 = $this->withBodyFormat('json')->post('/api/v1/posts/welcome-to-my-blog/comments', [
            'author_name'    => 'Jane Reader',
            'author_email'   => 'jane@example.com',
            'content'        => 'First comment',
            'captcha_token'  => $c1['token'],
            'captcha_answer' => $c1['answer'],
        ]);
        $res1->assertStatus(201);
        $j1 = json_decode($res1->getJSON(), true);
        $this->assertFalse($j1['auto_approved']);
        $this->assertSame('pending', $j1['data']['status']);

        $this->withHeaders(['Authorization' => "Bearer {$token}"])
            ->patch("/api/v1/admin/comments/{$j1['data']['id']}/approve")
            ->assertStatus(200);

        // Comment #2 -> pending -> approve
        $c2   = $this->solvedChallenge();
        $res2 = $this->withBodyFormat('json')->post('/api/v1/posts/welcome-to-my-blog/comments', [
            'author_name'    => 'Jane Reader',
            'author_email'   => 'jane@example.com',
            'content'        => 'Second comment',
            'captcha_token'  => $c2['token'],
            'captcha_answer' => $c2['answer'],
        ]);
        $res2->assertStatus(201);
        $j2 = json_decode($res2->getJSON(), true);
        $this->assertFalse($j2['auto_approved']);
        $this->assertSame('pending', $j2['data']['status']);

        $this->withHeaders(['Authorization' => "Bearer {$token}"])
            ->patch("/api/v1/admin/comments/{$j2['data']['id']}/approve")
            ->assertStatus(200);

        // Comment #3 -> auto-approved immediately!
        $c3   = $this->solvedChallenge();
        $res3 = $this->withBodyFormat('json')->post('/api/v1/posts/welcome-to-my-blog/comments', [
            'author_name'    => 'Jane Reader',
            'author_email'   => 'jane@example.com',
            'content'        => 'Third comment auto-approved!',
            'captcha_token'  => $c3['token'],
            'captcha_answer' => $c3['answer'],
        ]);
        $res3->assertStatus(201);
        $j3 = json_decode($res3->getJSON(), true);
        $this->assertTrue($j3['auto_approved']);
        $this->assertSame('approved', $j3['data']['status']);
    }
}
