<?php

namespace App\Controllers;

use App\Libraries\TelegramApi;
use App\Libraries\TelegramBot;

class Telegram extends BaseController
{
    /**
     * Telegram webhook.
     *
     * The secret token is checked before any database work. Telegram retries
     * failed webhooks, so after a valid update is accepted we always return
     * 200 and rely on the bot replying to the user instead.
     */
    public function webhook()
    {
        $secret   = TelegramApi::envValue('TELEGRAM_WEBHOOK_SECRET');
        $provided = $this->request->getHeaderLine('X-Telegram-Bot-Api-Secret-Token');

        if ($secret === '' || ! hash_equals($secret, $provided)) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false]);
        }

        $api = new TelegramApi();
        if (! $api->isConfigured()) {
            log_message('error', 'Telegram webhook received but TELEGRAM_BOT_TOKEN is not set');

            return $this->response->setStatusCode(503)->setJSON(['ok' => false]);
        }

        $update = json_decode($this->request->getBody(), true);
        if (! is_array($update)) {
            return $this->response->setJSON(['ok' => true]);
        }

        try {
            (new TelegramBot($api))->handle($update);
        } catch (\Throwable $e) {
            log_message('error', 'Telegram webhook failure: {message}', ['message' => $e->getMessage()]);
        }

        return $this->response->setJSON(['ok' => true]);
    }

    /**
     * Owner-only helper for registering the webhook.
     *
     * /telegram/setup            register
     * /telegram/setup?action=info
     * /telegram/setup?action=me
     * /telegram/setup?action=remove
     */
    public function setup()
    {
        $userId = session()->get('userid');
        if (! $userId) {
            return redirect()->to('login');
        }

        $db   = db_connect();
        $user = $db->table('users')->where('id_users', (int) $userId)->get()->getRow();
        if (! $user || (int) $user->level !== 1) {
            return $this->response->setStatusCode(403)->setJSON([
                'ok'    => false,
                'error' => 'Owner access only.',
            ]);
        }

        $api              = new TelegramApi();
        $tokenConfigured  = $api->isConfigured();
        $secretConfigured = TelegramApi::envValue('TELEGRAM_WEBHOOK_SECRET') !== '';
        $webhookUrl       = rtrim(base_url(), '/') . '/telegram/webhook';
        $action           = strtolower((string) ($this->request->getGet('action') ?: 'set'));

        if (! $tokenConfigured) {
            return $this->response->setStatusCode(400)->setJSON([
                'ok'                  => false,
                'token_configured'    => false,
                'secret_configured'   => $secretConfigured,
                'webhook_url'         => $webhookUrl,
                'error'               => 'Add TELEGRAM_BOT_TOKEN to the Render environment, then redeploy.',
            ]);
        }

        if (! $secretConfigured) {
            return $this->response->setStatusCode(400)->setJSON([
                'ok'                => false,
                'token_configured'  => true,
                'secret_configured' => false,
                'webhook_url'       => $webhookUrl,
                'error'             => 'Add TELEGRAM_WEBHOOK_SECRET to the Render environment, then redeploy.',
            ]);
        }

        switch ($action) {
            case 'info':
                $result = $api->getWebhookInfo();
                break;

            case 'me':
                $result = $api->getMe();
                break;

            case 'remove':
                $result = $api->deleteWebhook();
                break;

            default:
                $result = $api->setWebhook(
                    $webhookUrl,
                    TelegramApi::envValue('TELEGRAM_WEBHOOK_SECRET')
                );

                if (! empty($result['ok'])) {
                    $api->setMyCommands([
                        ['command' => 'start',   'description' => 'Welcome & account status'],
                        ['command' => 'key',     'description' => 'Generate keys'],
                        ['command' => 'mykeys',  'description' => 'My latest keys'],
                        ['command' => 'balance', 'description' => 'Balance & expiry'],
                        ['command' => 'prices',  'description' => 'Price list'],
                        ['command' => 'link',    'description' => 'Link panel account'],
                        ['command' => 'help',    'description' => 'All commands'],
                    ]);
                }
                break;
        }

        return $this->response->setJSON([
            'ok'                => ! empty($result['ok']),
            'action'            => $action,
            'token_configured'  => true,
            'secret_configured' => true,
            'webhook_url'       => $webhookUrl,
            'description'       => $result['description'] ?? null,
            'result'            => $result['result'] ?? null,
        ]);
    }
}
