<?php

namespace App\Controllers;

use App\Models\BlogPostModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Renders SEO endpoints:
 * - Dynamic XML Sitemap (/sitemap.xml)
 * - Dynamic RSS 2.0 Feed (/rss.xml)
 * - Lightweight SSR HTML with Open Graph, Twitter/X Card, and JSON-LD
 *   for social media and search crawlers (/seo/blog/:slug).
 */
class SeoController extends BaseController
{
    private const SITE_NAME   = 'José Rafael Camejo';
    private const SITE_DESC   = 'Full Stack Developer passionate about PHP, Ruby, Python, Vue.js, AI, Agent Skills, and scalable web architecture.';
    private const FALLBACK_URL = 'https://josecamejo.com.br';

    private function resolveBaseUrl(): string
    {
        $baseUrl = rtrim((string) config('App')->baseURL, '/');
        if ($baseUrl === '' || str_contains($baseUrl, 'localhost')) {
            return self::FALLBACK_URL;
        }

        return $baseUrl;
    }

    private function toAbsoluteUrl(string $baseUrl, string $pathOrUrl): string
    {
        if ($pathOrUrl === '') {
            return $baseUrl . '/images/profile.jpg';
        }
        if (preg_match('#^https?://#i', $pathOrUrl)) {
            return $pathOrUrl;
        }

        return $baseUrl . '/' . ltrim($pathOrUrl, '/');
    }

    private function xmlEscape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function htmlEscape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function formatIsoDate(?string $dateStr): string
    {
        if (empty($dateStr)) {
            return '';
        }
        $ts = strtotime($dateStr);

        return $ts !== false ? date('c', $ts) : '';
    }

    public function sitemap(): ResponseInterface
    {
        $baseUrl = $this->resolveBaseUrl();
        $posts   = (new BlogPostModel())
            ->select('slug, updated_at, published_at, created_at')
            ->where('status', 'published')
            ->orderBy('published_at', 'DESC')
            ->orderBy('id', 'DESC')
            ->findAll();

        $latestDate = '';
        if ($posts !== []) {
            $first      = $posts[0];
            $latestDate = $this->formatIsoDate((string) ($first['updated_at'] ?: $first['published_at'] ?: $first['created_at']));
        }

        $urls = [
            [
                'loc'        => $baseUrl . '/',
                'lastmod'    => $latestDate,
                'changefreq' => 'weekly',
                'priority'   => '1.0',
            ],
            [
                'loc'        => $baseUrl . '/blog',
                'lastmod'    => $latestDate,
                'changefreq' => 'daily',
                'priority'   => '0.9',
            ],
            [
                'loc'        => $baseUrl . '/privacy-policy',
                'lastmod'    => '',
                'changefreq' => 'yearly',
                'priority'   => '0.3',
            ],
        ];

        foreach ($posts as $post) {
            $lastmod = $this->formatIsoDate((string) ($post['updated_at'] ?: $post['published_at'] ?: $post['created_at']));
            $urls[]  = [
                'loc'        => $baseUrl . '/blog/' . rawurlencode((string) $post['slug']),
                'lastmod'    => $lastmod,
                'changefreq' => 'monthly',
                'priority'   => '0.8',
            ];
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        foreach ($urls as $item) {
            $xml .= "  <url>\n";
            $xml .= '    <loc>' . $this->xmlEscape($item['loc']) . "</loc>\n";
            if ($item['lastmod'] !== '') {
                $xml .= '    <lastmod>' . $this->xmlEscape($item['lastmod']) . "</lastmod>\n";
            }
            $xml .= '    <changefreq>' . $this->xmlEscape($item['changefreq']) . "</changefreq>\n";
            $xml .= '    <priority>' . $this->xmlEscape($item['priority']) . "</priority>\n";
            $xml .= "  </url>\n";
        }

        $xml .= "</urlset>\n";

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->setHeader('Cache-Control', 'public, max-age=3600')
            ->setBody($xml);
    }

    public function rss(?string $lang = null): ResponseInterface
    {
        $rssLangMeta = [
            'pt' => [
                'code'        => 'pt-BR',
                'title'       => self::SITE_NAME . ' — Blog (Português)',
                'description' => 'Desenvolvedor Full Stack apaixonado por PHP, Ruby, Python, Vue.js, IA, Agent Skills e arquitetura web escalável.',
            ],
            'en' => [
                'code'        => 'en-US',
                'title'       => self::SITE_NAME . ' — Blog (English)',
                'description' => self::SITE_DESC,
            ],
            'es' => [
                'code'        => 'es-ES',
                'title'       => self::SITE_NAME . ' — Blog (Español)',
                'description' => 'Desarrollador Full Stack apasionado por PHP, Ruby, Python, Vue.js, IA, Agent Skills y arquitectura web escalable.',
            ],
        ];

        $lang = $lang !== null ? strtolower(trim($lang)) : strtolower(trim((string) $this->request->getGet('lang')));
        if ($lang !== '' && ! isset($rssLangMeta[$lang])) {
            return $this->response->setStatusCode(404)->setBody('Not Found');
        }

        $baseUrl   = $this->resolveBaseUrl();
        $postModel = new BlogPostModel();
        $query     = $postModel->where('status', 'published');
        if ($lang !== '') {
            $query->where('language', $lang);
        }

        $posts = $query
            ->orderBy('published_at', 'DESC')
            ->orderBy('id', 'DESC')
            ->findAll(30);

        $posts = $postModel->hydrateRelations($posts);

        $lastBuildTs = time();
        if ($posts !== []) {
            $firstDate = (string) ($posts[0]['updated_at'] ?: $posts[0]['published_at'] ?: $posts[0]['created_at']);
            $parsed    = strtotime($firstDate);
            if ($parsed !== false) {
                $lastBuildTs = $parsed;
            }
        }

        $channelTitle = $lang !== '' ? $rssLangMeta[$lang]['title'] : self::SITE_NAME . ' — Blog';
        $channelDesc  = $lang !== '' ? $rssLangMeta[$lang]['description'] : self::SITE_DESC;
        $selfUrl      = $lang !== '' ? "{$baseUrl}/rss/{$lang}.xml" : "{$baseUrl}/rss.xml";

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">' . "\n"
            . "  <channel>\n"
            . '    <title>' . $this->xmlEscape($channelTitle) . "</title>\n"
            . '    <link>' . $this->xmlEscape($baseUrl . '/blog') . "</link>\n"
            . '    <description>' . $this->xmlEscape($channelDesc) . "</description>\n"
            . ($lang !== '' ? '    <language>' . $this->xmlEscape($rssLangMeta[$lang]['code']) . "</language>\n" : '')
            . '    <lastBuildDate>' . $this->xmlEscape(date('r', $lastBuildTs)) . "</lastBuildDate>\n"
            . '    <atom:link href="' . $this->xmlEscape($selfUrl) . '" rel="self" type="application/rss+xml" />' . "\n";

        foreach ($posts as $post) {
            $postUrl = $baseUrl . '/blog/' . rawurlencode((string) $post['slug']);
            $rawDesc = trim((string) ($post['meta_description'] ?: $post['excerpt'] ?: strip_tags((string) $post['content'])));
            $desc    = mb_strimwidth(preg_replace('/\s+/', ' ', $rawDesc) ?? '', 0, 300, '...');
            $pubRaw  = (string) ($post['published_at'] ?: $post['created_at']);
            $pubTs   = strtotime($pubRaw);

            $xml .= "    <item>\n";
            $xml .= '      <title>' . $this->xmlEscape((string) $post['title']) . "</title>\n";
            $xml .= '      <link>' . $this->xmlEscape($postUrl) . "</link>\n";
            $xml .= '      <guid isPermaLink="true">' . $this->xmlEscape($postUrl) . "</guid>\n";
            if ($pubTs !== false) {
                $xml .= '      <pubDate>' . $this->xmlEscape(date('r', $pubTs)) . "</pubDate>\n";
            }
            if (! empty($post['category']['name'])) {
                $xml .= '      <category>' . $this->xmlEscape((string) $post['category']['name']) . "</category>\n";
            }
            $xml .= '      <description>' . $this->xmlEscape($desc) . "</description>\n";
            $xml .= "    </item>\n";
        }

        $xml .= "  </channel>\n</rss>\n";

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', 'application/rss+xml; charset=UTF-8')
            ->setHeader('Cache-Control', 'public, max-age=3600')
            ->setBody($xml);
    }

    public function post(string $slug): ResponseInterface
    {
        $postModel = new BlogPostModel();
        $post      = $postModel
            ->where('slug', $slug)
            ->where('status', 'published')
            ->first();

        $baseUrl = $this->resolveBaseUrl();

        if (! $post) {
            return $this->response
                ->setStatusCode(404)
                ->setHeader('Content-Type', 'text/html; charset=UTF-8')
                ->setBody('<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="robots" content="noindex, nofollow"><title>404 — Not Found</title></head><body><h1>Not Found</h1></body></html>');
        }

        $hydrated = $postModel->hydrateRelations([$post]);
        $post     = $hydrated[0];

        $title       = trim((string) ($post['meta_title'] ?: $post['title']));
        $rawDesc     = trim((string) ($post['meta_description'] ?: $post['excerpt'] ?: strip_tags((string) $post['content'])));
        $description = mb_strimwidth(preg_replace('/\s+/', ' ', $rawDesc) ?? '', 0, 200, '...');
        $url         = "{$baseUrl}/blog/" . rawurlencode((string) $post['slug']);
        $image       = $this->toAbsoluteUrl($baseUrl, (string) ($post['featured_image'] ?: '/images/profile.jpg'));

        $lang      = (string) ($post['language'] ?: 'en');
        $localeMap = ['pt' => 'pt_BR', 'en' => 'en_US', 'es' => 'es_ES'];
        $ogLocale  = $localeMap[$lang] ?? 'en_US';

        $published  = $this->formatIsoDate($post['published_at'] ?? null);
        $modified   = $this->formatIsoDate($post['updated_at'] ?? null) ?: $published;
        $authorName = (string) ($post['author']['name'] ?? self::SITE_NAME);
        $category   = (string) ($post['category']['name'] ?? '');
        $tags       = array_values(array_filter(array_map(
            static fn (array $t): string => (string) ($t['name'] ?? ''),
            $post['tags'] ?? []
        )));

        $blogPosting = [
            '@type'            => 'BlogPosting',
            'headline'         => $title,
            'description'      => $description,
            'image'            => [$image],
            'url'              => $url,
            'inLanguage'       => $lang,
            'mainEntityOfPage' => [
                '@type' => 'WebPage',
                '@id'   => $url,
            ],
            'author'           => [
                '@type' => 'Person',
                'name'  => $authorName,
                'url'   => $baseUrl . '/',
            ],
            'publisher'        => [
                '@type' => 'Person',
                'name'  => self::SITE_NAME,
                'url'   => $baseUrl . '/',
                'image' => $baseUrl . '/images/profile.jpg',
            ],
        ];

        if ($published !== '') {
            $blogPosting['datePublished'] = $published;
        }
        if ($modified !== '') {
            $blogPosting['dateModified'] = $modified;
        }
        if ($category !== '') {
            $blogPosting['articleSection'] = $category;
        }
        if ($tags !== []) {
            $blogPosting['keywords'] = implode(', ', $tags);
        }

        $jsonLd = [
            '@context' => 'https://schema.org',
            '@graph'   => [
                $blogPosting,
                [
                    '@type'           => 'BreadcrumbList',
                    'itemListElement' => [
                        [
                            '@type'    => 'ListItem',
                            'position' => 1,
                            'name'     => 'Home',
                            'item'     => $baseUrl . '/',
                        ],
                        [
                            '@type'    => 'ListItem',
                            'position' => 2,
                            'name'     => 'Blog',
                            'item'     => $baseUrl . '/blog',
                        ],
                        [
                            '@type'    => 'ListItem',
                            'position' => 3,
                            'name'     => $title,
                            'item'     => $url,
                        ],
                    ],
                ],
            ],
        ];

        $jsonLdString = json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?: '{}';

        $e = fn (string $v): string => $this->htmlEscape($v);

        $tagMetas = '';
        foreach ($tags as $tagName) {
            $tagMetas .= '<meta property="article:tag" content="' . $e($tagName) . '">';
        }

        $plainBody = trim(strip_tags((string) ($post['content'] ?? '')));

        $html = '<!DOCTYPE html>'
            . '<html lang="' . $e($lang) . '">'
            . '<head>'
            . '<meta charset="UTF-8">'
            . '<title>' . $e($title) . ' — ' . self::SITE_NAME . '</title>'
            . '<meta name="description" content="' . $e($description) . '">'
            . '<meta name="robots" content="index, follow">'
            . '<link rel="canonical" href="' . $e($url) . '">'
            . '<meta property="og:type" content="article">'
            . '<meta property="og:site_name" content="' . self::SITE_NAME . '">'
            . '<meta property="og:title" content="' . $e($title) . '">'
            . '<meta property="og:description" content="' . $e($description) . '">'
            . '<meta property="og:url" content="' . $e($url) . '">'
            . '<meta property="og:image" content="' . $e($image) . '">'
            . '<meta property="og:image:alt" content="' . $e($title) . '">'
            . '<meta property="og:locale" content="' . $e($ogLocale) . '">'
            . '<meta property="article:author" content="' . $e($authorName) . '">'
            . ($category !== '' ? '<meta property="article:section" content="' . $e($category) . '">' : '')
            . ($published !== '' ? '<meta property="article:published_time" content="' . $e($published) . '">' : '')
            . ($modified !== '' ? '<meta property="article:modified_time" content="' . $e($modified) . '">' : '')
            . $tagMetas
            . '<meta name="twitter:card" content="summary_large_image">'
            . '<meta name="twitter:site" content="@joserafael">'
            . '<meta name="twitter:creator" content="@joserafael">'
            . '<meta name="twitter:title" content="' . $e($title) . '">'
            . '<meta name="twitter:description" content="' . $e($description) . '">'
            . '<meta name="twitter:image" content="' . $e($image) . '">'
            . '<script type="application/ld+json">' . $jsonLdString . '</script>'
            . '</head>'
            . '<body><article><h1>' . $e($title) . '</h1><p>' . $e($description) . '</p><div>' . nl2br($e($plainBody)) . '</div></article></body>'
            . '</html>';

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', 'text/html; charset=UTF-8')
            ->setBody($html);
    }
}
