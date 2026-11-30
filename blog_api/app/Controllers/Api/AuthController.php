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

    public function updateProfile(): ResponseInterface
    {
        $authUser = TokenAuth::user();
        if ($authUser === null) {
            return $this->failUnauthorized('Unauthorized.');
        }

        $data  = $this->getPayload();
        $rules = [
            'name'             => 'required|min_length[2]|max_length[255]',
            'email'            => 'required|valid_email|max_length[255]',
            'current_password' => 'permit_empty|string',
        ];

        if (! $this->validateData($data, $rules)) {
            return $this->failValidationErrors($this->validator->getErrors());
        }

        $userModel = new UserModel();
        $user      = $userModel->find((int) $authUser['id']);
        if (! $user) {
            return $this->failNotFound('User not found.');
        }

        $newEmail   = strtolower(trim((string) $data['email']));
        $emailChanged = $newEmail !== strtolower((string) $user['email']);

        if ($emailChanged) {
            if (empty($data['current_password']) || ! password_verify((string) $data['current_password'], $user['password'])) {
                return $this->failValidationErrors([
                    'current_password' => 'Current password is required and must be valid to change email.',
                ]);
            }

            $exists = $userModel
                ->where('LOWER(email)', $newEmail)
                ->where('id !=', $user['id'])
                ->first();
            if ($exists) {
                return $this->failValidationErrors([
                    'email' => 'This email address is already in use.',
                ]);
            }
        }

        $userModel->update($user['id'], [
            'name'  => trim((string) $data['name']),
            'email' => $newEmail,
        ]);

        $updated = $userModel->find($user['id']);

        return $this->respond([
            'message' => 'Profile updated successfully.',
            'user'    => $userModel->sanitize($updated),
        ]);
    }

    public function updatePassword(): ResponseInterface
    {
        $authUser = TokenAuth::user();
        if ($authUser === null) {
            return $this->failUnauthorized('Unauthorized.');
        }

        $data  = $this->getPayload();
        $rules = [
            'current_password'          => 'required|string',
            'new_password'              => 'required|min_length[8]|max_length[255]',
            'new_password_confirmation' => 'required|matches[new_password]',
        ];

        if (! $this->validateData($data, $rules)) {
            return $this->failValidationErrors($this->validator->getErrors());
        }

        $userModel = new UserModel();
        $user      = $userModel->find((int) $authUser['id']);
        if (! $user) {
            return $this->failNotFound('User not found.');
        }

        if (! password_verify((string) $data['current_password'], $user['password'])) {
            return $this->failValidationErrors([
                'current_password' => 'Current password is incorrect.',
            ]);
        }

        $userModel->update($user['id'], [
            'password' => password_hash((string) $data['new_password'], PASSWORD_BCRYPT),
        ]);

        return $this->respond([
            'message' => 'Password updated successfully.',
        ]);
    }
}
