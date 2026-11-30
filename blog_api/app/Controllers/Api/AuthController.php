<?php

namespace App\Controllers\Api;

use App\Libraries\TokenAuth;
use App\Models\UserModel;
use CodeIgniter\HTTP\ResponseInterface;

class AuthController extends BaseApiController
{
    public function login(): ResponseInterface
    {
        $data = $this->getPayload();

        $rules = [
            'email'    => 'required|valid_email',
            'password' => 'required|min_length[6]',
        ];

        if (! $this->validateData($data, $rules)) {
            return $this->failValidationErrors($this->validator->getErrors());
        }

        $userModel = new UserModel();
        $user      = $userModel->where('email', $data['email'])->first();

        if (! $user || ! password_verify($data['password'], $user['password'])) {
            return $this->failUnauthorized('Invalid email or password.');
        }

        $deviceName = isset($data['device_name']) && is_string($data['device_name']) && trim($data['device_name']) !== ''
            ? trim($data['device_name'])
            : 'api';

        $token = TokenAuth::createToken((int) $user['id'], $deviceName);

        return $this->respond([
            'token'      => $token,
            'token_type' => 'Bearer',
            'user'       => $userModel->sanitize($user),
        ]);
    }

    public function me(): ResponseInterface
    {
        return $this->respond([
            'user' => TokenAuth::user(),
        ]);
    }

    public function logout(): ResponseInterface
    {
        TokenAuth::revokeCurrent();

        return $this->respond(['message' => 'Logged out successfully.']);
    }

    public function logoutAll(): ResponseInterface
    {
        $user = TokenAuth::user();
        if ($user !== null) {
            TokenAuth::revokeAll((int) $user['id']);
        }

        return $this->respond(['message' => 'All sessions revoked.']);
    }
}
