<?php

declare(strict_types=1);

namespace Emam\WhatsappManager\Drivers;

use Emam\WhatsappManager\Exceptions\WhatsappException;
use Emam\WhatsappManager\Messages\WhatsappMessage;

class WaPilotDriver extends AbstractDriver
{
    /**
     * Send a message via WaPilot.
     *
     * @param string $to
     * @param WhatsappMessage $message
     * @return mixed
     * @throws WhatsappException
     */
    public function send(string $to, WhatsappMessage $message): mixed
    {
        $baseUrl = \Emam\WhatsappManager\Support\ProviderConfig::getBaseUrl('wapilot');
        $url = "{$baseUrl}/{$this->getConfigValue('id')}/send-message";
        $params = [
            'token' => $this->getConfigValue('token'),
            'chat_id' => ltrim($to, '+'),
        ];

        if ($message->getType() === 'text') {
            $params['text'] = $message->getText();
        } elseif ($message->getType() === 'interactive') {
            $url = "{$baseUrl}/{$this->getConfigValue('id')}/send-list";
            $params = array_merge($params, $message->getInteractiveData());
        }

        // Merge raw overrides if any
        if (!empty($message->getRaw())) {
            $params = array_merge($params, $message->getRaw());
        }

        try {
            $response = $this->post($url, $params, [
                'token' => $this->getConfigValue('token'),
            ]);

            $body = json_decode($response->getBody()->getContents(), true);

            if (isset($body['error'])) {
                throw new WhatsappException("WaPilot Error: " . json_encode($body['error']));
            }

            return $body;
        } catch (\Exception $e) {
            throw new WhatsappException("Failed to send via WaPilot: " . $e->getMessage(), 0, $e);
        }
    }

    public function getCode(): string
    {
        return 'wapilot';
    }

    /**
     * {@inheritDoc}
     * 
     * WaPilot API required configuration fields.
     */
    public function getRequiredConfigFields(): array
    {
        return [
            'id',     // WaPilot instance ID
            'token',  // WaPilot API token
        ];
    }

    /**
     * {@inheritDoc}
     * 
     * WaPilot API optional configuration fields.
     */
    public function getOptionalConfigFields(): array
    {
        return [
            'timeout' => 30,      // Request timeout in seconds
            'verify_ssl' => true, // Verify SSL certificates
        ];
    }

    public function handleWebhook(array $payload): mixed
    {
        // Ported logic from normalizePayload
        $data = $payload['payload'] ?? [];
        $from = $data['from'] ?? null;

        if ($from) {
            $from = preg_replace('/@.+$/', '', $from);
            if (strpos($from, '+') !== 0) {
                $from = '+' . $from;
            }
        }

        return [
            'type' => 'message',
            'from' => $from,
            'messageId' => $data['id'] ?? null,
            'body' => $data['text'] ?? null,
            'raw' => $payload,
        ];
    }
}
