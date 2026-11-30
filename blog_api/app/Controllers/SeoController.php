<?php

namespace App\Controllers;

use App\Models\BlogPostModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Renders lightweight HTML with Open Graph & Twitter/X Card meta tags
 * for social media crawlers (X, Facebook, Bluesky, Threads, LinkedIn, WhatsApp).
 */
class SeoController extends BaseController
{
    public function post(string $slug): ResponseInterface
    {
        $post = (new BlogPostModel())
            ->where('slug', $slug)
            ->where('status', 'published')
            ->first();

        $baseUrl = rtrim((string) config('App')->baseURL, '/');
        if ($baseUrl === '' || str_contains($baseUrl, 'localhost')) {
            $baseUrl = 'https://josecamejo.com.br';
        }

        if (! $post) {
            return $this->response->setStatusCode(404)->setBody('Not Found');
        }

        $title       = trim((string) ($post['meta_title'] ?: $post['title']));
        $rawDesc     = trim((string) ($post['meta_description'] ?: $post['excerpt'] ?: strip_tags((string) $post['content'])));
        $description = mb_strimwidth(preg_replace('/\s+/', ' ', $rawDesc) ?? '', 0, 200, '...');
        $url         = "{$baseUrl}/blog/" . rawurlencode((string) $post['slug']);

        $image = (string) ($post['featured_image'] ?: '/images/profile.jpg');
        if (! preg_match('#^https?://#i', $image)) {
            $image = $baseUrl . '/' . ltrim($image, '/');
        }

        $localeMap = ['pt' => 'pt_BR', 'en' => 'en_US', 'es' => 'es_ES'];
        $ogLocale  = $localeMap[$post['language'] ?? 'en'] ?? 'en_US';

        $published = ! empty($post['published_at']) ? date('c', strtotime((string) $post['published_at'])) : '';
        $modified  = ! empty($post['updated_at']) ? date('c', strtotime((string) $post['updated_at'])) : '';

        $e = static fn (string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        $html = '<!DOCTYPE html>'
            . '<html lang="' . $e((string) ($post['language'] ?? 'en')) . '">'
            . '<head>'
            . '<meta charset="UTF-8">'
            . '<title>' . $e($title) . ' — José Rafael Camejo</title>'
            . '<meta name="description" content="' . $e($description) . '">'
            . '<link rel="canonical" href="' . $e($url) . '">'
            . '<meta property="og:type" content="article">'
            . '<meta property="og:site_name" content="José Rafael Camejo">'
            . '<meta property="og:title" content="' . $e($title) . '">'
            . '<meta property="og:description" content="' . $e($description) . '">'
            . '<meta property="og:url" content="' . $e($url) . '">'
            . '<meta property="og:image" content="' . $e($image) . '">'
            . '<meta property="og:image:alt" content="' . $e($title) . '">'
            . '<meta property="og:locale" content="' . $e($ogLocale) . '">'
            . ($published !== '' ? '<meta property="article:published_time" content="' . $e($published) . '">' : '')
            . ($modified !== '' ? '<meta property="article:modified_time" content="' . $e($modified) . '">' : '')
            . '<meta name="twitter:card" content="summary_large_image">'
            . '<meta name="twitter:site" content="@joserafael">'
            . '<meta name="twitter:creator" content="@joserafael">'
            . '<meta name="twitter:title" content="' . $e($title) . '">'
            . '<meta name="twitter:description" content="' . $e($description) . '">'
            . '<meta name="twitter:image" content="' . $e($image) . '">'
            . '</head>'
            . '<body><h1>' . $e($title) . '</h1><p>' . $e($description) . '</p></body>'
            . '</html>';

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', 'text/html; charset=UTF-8')
            ->setBody($html);
    }
}
