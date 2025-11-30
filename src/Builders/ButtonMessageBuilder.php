<?php

declare(strict_types=1);

namespace Emam\WhatsappManager\Builders;

use Emam\WhatsappManager\Messages\WhatsappMessage;
use Emam\WhatsappManager\WhatsappManager;

/**
 * Builder for creating interactive button messages.
 * 
 * Example:
 * ```php
 * $builder = new ButtonMessageBuilder($manager, $phoneNumberId);
 * $builder->to('1234567890')
 *     ->withBody('Do you confirm your appointment?')
 *     ->addButton('confirm', '✅ Confirm')
 *     ->addButton('cancel', '❌ Cancel')
 *     ->withFooter('Please select an option')
 *     ->send();
 * ```
 */
class ButtonMessageBuilder
{
    protected string $to = '';
    protected ?string $header = null;
    protected ?string $headerType = null; // 'text' or 'image'
    protected string $body = '';
    protected ?string $footer = null;
    protected array $buttons = [];
    protected ?string $contextMessageId = null;

    public function __construct(
        protected WhatsappManager $manager,
        protected string $phoneNumberId
    ) {}

    /**
     * Set the recipient phone number.
     */
    public function to(string $phoneNumber): self
    {
        $this->to = $phoneNumber;
        return $this;
    }

    /**
     * Set the header (text or image URL/ID).
     */
    public function withHeader(string $header, string $type = 'text'): self
    {
        $this->header = $header;
        $this->headerType = $type;
        return $this;
    }

    /**
     * Set the body text.
     */
    public function withBody(string $body): self
    {
        $this->body = $body;
        return $this;
    }

    /**
     * Set the footer text.
     */
    public function withFooter(string $footer): self
    {
        $this->footer = $footer;
        return $this;
    }

    /**
     * Add a button.
     * 
     * @param string $id Button ID (used when user clicks)
     * @param string $title Button text (max 20 chars)
     */
    public function addButton(string $id, string $title): self
    {
        if (count($this->buttons) >= 3) {
            throw new \InvalidArgumentException('Maximum 3 buttons allowed');
        }

        $this->buttons[] = [
            'type' => 'reply',
            'reply' => [
                'id' => $id,
                'title' => substr($title, 0, 20), // WhatsApp limit
            ],
        ];

        return $this;
    }

    /**
     * Set as reply to another message.
     */
    public function inReplyTo(string $messageId): self
    {
        $this->contextMessageId = $messageId;
        return $this;
    }

    /**
     * Build and send the message.
     */
    public function send(): mixed
    {
        if (empty($this->to)) {
            throw new \InvalidArgumentException('Recipient phone number is required');
        }

        if (empty($this->body)) {
            throw new \InvalidArgumentException('Body text is required');
        }

        if (empty($this->buttons)) {
            throw new \InvalidArgumentException('At least one button is required');
        }

        $interactiveData = [
            'type' => 'button',
            'body' => ['text' => $this->body],
            'action' => ['buttons' => $this->buttons],
        ];

        if ($this->header) {
            if ($this->headerType === 'text') {
                $interactiveData['header'] = [
                    'type' => 'text',
                    'text' => $this->header,
                ];
            } elseif ($this->headerType === 'image') {
                $interactiveData['header'] = [
                    'type' => 'image',
                    'image' => filter_var($this->header, FILTER_VALIDATE_URL)
                        ? ['link' => $this->header]
                        : ['id' => $this->header],
                ];
            }
        }

        if ($this->footer) {
            $interactiveData['footer'] = ['text' => $this->footer];
        }

        $message = WhatsappMessage::create()->interactive($interactiveData);

        if ($this->contextMessageId) {
            $message->reply($this->contextMessageId);
        }

        return $this->manager->driver()->send($this->to, $message);
    }
}
