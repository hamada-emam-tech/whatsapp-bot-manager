<?php

declare(strict_types=1);

namespace Emam\WhatsappManager\Drivers;

use Emam\WhatsappManager\Exceptions\WhatsappException;
use Emam\WhatsappManager\Messages\WhatsappMessage;

class TextlyDriver extends AbstractDriver
{
    /**
     * Send a message via Textly.
     *
     * @param string $to
     * @param \Emam\WhatsappManager\Messages\WhatsappMessage $message
     * @return mixed
     * @throws WhatsappException
     */
    public function send(string $to, WhatsappMessage $message): mixed
    {
        try {
            $response = $this->post('https://textly.io/api/v1/messages', [
                'target_numbers' => [$to],
                'content' => $message->getText(),
                'wait_for_send' => true,
            ], [
                'Authorization' => 'Bearer ' . $this->getConfigValue('token'),
            ]);

            $body = json_decode($response->getBody()->getContents(), true);

            if (isset($body['error'])) {
                throw new WhatsappException("Textly Error: " . json_encode($body['error']));
            }

            return $body;
        } catch (\Exception $e) {
            throw new WhatsappException("Failed to send via Textly: " . $e->getMessage(), 0, $e);
        }
    }

    public function getCode(): string
    {
        return 'textly';
    }

    /**
     * {@inheritDoc}
     * 
     * Textly API required configuration fields.
     */
    public function getRequiredConfigFields(): array
    {
        return [
            'token',  // Textly API token
        ];
    }

    /**
     * {@inheritDoc}
     * 
     * Textly API optional configuration fields.
     */
    public function getOptionalConfigFields(): array
    {
        return [
            'timeout' => 30,      // Request timeout in seconds
            'verify_ssl' => true, // Verify SSL certificates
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

    public function handleWebhook(array $payload): mixed
    {
        // Implement Textly webhook handling if needed
        return $payload;
    }
}
