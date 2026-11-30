<?php

namespace App\Controllers\Api\Admin;

use App\Controllers\Api\BaseApiController;
use App\Models\MessageModel;
use CodeIgniter\HTTP\ResponseInterface;

class MessageController extends BaseApiController
{
    public function index(): ResponseInterface
    {
        [$page, $perPage, $offset] = $this->getPaginationParams(20, 100);

        $builder = db_connect()->table('messages');
        if ($this->request->getGet('is_read') !== null) {
            $builder->where('is_read', (int) $this->request->getGet('is_read'));
        }
        if ($this->request->getGet('is_replied') !== null) {
            $builder->where('is_replied', (int) $this->request->getGet('is_replied'));
        }

        $total = $builder->countAllResults(false);
        $items = $builder
            ->orderBy('created_at', 'DESC')
            ->limit($perPage, $offset)
            ->get()
            ->getResultArray();

        return $this->paginated($items, $total, $page, $perPage);
    }

    public function show(int $id): ResponseInterface
    {
        $model   = new MessageModel();
        $message = $model->find($id);
        if (! $message) {
            return $this->failNotFound('Message not found.');
        }

        if (empty($message['is_read'])) {
            $model->update($id, ['is_read' => 1]);
            $message['is_read'] = 1;
        }

        return $this->respond(['data' => $message]);
    }

    public function reply(int $id): ResponseInterface
    {
        $model   = new MessageModel();
        $message = $model->find($id);
        if (! $message) {
            return $this->failNotFound('Message not found.');
        }

        $data  = $this->getPayload();
        $rules = [
            'admin_reply' => 'required|min_length[2]|max_length[10000]',
            'send_email'  => 'permit_empty|in_list[0,1,true,false]',
        ];

        if (! $this->validateData($data, $rules)) {
            return $this->failValidationErrors($this->validator->getErrors());
        }

        $replyText = trim($data['admin_reply']);
        $model->update($id, [
            'is_read'     => 1,
            'is_replied'  => 1,
            'admin_reply' => $replyText,
            'replied_at'  => date('Y-m-d H:i:s'),
        ]);

        $emailSent = false;
        if (! array_key_exists('send_email', $data) || ! empty($data['send_email'])) {
            try {
                $email = service('email');
                $email->setTo($message['email']);
                $email->setSubject('Re: ' . $message['subject']);
                $email->setMessage(nl2br(esc($replyText)));
                $emailSent = (bool) $email->send(false);
            } catch (\Throwable $e) {
                log_message('warning', 'Failed to send reply email: ' . $e->getMessage());
            }
        }

        return $this->respond([
            'data'       => $model->find($id),
            'email_sent' => $emailSent,
        ]);
    }

    public function delete(int $id): ResponseInterface
    {
        $model = new MessageModel();
        if (! $model->find($id)) {
            return $this->failNotFound('Message not found.');
        }

        $model->delete($id);

        return $this->respondDeleted(['message' => 'Message deleted successfully.']);
    }
}
