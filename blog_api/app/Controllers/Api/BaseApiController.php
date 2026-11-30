<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use CodeIgniter\API\ResponseTrait;
use CodeIgniter\HTTP\ResponseInterface;

abstract class BaseApiController extends BaseController
{
    use ResponseTrait;

    /**
     * Parse JSON body or form input cleanly into an associative array.
     */
    protected function getPayload(): array
    {
        $contentType = $this->request->getHeaderLine('Content-Type');
        if (stripos($contentType, 'application/json') !== false) {
            $json = $this->request->getJSON(true);
            return is_array($json) ? $json : [];
        }

        $raw = $this->request->getRawInput();
        if (is_array($raw) && $raw !== []) {
            return $raw;
        }

        $post = $this->request->getPost();
        return is_array($post) ? $post : [];
    }

    /**
     * Generate a URL-safe unique slug for a given table.
     */
    protected function generateUniqueSlug(string $table, string $text, ?int $ignoreId = null): string
    {
        helper('text');
        $base = strtolower(url_title(convert_accented_characters($text), '-', true));
        if ($base === '') {
            $base = 'item';
        }

        $db      = db_connect();
        $slug    = $base;
        $counter = 1;

        while (true) {
            $builder = $db->table($table)->where('slug', $slug);
            if ($ignoreId !== null) {
                $builder->where('id !=', $ignoreId);
            }
            if ($builder->countAllResults() === 0) {
                return $slug;
            }
            $slug = "{$base}-{$counter}";
            $counter++;
        }
    }

    /**
     * Standard paginated JSON response envelope.
     */
    protected function paginated(array $data, int $total, int $page, int $perPage): ResponseInterface
    {
        return $this->respond([
            'data' => $data,
            'meta' => [
                'current_page' => $page,
                'per_page'     => $perPage,
                'total'        => $total,
                'last_page'    => max(1, (int) ceil($total / max(1, $perPage))),
            ],
        ]);
    }

    /**
     * Extract safe pagination parameters from query string.
     *
     * @return array{0: int, 1: int, 2: int} [page, perPage, offset]
     */
    protected function getPaginationParams(int $defaultPerPage = 15, int $maxPerPage = 100): array
    {
        $page    = max(1, (int) ($this->request->getGet('page') ?? 1));
        $perPage = (int) ($this->request->getGet('per_page') ?? $defaultPerPage);
        $perPage = max(1, min($maxPerPage, $perPage));
        $offset  = ($page - 1) * $perPage;

        return [$page, $perPage, $offset];
    }
}
