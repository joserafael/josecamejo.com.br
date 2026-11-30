<?php

namespace App\Controllers\Api;

use App\Libraries\MathChallenge;
use App\Models\MessageModel;
use CodeIgniter\HTTP\ResponseInterface;

class MessageController extends BaseApiController
{
    private const COOLDOWN_SECONDS = 1800; // 30 minutes

    public function store(): ResponseInterface
    {
        $data  = $this->getPayload();
        $rules = [
            'name'           => 'required|min_length[2]|max_length[255]',
            'email'          => 'required|valid_email|max_length[255]',
            'subject'        => 'required|min_length[2]|max_length[255]',
            'message'        => 'required|min_length[5]|max_length[10000]',
            'phone'          => 'permit_empty|max_length[255]',
            'company'        => 'permit_empty|max_length[255]',
            'captcha_token'  => 'required|string',
            'captcha_answer' => 'required|integer',
        ];

        if (! $this->validateData($data, $rules)) {
            return $this->failValidationErrors($this->validator->getErrors());
        }

        $email   = strtolower(trim((string) $data['email']));
        $ip      = $this->request->getIPAddress();
        $ipKey   = 'contact_cooldown_ip_' . sha1($ip);
        $now     = time();
        $cache   = cache();
        $model   = new MessageModel();

        // 1. Check cooldown by IP
        $ipUnlockAt = (int) ($cache->get($ipKey) ?? 0);
        $remaining  = max(0, $ipUnlockAt - $now);

        // 2. Check cooldown by email (last 30 minutes in DB)
        $cutoff = date('Y-m-d H:i:s', $now - self::COOLDOWN_SECONDS);
        $recent = $model
            ->where('LOWER(email)', $email)
            ->where('created_at >=', $cutoff)
            ->orderBy('created_at', 'DESC')
            ->first();

        if ($recent && ! empty($recent['created_at'])) {
            $emailUnlockAt = strtotime((string) $recent['created_at']) + self::COOLDOWN_SECONDS;
            $remaining     = max($remaining, $emailUnlockAt - $now);
        }

        if ($remaining > 0) {
            $minutes = (int) ceil($remaining / 60);

            return $this->response
                ->setStatusCode(429)
                ->setHeader('Retry-After', (string) $remaining)
                ->setJSON([
                    'status'              => 429,
                    'error'               => "Please wait {$minutes} minute(s) before sending another message.",
                    'retry_after_seconds' => $remaining,
                    'retry_after_minutes' => $minutes,
                ]);
        }

        if (! MathChallenge::verify($data['captcha_token'] ?? null, $data['captcha_answer'] ?? null)) {
            return $this->failValidationErrors([
                'captcha_answer' => 'Incorrect or expired math verification answer.',
            ]);
        }

        $id = $model->insert([
            'name'    => trim((string) $data['name']),
            'email'   => $email,
            'subject' => trim((string) $data['subject']),
            'message' => trim((string) $data['message']),
            'phone'   => isset($data['phone']) && $data['phone'] !== '' ? trim((string) $data['phone']) : null,
            'company' => isset($data['company']) && $data['company'] !== '' ? trim((string) $data['company']) : null,
        ]);

        // Set 30-minute IP cooldown
        $cache->save($ipKey, $now + self::COOLDOWN_SECONDS, self::COOLDOWN_SECONDS);

        return $this->respondCreated([
            'message'          => 'Message sent successfully.',
            'cooldown_seconds' => self::COOLDOWN_SECONDS,
            'data'             => $model->find($id),
        ]);
    }
}
