<?php

declare(strict_types=1);

namespace Emam\WhatsappManager\Drivers;

use Emam\WhatsappManager\Exceptions\WhatsappException;
use Emam\WhatsappManager\Messages\WhatsappMessage;
use Emam\WhatsappManager\Support\ProviderConfig;

class OfficialDriver extends AbstractDriver
{
    /**
     * Send a message via Official WhatsApp API (Meta).
     *
     * @param string $to
     * @param \Emam\WhatsappManager\Messages\WhatsappMessage $message
     * @return mixed
     * @throws WhatsappException
     */
    public function send(string $to, WhatsappMessage $message): mixed
    {
        $to = ltrim($to, '+');
        $baseUrl = ProviderConfig::getBaseUrl('official');
        $url = "{$baseUrl}/{$this->getConfigValue('phone_number_id')}/messages";

        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => $to,
        ];

        if ($message->getType() === 'text') {
            $payload['type'] = 'text';
            $payload['text'] = ['body' => $message->getText()];
        } elseif ($message->getType() === 'template') {
            $payload['type'] = 'template';
            $payload['template'] = [
                'name' => $message->getTemplateName(),
                'language' => ['code' => $message->getTemplateLanguage()],
                'components' => $message->getTemplateComponents(),
            ];
        } elseif ($message->getType() === 'interactive') {
            $payload['type'] = 'interactive';
            $payload['interactive'] = $message->getInteractiveData();
        }

        // Merge raw overrides if any
        if (!empty($message->getRaw())) {
            $payload = array_merge($payload, $message->getRaw());
        }

        try {
            $response = $this->post($url, $payload, [
                'Authorization' => 'Bearer ' . $this->getConfigValue('token'),
            ]);

            $body = json_decode($response->getBody()->getContents(), true);

            if (isset($body['error'])) {
                throw new WhatsappException("Official Driver Error: " . json_encode($body['error']));
            }

            return $body;
        } catch (\Exception $e) {
            throw new WhatsappException("Failed to send via Official Driver: " . $e->getMessage(), 0, $e);
        }
    }

    public function getCode(): string
    {
        return 'official';
    }

    /**
     * {@inheritDoc}
     * 
     * Official WhatsApp Business API (Meta) required configuration fields.
     */
    public function getRequiredConfigFields(): array
    {
        return [
            'token',              // WhatsApp Business API token
            'phone_number_id',    // Phone number ID
        ];
    }

    /**
     * {@inheritDoc}
     * 
     * Official WhatsApp Business API (Meta) optional configuration fields.
     */
    public function getOptionalConfigFields(): array
    {
        return [
            'business_account_id' => null,  // WhatsApp Business Account ID
            'verify_token' => null,         // Webhook verification token
            'app_secret' => null,           // App secret for signature verification
            'webhook_secret' => null,       // Webhook secret key
            'api_version' => 'v18.0',       // API version
            'timeout' => 30,                // Request timeout in seconds
            'verify_ssl' => true,           // Verify SSL certificates
        ];
    }

    /**
     * Get settings fields (legacy method for backward compatibility)
     * 
     * @deprecated Use getRequiredConfigFields() instead
     * @return array<string>
     */
    public function settingsFields(): array
    {
        return array_merge(
            $this->getRequiredConfigFields(),
            array_keys($this->getOptionalConfigFields())
        );
    }

    /**
     * Handle Webhook Payload.
     * Ported from normalizePayload.
     */
    public function handleWebhook(array $payload): mixed
    {
        // Basic parsing of the Meta webhook structure
        $entry = $payload['entry'][0] ?? [];
        $changes = $entry['changes'][0] ?? [];
        $value = $changes['value'] ?? [];
        $messages = $value['messages'] ?? [];
        $contacts = $value['contacts'] ?? [];
        $statuses = $value['statuses'] ?? [];

        $msg = $messages[0] ?? [];
        $contact = $contacts[0] ?? [];

        $from = $msg['from'] ?? $contact['wa_id'] ?? null;
        if ($from) {
            $from = preg_replace('/@.+$/', '', $from);
            if (strpos($from, '+') !== 0) {
                $from = '+' . $from;
            }
        }

        $messageId = $msg['id'] ?? null;

        // If status update
        if (!$msg && !empty($statuses)) {
            $status = $statuses[0];

            return [
                'type' => 'status',
                'messageId' => $status['id'] ?? null,
                'status' => $status['status'] ?? null,
                'from' => $status['recipient_id'] ?? null,
                'raw' => $payload,
            ];
        }

        $type = $msg['type'] ?? 'unknown';
        $body = null;

        if ($type === 'text') {
            $body = $msg['text']['body'] ?? null;
        } elseif ($type === 'button') {
            $body = $msg['button']['text'] ?? null;
        } elseif ($type === 'interactive') {
            $interactive = $msg['interactive'] ?? [];
            if (($interactive['type'] ?? null) === 'button_reply') {
                $body = $interactive['button_reply']['id'] ?? null;
            } elseif (($interactive['type'] ?? null) === 'list_reply') {
                $body = $interactive['list_reply']['id'] ?? null;
            }
        }

        return [
            'type' => 'message',
            'messageId' => $messageId,
            'from' => $from,
            'messageType' => $type,
            'body' => $body,
            'raw' => $payload,
        ];
    }
}
