<?php

namespace App\Filters;

use App\Libraries\TokenAuth;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class TokenAuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $header = $request->getHeaderLine('Authorization');
        if (! preg_match('/^Bearer\s+(.+)$/i', $header, $matches)) {
            return service('response')
                ->setStatusCode(401)
                ->setJSON(['error' => 'Unauthorized. Missing Bearer token.']);
        }

        $user = TokenAuth::authenticate($matches[1]);
        if ($user === null) {
            return service('response')
                ->setStatusCode(401)
                ->setJSON(['error' => 'Unauthorized. Invalid or expired token.']);
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
