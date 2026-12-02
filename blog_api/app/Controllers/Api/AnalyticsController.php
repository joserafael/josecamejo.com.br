<?php

namespace App\Controllers\Api;

use App\Libraries\GeoIpResolver;
use App\Libraries\VisitParser;
use App\Models\BlogPostModel;
use App\Models\SiteVisitModel;
use CodeIgniter\HTTP\ResponseInterface;

class AnalyticsController extends BaseApiController
{
    public function track(): ResponseInterface
    {
        $payload = $this->getPayload();

        $path = trim((string) ($payload['path'] ?? '/'));
        if ($path === '' || str_starts_with($path, '/admin')) {
            return $this->respond(['tracked' => false], 200);
        }
        $path = mb_substr($path, 0, 255);

        $ua     = $this->request->getHeaderLine('User-Agent');
        $parsed = VisitParser::parseUserAgent($ua);

        if ($parsed['is_bot']) {
            return $this->respond(['tracked' => false], 200);
        }

        $geo = GeoIpResolver::resolve($this->request);

        $ownHost  = $this->request->getUri()->getHost();
        $referrer = isset($payload['referrer']) ? (string) $payload['referrer'] : $this->request->getHeaderLine('Referer');
        $utm      = isset($payload['utm_source']) ? (string) $payload['utm_source'] : null;
        $refInfo  = VisitParser::parseReferrer($referrer, $utm, $ownHost);

        $postId   = null;
        $postSlug = trim((string) ($payload['post_slug'] ?? ''));
        if ($postSlug === '' && preg_match('#^/blog/([^/?\#]+)#', $path, $m)) {
            $postSlug = rawurldecode($m[1]);
        }

        if ($postSlug !== '') {
            $post = (new BlogPostModel())
                ->select('id')
                ->where('slug', $postSlug)
                ->where('status', 'published')
                ->first();
            if ($post) {
                $postId = (int) $post['id'];
            }
        }

        $visitModel = new SiteVisitModel();
        $visitModel->insert([
            'blog_post_id'    => $postId,
            'path'            => $path,
            'ip_hash'         => GeoIpResolver::hashIp($geo['ip']),
            'country'         => $geo['country'],
            'country_code'    => $geo['country_code'],
            'city'            => $geo['city'],
            'browser'         => $parsed['browser'],
            'os'              => $parsed['os'],
            'device_type'     => $parsed['device_type'],
            'referrer_source' => $refInfo['source'],
            'referrer_url'    => $refInfo['url'],
            'utm_source'      => $refInfo['utm_source'],
            'created_at'      => date('Y-m-d H:i:s'),
        ]);

        return $this->respondCreated(['tracked' => true]);
    }
}
