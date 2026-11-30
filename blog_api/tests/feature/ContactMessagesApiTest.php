<?php

namespace Tests\Feature;

use App\Database\Seeds\BlogSeeder;
use App\Libraries\MathChallenge;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

final class ContactMessagesApiTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = BlogSeeder::class;

    protected function setUp(): void
    {
        parent::setUp();
        cache()->clean();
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

    public function testCaptchaEndpointReturnsQuestionAndToken(): void
    {
        $res = $this->get('/api/v1/captcha');
        $res->assertStatus(200);
        $json = json_decode($res->getJSON(), true);
        $this->assertArrayHasKey('question', $json);
        $this->assertArrayHasKey('token', $json);
    }

    public function testContactFormValidatesMathAndEnforcesThirtyMinuteCooldown(): void
    {
        // Wrong sum -> 400
        $cBad = $this->solvedChallenge();
        $bad  = $this->withBodyFormat('json')->post('/api/v1/messages', [
            'name'           => 'Visitor',
            'email'          => 'visitor@example.com',
            'subject'        => 'Hello',
            'message'        => 'Testing wrong math answer.',
            'captcha_token'  => $cBad['token'],
            'captcha_answer' => $cBad['answer'] + 3,
        ]);
        $bad->assertStatus(400);

        // Right sum -> 201
        $cOk = $this->solvedChallenge();
        $ok  = $this->withBodyFormat('json')->post('/api/v1/messages', [
            'name'           => 'Visitor',
            'email'          => 'visitor@example.com',
            'subject'        => 'Hello',
            'message'        => 'Testing valid contact submission.',
            'captcha_token'  => $cOk['token'],
            'captcha_answer' => $cOk['answer'],
        ]);
        $ok->assertStatus(201);
        $okJson = json_decode($ok->getJSON(), true);
        $this->assertSame(1800, $okJson['cooldown_seconds']);
        $messageId = $okJson['data']['id'];

        // Immediate 2nd submission -> 429 Too Many Requests
        $c2   = $this->solvedChallenge();
        $rate = $this->withBodyFormat('json')->post('/api/v1/messages', [
            'name'           => 'Visitor',
            'email'          => 'visitor@example.com',
            'subject'        => 'Spam',
            'message'        => 'Trying to send again immediately.',
            'captcha_token'  => $c2['token'],
            'captcha_answer' => $c2['answer'],
        ]);
        $rate->assertStatus(429);
        $rateJson = json_decode($rate->getJSON(), true);
        $this->assertGreaterThan(0, $rateJson['retry_after_seconds']);

        // Admin reads and replies to message
        $login = $this->withBodyFormat('json')->post('/api/v1/auth/login', [
            'email'    => 'admin@blog.local',
            'password' => 'password',
        ]);
        $token = json_decode($login->getJSON(), true)['token'];

        $show = $this->withHeaders(['Authorization' => "Bearer {$token}"])
            ->get("/api/v1/admin/messages/{$messageId}");
        $show->assertStatus(200);
        $showJson = json_decode($show->getJSON(), true);
        $this->assertSame(1, (int) $showJson['data']['is_read']);

        $reply = $this->withHeaders(['Authorization' => "Bearer {$token}"])
            ->withBodyFormat('json')
            ->post("/api/v1/admin/messages/{$messageId}/reply", [
                'admin_reply' => 'Thanks for contacting me!',
                'send_email'  => 0,
            ]);
        $reply->assertStatus(200);
        $replyJson = json_decode($reply->getJSON(), true);
        $this->assertSame(1, (int) $replyJson['data']['is_replied']);
        $this->assertSame('Thanks for contacting me!', $replyJson['data']['admin_reply']);
    }
}
