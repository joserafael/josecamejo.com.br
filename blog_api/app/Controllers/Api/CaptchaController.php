<?php

namespace App\Controllers\Api;

use App\Libraries\MathChallenge;
use CodeIgniter\HTTP\ResponseInterface;

class CaptchaController extends BaseApiController
{
    public function generate(): ResponseInterface
    {
        return $this->respond(MathChallenge::generate());
    }
}
