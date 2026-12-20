<?php

namespace Tests\Feature;

use App\Database\Seeds\BlogSeeder;
use App\Models\BlogPostShareModel;
use App\Models\SiteVisitModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

final class AnalyticsApiTest extends CIUnitTestCase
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

    public function testTrackVisitCapturesGeoBrowserOsAndSource(): void
    {
        $res = $this->withHeaders([
            'User-Agent'   => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36',
            'CF-IPCountry' => 'BR',
            'CF-IPCity'    => 'Sao%20Paulo',
        ])->withBodyFormat('json')->post('/api/v1/analytics/visit', [
            'path'      => '/blog/welcome-to-my-blog',
            'post_slug' => 'welcome-to-my-blog',
            'referrer'  => 'https://www.google.com/search?q=blog',
        ]);

        $res->assertStatus(201);
        $this->assertTrue(json_decode($res->getJSON(), true)['tracked']);

        $visit = (new SiteVisitModel())->orderBy('id', 'DESC')->first();
        $this->assertNotNull($visit);
        $this->assertSame('BR', $visit['country_code']);
        $this->assertSame('Brazil', $visit['country']);
        $this->assertSame('Sao Paulo', $visit['city']);
        $this->assertSame('Chrome', $visit['browser']);
        $this->assertSame('macOS', $visit['os']);
        $this->assertSame('Google', $visit['referrer_source']);
        $this->assertNotNull($visit['blog_post_id']);
    }

    public function testTrackVisitSkipsBotsAndAdminRoutes(): void
    {
        $botRes = $this->withHeaders([
            'User-Agent' => 'Googlebot/2.1 (+http://www.google.com/bot.html)',
        ])->withBodyFormat('json')->post('/api/v1/analytics/visit', [
            'path' => '/blog/welcome-to-my-blog',
        ]);
        $botRes->assertStatus(200);
        $this->assertFalse(json_decode($botRes->getJSON(), true)['tracked']);

        $adminRes = $this->withHeaders([
            'User-Agent' => 'Mozilla/5.0 Chrome/130.0.0.0 Safari/537.36',
        ])->withBodyFormat('json')->post('/api/v1/analytics/visit', [
            'path' => '/admin/posts',
        ]);
        $adminRes->assertStatus(200);
        $this->assertFalse(json_decode($adminRes->getJSON(), true)['tracked']);

        $this->assertSame(0, (new SiteVisitModel())->countAllResults());
    }

    public function testAdminAnalyticsRequiresAuth(): void
    {
        $res = $this->get('/api/v1/admin/analytics');
        $res->assertStatus(401);
    }

    public function testAdminAnalyticsBreakdownAndDayMonthFilters(): void
    {
        $model = new SiteVisitModel();
        $today = date('Y-m-d');
        $month = date('Y-m');
        $prevMonthDate = date('Y-m-d', strtotime('-45 days'));

        $model->insertBatch([
            [
                'blog_post_id'    => 1,
                'path'            => '/blog/welcome-to-my-blog',
                'ip_hash'         => 'hash-1',
                'country'         => 'Brazil',
                'country_code'    => 'BR',
                'city'            => 'São Paulo',
                'browser'         => 'Chrome',
                'os'              => 'Windows',
                'device_type'     => 'desktop',
                'referrer_source' => 'Google',
                'created_at'      => $today . ' 10:00:00',
            ],
            [
                'blog_post_id'    => 1,
                'path'            => '/blog/welcome-to-my-blog',
                'ip_hash'         => 'hash-2',
                'country'         => 'Spain',
                'country_code'    => 'ES',
                'city'            => 'Madrid',
                'browser'         => 'Safari',
                'os'              => 'iOS',
                'device_type'     => 'mobile',
                'referrer_source' => 'LinkedIn',
                'created_at'      => $today . ' 12:00:00',
            ],
            [
                'blog_post_id'    => null,
                'path'            => '/',
                'ip_hash'         => 'hash-1',
                'country'         => 'Brazil',
                'country_code'    => 'BR',
                'city'            => 'Curitiba',
                'browser'         => 'Firefox',
                'os'              => 'Linux',
                'device_type'     => 'desktop',
                'referrer_source' => 'Direct',
                'created_at'      => $prevMonthDate . ' 09:00:00',
            ],
        ]);

        $token = $this->loginAsAdmin();

        // Filter by last 7 days (should include only today's 2 visits)
        $daysRes = $this->withHeaders(['Authorization' => "Bearer {$token}"])
            ->get('/api/v1/admin/analytics?mode=days&days=7');
        $daysRes->assertStatus(200);
        $daysData = json_decode($daysRes->getJSON(), true)['data'];

        $this->assertSame('day', $daysData['range']['group_by']);
        $this->assertCount(7, $daysData['timeline']);
        $this->assertSame(2, $daysData['summary']['total_visits']);
        $this->assertSame(2, $daysData['summary']['unique_visitors']);
        $this->assertCount(2, $daysData['countries']);
        $this->assertCount(2, $daysData['cities']);
        $this->assertCount(2, $daysData['browsers']);
        $this->assertCount(2, $daysData['operating_systems']);
        $this->assertCount(2, $daysData['sources']);

        // Filter by specific month (current month -> 2 visits)
        $monthRes = $this->withHeaders(['Authorization' => "Bearer {$token}"])
            ->get("/api/v1/admin/analytics?mode=month&month={$month}");
        $monthRes->assertStatus(200);
        $monthData = json_decode($monthRes->getJSON(), true)['data'];

        $this->assertSame('month', $monthData['range']['mode']);
        $this->assertSame('day', $monthData['range']['group_by']);
        $this->assertSame(2, $monthData['summary']['total_visits']);

        // Filter by last 6 months (should include all 3 visits, grouped by month)
        $monthsRes = $this->withHeaders(['Authorization' => "Bearer {$token}"])
            ->get('/api/v1/admin/analytics?mode=months&months=6');
        $monthsRes->assertStatus(200);
        $monthsData = json_decode($monthsRes->getJSON(), true)['data'];

        $this->assertSame('month', $monthsData['range']['group_by']);
        $this->assertCount(6, $monthsData['timeline']);
        $this->assertSame(3, $monthsData['summary']['total_visits']);
        $this->assertSame(2, $monthsData['summary']['unique_visitors']);
        $this->assertSame('Brazil', $monthsData['summary']['top_country']);

        // Filter by today (days=1 -> grouped by hour, 24 buckets)
        $todayRes = $this->withHeaders(['Authorization' => "Bearer {$token}"])
            ->get('/api/v1/admin/analytics?mode=days&days=1');
        $todayRes->assertStatus(200);
        $todayData = json_decode($todayRes->getJSON(), true)['data'];

        $this->assertSame('days', $todayData['range']['mode']);
        $this->assertSame($today, $todayData['range']['from']);
        $this->assertSame($today, $todayData['range']['to']);
        $this->assertSame('hour', $todayData['range']['group_by']);
        $this->assertCount(24, $todayData['timeline']);
        $this->assertSame('00:00', $todayData['timeline'][0]['label']);
        $this->assertSame(1, $todayData['timeline'][10]['visits']);
        $this->assertSame(1, $todayData['timeline'][12]['visits']);
        $this->assertSame(2, $todayData['summary']['total_visits']);
    }

    public function testAdminAnalyticsIncludesPostSharesFilteredByDateRange(): void
    {
        $shareModel    = new BlogPostShareModel();
        $today         = date('Y-m-d');
        $prevMonthDate = date('Y-m-d', strtotime('-45 days'));

        $shareModel->insertBatch([
            [
                'blog_post_id' => 1,
                'ip_hash'      => 'share-hash-1',
                'created_at'   => $today . ' 10:15:00',
            ],
            [
                'blog_post_id' => 1,
                'ip_hash'      => 'share-hash-2',
                'created_at'   => $today . ' 11:30:00',
            ],
            [
                'blog_post_id' => 1,
                'ip_hash'      => 'share-hash-3',
                'created_at'   => $prevMonthDate . ' 09:00:00',
            ],
        ]);
        db_connect()->table('blog_posts')->where('id', 1)->update(['shares_count' => 3]);

        $token = $this->loginAsAdmin();

        // Last 7 days -> only today's 2 shares
        $daysRes = $this->withHeaders(['Authorization' => "Bearer {$token}"])
            ->get('/api/v1/admin/analytics?mode=days&days=7');
        $daysRes->assertStatus(200);
        $daysData = json_decode($daysRes->getJSON(), true)['data'];

        $this->assertSame(2, $daysData['summary']['total_shares']);
        $this->assertSame('Welcome to My Personal Blog', $daysData['summary']['top_shared_post']);
        $this->assertCount(1, $daysData['top_shared_posts']);
        $this->assertSame(2, $daysData['top_shared_posts'][0]['shares']);
        $this->assertSame(3, $daysData['top_shared_posts'][0]['all_time_shares']);
        $this->assertSame(100.0, (float) $daysData['top_shared_posts'][0]['percentage']);

        // Last 6 months -> all 3 shares
        $monthsRes = $this->withHeaders(['Authorization' => "Bearer {$token}"])
            ->get('/api/v1/admin/analytics?mode=months&months=6');
        $monthsRes->assertStatus(200);
        $monthsData = json_decode($monthsRes->getJSON(), true)['data'];

        $this->assertSame(3, $monthsData['summary']['total_shares']);
        $this->assertSame(3, $monthsData['top_shared_posts'][0]['shares']);
    }
}
