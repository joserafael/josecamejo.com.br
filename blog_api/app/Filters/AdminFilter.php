<?php

namespace App\Filters;

use App\Libraries\TokenAuth;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AdminFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $user = TokenAuth::user();
        if ($user === null) {
            return service('response')
                ->setStatusCode(401)
                ->setJSON(['error' => 'Unauthorized.']);
        }

        if (empty($user['is_admin'])) {
            return service('response')
                ->setStatusCode(403)
                ->setJSON(['error' => 'Forbidden. Admin privileges required.']);
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
