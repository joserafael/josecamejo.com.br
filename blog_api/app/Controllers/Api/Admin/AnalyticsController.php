<?php

namespace App\Controllers\Api\Admin;

use App\Controllers\Api\BaseApiController;
use CodeIgniter\HTTP\ResponseInterface;
use DateInterval;
use DatePeriod;
use DateTimeImmutable;

class AnalyticsController extends BaseApiController
{
    public function index(): ResponseInterface
    {
        $mode    = (string) ($this->request->getGet('mode') ?? 'days');
        $range   = $this->resolveDateRange($mode);
        $fromSql = $range['from'] . ' 00:00:00';
        $toSql   = $range['to'] . ' 23:59:59';

        $db = db_connect();

        // Summary totals
        $summaryRow = $db->table('site_visits')
            ->select('COUNT(*) AS total_visits, COUNT(DISTINCT ip_hash) AS unique_visitors', false)
            ->where('created_at >=', $fromSql)
            ->where('created_at <=', $toSql)
            ->get()
            ->getRowArray();

        $totalVisits    = (int) ($summaryRow['total_visits'] ?? 0);
        $uniqueVisitors = (int) ($summaryRow['unique_visitors'] ?? 0);

        // Timeline (DB-agnostic SUBSTR works identically on MySQL & SQLite)
        $substrLen = match ($range['group_by']) {
            'month' => 7,
            'hour'  => 13,
            default => 10,
        };
        $rawSeries = $db->table('site_visits')
            ->select("SUBSTR(created_at, 1, {$substrLen}) AS bucket, COUNT(*) AS visits, COUNT(DISTINCT ip_hash) AS unique_visitors", false)
            ->where('created_at >=', $fromSql)
            ->where('created_at <=', $toSql)
            ->groupBy("SUBSTR(created_at, 1, {$substrLen})", false)
            ->orderBy('bucket', 'ASC')
            ->get()
            ->getResultArray();

        $timeline = $this->fillTimeline($rawSeries, $range['from'], $range['to'], $range['group_by']);

        // Countries
        $countriesRaw = $db->table('site_visits')
            ->select('country AS name, MAX(country_code) AS code, COUNT(*) AS visits', false)
            ->where('created_at >=', $fromSql)
            ->where('created_at <=', $toSql)
            ->groupBy('country')
            ->orderBy('visits', 'DESC')
            ->limit(15)
            ->get()
            ->getResultArray();
        $countries = $this->withPercentages($countriesRaw, $totalVisits);

        // Cities
        $citiesRaw = $db->table('site_visits')
            ->select('city AS name, country, COUNT(*) AS visits', false)
            ->where('created_at >=', $fromSql)
            ->where('created_at <=', $toSql)
            ->groupBy(['city', 'country'])
            ->orderBy('visits', 'DESC')
            ->limit(15)
            ->get()
            ->getResultArray();
        $cities = $this->withPercentages($citiesRaw, $totalVisits);

        // Browsers
        $browsersRaw = $db->table('site_visits')
            ->select('browser AS name, COUNT(*) AS visits', false)
            ->where('created_at >=', $fromSql)
            ->where('created_at <=', $toSql)
            ->groupBy('browser')
            ->orderBy('visits', 'DESC')
            ->limit(10)
            ->get()
            ->getResultArray();
        $browsers = $this->withPercentages($browsersRaw, $totalVisits);

        // Operating Systems
        $osRaw = $db->table('site_visits')
            ->select('os AS name, COUNT(*) AS visits', false)
            ->where('created_at >=', $fromSql)
            ->where('created_at <=', $toSql)
            ->groupBy('os')
            ->orderBy('visits', 'DESC')
            ->limit(10)
            ->get()
            ->getResultArray();
        $operatingSystems = $this->withPercentages($osRaw, $totalVisits);

        // Traffic Sources (Referrers / UTM)
        $sourcesRaw = $db->table('site_visits')
            ->select('referrer_source AS name, COUNT(*) AS visits', false)
            ->where('created_at >=', $fromSql)
            ->where('created_at <=', $toSql)
            ->groupBy('referrer_source')
            ->orderBy('visits', 'DESC')
            ->limit(15)
            ->get()
            ->getResultArray();
        $sources = $this->withPercentages($sourcesRaw, $totalVisits);

        // Top Pages
        $topPagesRaw = $db->table('site_visits')
            ->select('site_visits.path, MAX(blog_posts.title) AS title, COUNT(*) AS visits', false)
            ->join('blog_posts', 'blog_posts.id = site_visits.blog_post_id', 'left')
            ->where('site_visits.created_at >=', $fromSql)
            ->where('site_visits.created_at <=', $toSql)
            ->groupBy('site_visits.path')
            ->orderBy('visits', 'DESC')
            ->limit(10)
            ->get()
            ->getResultArray();

        $topPages = array_map(static fn (array $row): array => [
            'path'   => (string) $row['path'],
            'title'  => $row['title'] !== null ? (string) $row['title'] : null,
            'visits' => (int) $row['visits'],
        ], $topPagesRaw);

        // Post Shares (filtered by selected date range)
        $sharesSummaryRow = $db->table('blog_post_shares')
            ->select('COUNT(*) AS total_shares', false)
            ->where('created_at >=', $fromSql)
            ->where('created_at <=', $toSql)
            ->get()
            ->getRowArray();

        $totalShares = (int) ($sharesSummaryRow['total_shares'] ?? 0);

        $topSharedRaw = $db->table('blog_post_shares')
            ->select('blog_post_shares.blog_post_id AS post_id, blog_posts.title, blog_posts.slug, blog_posts.shares_count AS all_time_shares, COUNT(*) AS shares', false)
            ->join('blog_posts', 'blog_posts.id = blog_post_shares.blog_post_id', 'inner')
            ->where('blog_post_shares.created_at >=', $fromSql)
            ->where('blog_post_shares.created_at <=', $toSql)
            ->groupBy(['blog_post_shares.blog_post_id', 'blog_posts.title', 'blog_posts.slug', 'blog_posts.shares_count'])
            ->orderBy('shares', 'DESC')
            ->orderBy('blog_posts.shares_count', 'DESC')
            ->limit(10)
            ->get()
            ->getResultArray();

        $topSharedPosts = array_map(static function (array $row) use ($totalShares): array {
            $shares = (int) ($row['shares'] ?? 0);

            return [
                'post_id'         => (int) $row['post_id'],
                'title'           => (string) $row['title'],
                'slug'            => (string) $row['slug'],
                'path'            => '/blog/' . $row['slug'],
                'shares'          => $shares,
                'all_time_shares' => (int) ($row['all_time_shares'] ?? $shares),
                'percentage'      => $totalShares > 0 ? round(($shares / $totalShares) * 100, 1) : 0.0,
            ];
        }, $topSharedRaw);

        return $this->respond([
            'data' => [
                'range' => $range,
                'summary' => [
                    'total_visits'    => $totalVisits,
                    'unique_visitors' => $uniqueVisitors,
                    'total_shares'    => $totalShares,
                    'top_country'     => $countries[0]['name'] ?? null,
                    'top_source'      => $sources[0]['name'] ?? null,
                    'top_shared_post' => $topSharedPosts[0]['title'] ?? null,
                ],
                'timeline'          => $timeline,
                'countries'         => $countries,
                'cities'            => $cities,
                'browsers'          => $browsers,
                'operating_systems' => $operatingSystems,
                'sources'           => $sources,
                'top_pages'         => $topPages,
                'top_shared_posts'  => $topSharedPosts,
            ],
        ]);
    }

    /**
     * @return array{mode: string, from: string, to: string, group_by: string}
     */
    private function resolveDateRange(string $mode): array
    {
        $today = new DateTimeImmutable('today');

        if ($mode === 'month') {
            $monthParam = trim((string) ($this->request->getGet('month') ?? ''));
            if (preg_match('/^\d{4}-\d{2}$/', $monthParam)) {
                $firstDay = DateTimeImmutable::createFromFormat('Y-m-d', $monthParam . '-01') ?: $today->modify('first day of this month');
            } else {
                $firstDay = $today->modify('first day of this month');
            }
            $lastDay = $firstDay->modify('last day of this month');

            return [
                'mode'     => 'month',
                'from'     => $firstDay->format('Y-m-d'),
                'to'       => $lastDay->format('Y-m-d'),
                'group_by' => 'day',
            ];
        }

        if ($mode === 'months') {
            $months = (int) ($this->request->getGet('months') ?? 12);
            $months = max(2, min(24, $months));

            $firstMonth = $today->modify('first day of this month')->modify('-' . ($months - 1) . ' months');
            $lastDay    = $today->modify('last day of this month');

            return [
                'mode'     => 'months',
                'from'     => $firstMonth->format('Y-m-d'),
                'to'       => $lastDay->format('Y-m-d'),
                'group_by' => 'month',
            ];
        }

        // Default: 'days'
        $fromParam = trim((string) ($this->request->getGet('from') ?? ''));
        $toParam   = trim((string) ($this->request->getGet('to') ?? ''));

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromParam) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $toParam)) {
            $fromDate = DateTimeImmutable::createFromFormat('Y-m-d', $fromParam);
            $toDate   = DateTimeImmutable::createFromFormat('Y-m-d', $toParam);
            if ($fromDate && $toDate && $fromDate <= $toDate) {
                $fromStr = $fromDate->format('Y-m-d');
                $toStr   = $toDate->format('Y-m-d');

                return [
                    'mode'     => 'days',
                    'from'     => $fromStr,
                    'to'       => $toStr,
                    'group_by' => $fromStr === $toStr ? 'hour' : 'day',
                ];
            }
        }

        $days = (int) ($this->request->getGet('days') ?? 30);
        $days = max(1, min(365, $days));

        $fromDate = $today->modify('-' . ($days - 1) . ' days');
        $fromStr  = $fromDate->format('Y-m-d');
        $toStr    = $today->format('Y-m-d');

        return [
            'mode'     => 'days',
            'from'     => $fromStr,
            'to'       => $toStr,
            'group_by' => $fromStr === $toStr ? 'hour' : 'day',
        ];
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<array{label: string, visits: int, unique_visitors: int}>
     */
    private function fillTimeline(array $rows, string $from, string $to, string $groupBy): array
    {
        $indexed = [];
        foreach ($rows as $row) {
            $indexed[(string) $row['bucket']] = [
                'visits'          => (int) $row['visits'],
                'unique_visitors' => (int) $row['unique_visitors'],
            ];
        }

        $start = new DateTimeImmutable($from);
        $end   = new DateTimeImmutable($to);

        $result = [];
        if ($groupBy === 'month') {
            $cursor = $start->modify('first day of this month');
            $limit  = $end->modify('first day of this month');
            while ($cursor <= $limit) {
                $key      = $cursor->format('Y-m');
                $result[] = [
                    'label'           => $key,
                    'visits'          => $indexed[$key]['visits'] ?? 0,
                    'unique_visitors' => $indexed[$key]['unique_visitors'] ?? 0,
                ];
                $cursor = $cursor->modify('+1 month');
            }

            return $result;
        }

        if ($groupBy === 'hour') {
            for ($hour = 0; $hour < 24; $hour++) {
                $hourStr  = sprintf('%02d', $hour);
                $key      = "{$from} {$hourStr}";
                $result[] = [
                    'label'           => "{$hourStr}:00",
                    'visits'          => $indexed[$key]['visits'] ?? 0,
                    'unique_visitors' => $indexed[$key]['unique_visitors'] ?? 0,
                ];
            }

            return $result;
        }

        $period = new DatePeriod($start, new DateInterval('P1D'), $end->modify('+1 day'));
        foreach ($period as $date) {
            $key      = $date->format('Y-m-d');
            $result[] = [
                'label'           => $key,
                'visits'          => $indexed[$key]['visits'] ?? 0,
                'unique_visitors' => $indexed[$key]['unique_visitors'] ?? 0,
            ];
        }

        return $result;
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    private function withPercentages(array $rows, int $total): array
    {
        return array_map(static function (array $row) use ($total): array {
            $visits = (int) ($row['visits'] ?? 0);
            $item   = [
                'name'       => (string) ($row['name'] ?: 'Unknown'),
                'visits'     => $visits,
                'percentage' => $total > 0 ? round(($visits / $total) * 100, 1) : 0.0,
            ];

            if (array_key_exists('code', $row)) {
                $item['code'] = $row['code'] !== null ? (string) $row['code'] : null;
            }
            if (array_key_exists('country', $row)) {
                $item['country'] = (string) ($row['country'] ?: 'Unknown');
            }

            return $item;
        }, $rows);
    }
}
