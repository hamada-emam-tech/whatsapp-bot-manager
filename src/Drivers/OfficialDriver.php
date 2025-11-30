<?php

declare(strict_types=1);

namespace Emam\WhatsappManager\Drivers;

use Emam\WhatsappManager\Exceptions\WhatsappException;
use Emam\WhatsappManager\Messages\WhatsappMessage;
use Emam\WhatsappManager\Support\ProviderConfig;
use Emam\WhatsappManager\Templates\TemplateService;

class OfficialDriver extends AbstractDriver implements TemplateService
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

        // Handle Context (Reply)
        if ($message->getContextMessageId()) {
            $payload['context'] = ['message_id' => $message->getContextMessageId()];
        }

        switch ($message->getType()) {
            case WhatsappMessage::TYPE_TEXT:
                $payload['type'] = 'text';
                $payload['text'] = ['body' => $message->getText()];
                if ($message->getRaw()['preview_url'] ?? false) {
                    $payload['text']['preview_url'] = true;
                }
                break;

            case WhatsappMessage::TYPE_TEMPLATE:
                $payload['type'] = 'template';
                $payload['template'] = [
                    'name' => $message->getTemplateName(),
                    'language' => ['code' => $message->getTemplateLanguage()],
                    'components' => $message->getTemplateComponents(),
                ];
                break;

            case WhatsappMessage::TYPE_INTERACTIVE:
                $payload['type'] = 'interactive';
                $payload['interactive'] = $message->getInteractiveData();
                break;

            case WhatsappMessage::TYPE_IMAGE:
            case WhatsappMessage::TYPE_AUDIO:
            case WhatsappMessage::TYPE_VIDEO:
            case WhatsappMessage::TYPE_DOCUMENT:
            case WhatsappMessage::TYPE_STICKER:
                $type = $message->getType();
                $payload['type'] = $type;
                $mediaData = [];

                if ($message->getMediaId()) {
                    $mediaData['id'] = $message->getMediaId();
                } elseif ($message->getMediaUrl()) {
                    $mediaData['link'] = $message->getMediaUrl();
                }

                if ($message->getCaption()) {
                    $mediaData['caption'] = $message->getCaption();
                }

                if ($message->getFilename() && $type === WhatsappMessage::TYPE_DOCUMENT) {
                    $mediaData['filename'] = $message->getFilename();
                }

                $payload[$type] = $mediaData;
                break;

            case WhatsappMessage::TYPE_LOCATION:
                $payload['type'] = 'location';
                $payload['location'] = [
                    'latitude' => $message->getLatitude(),
                    'longitude' => $message->getLongitude(),
                    'name' => $message->getLocationName(),
                    'address' => $message->getLocationAddress(),
                ];
                break;

            case WhatsappMessage::TYPE_CONTACTS:
                $payload['type'] = 'contacts';
                $payload['contacts'] = $message->getContactsData();
                break;

            case WhatsappMessage::TYPE_REACTION:
                $payload['type'] = 'reaction';
                $payload['reaction'] = [
                    'message_id' => $message->getReactionMessageId(),
                    'emoji' => $message->getReactionEmoji(),
                ];
                break;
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

    /**
     * Upload media to WhatsApp servers.
     *
     * @param string $filePath Absolute path to the file
     * @param string $type Media type (image, video, audio, document, sticker)
     * @return array Response body containing 'id'
     * @throws WhatsappException
     */
    public function uploadMedia(string $filePath, string $type = 'image'): array
    {
        if (!file_exists($filePath)) {
            throw new WhatsappException("File not found: {$filePath}");
        }

        $baseUrl = ProviderConfig::getBaseUrl('official');
        $url = "{$baseUrl}/{$this->getConfigValue('phone_number_id')}/media";

        try {
            $response = $this->client->request('POST', $url, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->getConfigValue('token'),
                ],
                'multipart' => [
                    [
                        'name' => 'file',
                        'contents' => fopen($filePath, 'r'),
                        'filename' => basename($filePath),
                    ],
                    [
                        'name' => 'type',
                        'contents' => $type,
                    ],
                    [
                        'name' => 'messaging_product',
                        'contents' => 'whatsapp',
                    ],
                ],
            ]);

            $body = json_decode($response->getBody()->getContents(), true);

            if (isset($body['error'])) {
                throw new WhatsappException("Media Upload Error: " . json_encode($body['error']));
            }

            return $body;
        } catch (\Exception $e) {
            throw new WhatsappException("Failed to upload media: " . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Download media from WhatsApp servers.
     *
     * @param string $mediaId ID of the media to download
     * @return string Binary content of the file
     * @throws WhatsappException
     */
    public function downloadMedia(string $mediaId): string
    {
        $baseUrl = ProviderConfig::getBaseUrl('official');

        try {
            // 1. Get Media URL
            $url = "{$baseUrl}/{$mediaId}";
            $response = $this->get($url, [
                'Authorization' => 'Bearer ' . $this->getConfigValue('token'),
            ]);

            $body = json_decode($response->getBody()->getContents(), true);

            if (isset($body['error'])) {
                throw new WhatsappException("Media Info Error: " . json_encode($body['error']));
            }

            if (!isset($body['url'])) {
                throw new WhatsappException("Media URL not found in response");
            }

            // 2. Download Media
            $mediaUrl = $body['url'];
            $mediaResponse = $this->client->request('GET', $mediaUrl, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->getConfigValue('token'),
                ],
            ]);

            return $mediaResponse->getBody()->getContents();
        } catch (\Exception $e) {
            throw new WhatsappException("Failed to download media: " . $e->getMessage(), 0, $e);
        }
    }

    // TemplateService Implementation

    /**
     * {@inheritDoc}
     */
    public function getTemplates(int $limit = 100): array
    {
        $wabaId = $this->getWabaId();
        $baseUrl = ProviderConfig::getBaseUrl('official');
        $url = "{$baseUrl}/{$wabaId}/message_templates";

        try {
            $response = $this->get($url, [
                'Authorization' => 'Bearer ' . $this->getConfigValue('token'),
                'limit' => $limit,
            ]);

            $body = json_decode($response->getBody()->getContents(), true);

            if (isset($body['error'])) {
                throw new WhatsappException("Get Templates Error: " . json_encode($body['error']));
            }

            return $body['data'] ?? [];
        } catch (\Exception $e) {
            throw new WhatsappException("Failed to get templates: " . $e->getMessage(), 0, $e);
        }
    }

    /**
     * {@inheritDoc}
     */
    public function createTemplate(string $name, string $category, string $language, array $components): array
    {
        $wabaId = $this->getWabaId();
        $baseUrl = ProviderConfig::getBaseUrl('official');
        $url = "{$baseUrl}/{$wabaId}/message_templates";

        $payload = [
            'name' => $name,
            'category' => $category,
            'language' => $language,
            'components' => $components,
        ];

        try {
            $response = $this->post($url, $payload, [
                'Authorization' => 'Bearer ' . $this->getConfigValue('token'),
            ]);

            $body = json_decode($response->getBody()->getContents(), true);

            if (isset($body['error'])) {
                throw new WhatsappException("Create Template Error: " . json_encode($body['error']));
            }

            return $body;
        } catch (\Exception $e) {
            throw new WhatsappException("Failed to create template: " . $e->getMessage(), 0, $e);
        }
    }

    /**
     * {@inheritDoc}
     */
    public function deleteTemplate(string $name): bool
    {
        $wabaId = $this->getWabaId();
        $baseUrl = ProviderConfig::getBaseUrl('official');
        $url = "{$baseUrl}/{$wabaId}/message_templates";

        try {
            // Deleting requires name and hsm_id (or just name via query param usually)
            // Meta API uses DELETE /<WABA_ID>/message_templates?name=<NAME>
            $response = $this->client->request('DELETE', $url, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->getConfigValue('token'),
                ],
                'query' => [
                    'name' => $name,
                ],
            ]);

            $body = json_decode($response->getBody()->getContents(), true);

            if (isset($body['error'])) {
                throw new WhatsappException("Delete Template Error: " . json_encode($body['error']));
            }

            return isset($body['success']) && $body['success'];
        } catch (\Exception $e) {
            throw new WhatsappException("Failed to delete template: " . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Get WhatsApp Business Account ID.
     * 
     * @return string
     * @throws WhatsappException
     */
    protected function getWabaId(): string
    {
        $wabaId = $this->getConfigValue('business_account_id');

        if (empty($wabaId)) {
            throw new WhatsappException("Configuration 'business_account_id' is required for template management.");
        }

        return (string) $wabaId;
    }
}
