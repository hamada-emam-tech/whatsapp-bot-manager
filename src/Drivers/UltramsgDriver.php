<?php

declare(strict_types=1);

namespace Emam\WhatsappManager\Drivers;

use Emam\WhatsappManager\Exceptions\WhatsappException;
use Emam\WhatsappManager\Messages\WhatsappMessage;

class UltramsgDriver extends AbstractDriver
{
    /**
     * Send a message via Ultramsg.
     *
     * @param string $to
     * @param WhatsappMessage $message
     * @return mixed
     * @throws WhatsappException
     */
    public function send(string $to, WhatsappMessage $message): mixed
    {
        try {
            $baseUrl = \Emam\WhatsappManager\Support\ProviderConfig::getBaseUrl('ultramsg');
            $response = $this->post("{$baseUrl}/" . $this->getConfigValue('id') . '/messages/chat', [
                'token' => $this->getConfigValue('token'),
                'to' => $to,
                'body' => $message->getText(),
            ]);

            $body = json_decode($response->getBody()->getContents(), true);

            if (isset($body['error'])) {
                throw new WhatsappException("Ultramsg Error: " . json_encode($body['error']));
            }

            return $body;
        } catch (\Exception $e) {
            throw new WhatsappException("Failed to send via Ultramsg: " . $e->getMessage(), 0, $e);
        }
    }

    public function getCode(): string
    {
        return 'ultramsg';
    }

    /**
     * {@inheritDoc}
     * 
     * Ultramsg API required configuration fields.
     */
    public function getRequiredConfigFields(): array
    {
        return [
            'id',     // Ultramsg instance ID
            'token',  // Ultramsg API token
        ];
    }

    /**
     * {@inheritDoc}
     * 
     * Ultramsg API optional configuration fields.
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
        // Implement Ultramsg webhook handling if needed
        return $payload;
    }
}
