<?php

namespace App\Libraries;

/**
 * Minimal Telegram Bot API client.
 *
 * The token is read from the environment (Render env vars / .env) and is
 * never written to logs or returned by the setup endpoint.
 */
class TelegramApi
{
    private $token = '';

    private $lastError = '';

    public function __construct(?string $token = null)
    {
        $this->token = trim((string) ($token ?? self::envValue('TELEGRAM_BOT_TOKEN')));
    }

    /**
     * Read a configuration value from the process environment or CI4 .env.
     */
    public static function envValue(string $key, string $default = ''): string
    {
        $value = getenv($key);
        if ($value === false || $value === '') {
            $value = $_ENV[$key] ?? $_SERVER[$key] ?? $default;
        }

        return trim((string) $value);
    }

    public function isConfigured(): bool
    {
        return $this->token !== '';
    }

    public function getLastError(): string
    {
        return $this->lastError;
    }

    /**
     * Send a Bot API request. Returns the decoded response array.
     */
    public function call(string $method, array $params = []): array
    {
        if (! $this->isConfigured()) {
            $this->lastError = 'TELEGRAM_BOT_TOKEN is not configured';

            return ['ok' => false, 'description' => $this->lastError];
        }

        $baseUrl = self::envValue('TELEGRAM_API_BASE', 'https://api.telegram.org');
        $url     = rtrim($baseUrl, '/') . '/bot' . $this->token . '/' . $method;
        $payload = json_encode($params, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($payload === false) {
            $this->lastError = 'Could not encode Telegram request';

            return ['ok' => false, 'description' => $this->lastError];
        }

        $raw = false;
        $lastTransportErr = '';

        // Retry once on transient network timeouts (Render -> api.telegram.org).
        for ($attempt = 1; $attempt <= 2 && $raw === false; $attempt++) {
            if (function_exists('curl_init')) {
                $ch = curl_init($url);
                curl_setopt_array($ch, [
                    CURLOPT_POST           => true,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_POSTFIELDS     => $payload,
                    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
                    CURLOPT_CONNECTTIMEOUT => 12,
                    CURLOPT_TIMEOUT        => 25,
                ]);
                $raw      = curl_exec($ch);
                $curlErr  = curl_error($ch);
                $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);

                if ($raw === false) {
                    $lastTransportErr = $curlErr;
                    log_message('error', 'Telegram API {method} transport error (attempt {n}, HTTP {code}): {err}', [
                        'method' => $method,
                        'n'      => $attempt,
                        'code'   => $httpCode,
                        'err'    => $curlErr,
                    ]);
                }
            } else {
                $context = stream_context_create([
                    'http' => [
                        'method'        => 'POST',
                        'header'        => "Content-Type: application/json\r\n",
                        'content'       => $payload,
                        'timeout'       => 25,
                        'ignore_errors' => true,
                    ],
                ]);
                $raw = @file_get_contents($url, false, $context);
                if ($raw === false) {
                    $lastTransportErr = 'no curl';
                    log_message('error', 'Telegram API {method} transport error (attempt {n}, no curl)', [
                        'method' => $method, 'n' => $attempt,
                    ]);
                }
            }
        }

        if ($raw === false) {
            $this->lastError = 'Telegram request failed: ' . $lastTransportErr;

            return ['ok' => false, 'description' => $this->lastError];
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            $this->lastError = 'Invalid response from Telegram';
            log_message('error', 'Telegram API {method} returned invalid JSON', ['method' => $method]);

            return ['ok' => false, 'description' => $this->lastError];
        }

        if (empty($decoded['ok'])) {
            $this->lastError = (string) ($decoded['description'] ?? 'Telegram API error');
            log_message('error', 'Telegram API {method} failed: {description}', [
                'method'      => $method,
                'description' => $this->lastError,
            ]);
        }

        return $decoded;
    }

    public function sendMessage($chatId, string $text, array $extra = []): array
    {
        return $this->call('sendMessage', array_merge([
            'chat_id'                  => $chatId,
            'text'                     => $text,
            'parse_mode'               => 'HTML',
            'disable_web_page_preview' => true,
        ], $extra));
    }

    /** Send a video by Telegram file_id or a public URL. */
    public function sendVideo($chatId, string $video, string $caption = ''): array
    {
        $params = [
            'chat_id' => $chatId,
            'video'   => $video,
            'supports_streaming' => true,
        ];
        if ($caption !== '') {
            $params['caption'] = $caption;
            $params['parse_mode'] = 'HTML';
        }
        return $this->call('sendVideo', $params);
    }

    public function setWebhook(string $url, string $secret): array
    {
        return $this->call('setWebhook', [
            'url'                  => $url,
            'secret_token'         => $secret,
            'allowed_updates'      => ['message', 'callback_query'],
            'drop_pending_updates' => true,
            'max_connections'      => 20,
        ]);
    }

    /**
     * Stop the loading spinner on a pressed inline button.
     */
    public function answerCallbackQuery(string $id): array
    {
        if ($id === '') {
            return ['ok' => false];
        }

        return $this->call('answerCallbackQuery', [
            'callback_query_id' => $id,
            'cache_time'        => 0,
        ]);
    }

    public function deleteWebhook(): array
    {
        return $this->call('deleteWebhook', ['drop_pending_updates' => false]);
    }

    /**
     * Look up a chat so the panel can verify a Chat ID before linking it.
     */
    public function getChat($chatId): array
    {
        return $this->call('getChat', ['chat_id' => $chatId]);
    }

    /**
     * Copy a message (text, photo, file, …) to another chat without the
     * "Forwarded from" header.
     */
    public function copyMessage($chatId, $fromChatId, $messageId): array
    {
        return $this->call('copyMessage', [
            'chat_id'      => $chatId,
            'from_chat_id' => $fromChatId,
            'message_id'   => $messageId,
        ]);
    }

    /**
     * Remove the slash-command menu. The bot uses its keyboard buttons instead.
     */
    public function deleteMyCommands(): array
    {
        return $this->call('deleteMyCommands', [
            'scope' => ['type' => 'default'],
        ]);
    }

    public function getWebhookInfo(): array
    {
        return $this->call('getWebhookInfo');
    }

    public function getMe(): array
    {
        return $this->call('getMe');
    }
}
