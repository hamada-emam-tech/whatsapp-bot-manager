<?php

declare(strict_types=1);

namespace Emam\WhatsappManager\Builders;

use Emam\WhatsappManager\Messages\WhatsappMessage;
use Emam\WhatsappManager\WhatsappManager;

/**
 * Builder for creating interactive list messages.
 * 
 * Example:
 * ```php
 * $builder = new ListMessageBuilder($manager, $phoneNumberId);
 * $builder->to('1234567890')
 *     ->withButtonText('View Products')
 *     ->withBody('Our featured products:')
 *     ->startSection('Laptops')
 *         ->addRow('laptop-1', 'MacBook Pro', '16" - 32GB RAM')
 *         ->addRow('laptop-2', 'MacBook Air', '13" - M2 Chip')
 *     ->endSection()
 *     ->send();
 * ```
 */
class ListMessageBuilder
{
    protected string $to = '';
    protected ?string $header = null;
    protected string $body = '';
    protected ?string $footer = null;
    protected string $buttonText = 'Select';
    protected array $sections = [];
    protected ?array $currentSection = null;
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
     * Set the header text.
     */
    public function withHeader(string $header): self
    {
        $this->header = $header;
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
     * Set the button text.
     */
    public function withButtonText(string $text): self
    {
        $this->buttonText = substr($text, 0, 20); // WhatsApp limit
        return $this;
    }

    /**
     * Start a new section.
     */
    public function startSection(string $title): self
    {
        if ($this->currentSection !== null) {
            throw new \RuntimeException('Previous section not ended. Call endSection() first.');
        }

        $this->currentSection = [
            'title' => substr($title, 0, 24), // WhatsApp limit
            'rows' => [],
        ];

        return $this;
    }

    /**
     * Add a row to the current section.
     * 
     * @param string $id Row ID (used when user selects)
     * @param string $title Row title (max 24 chars)
     * @param string|null $description Row description (max 72 chars)
     */
    public function addRow(string $id, string $title, ?string $description = null): self
    {
        if ($this->currentSection === null) {
            throw new \RuntimeException('No section started. Call startSection() first.');
        }

        if (count($this->currentSection['rows']) >= 10) {
            throw new \InvalidArgumentException('Maximum 10 rows per section');
        }

        $row = [
            'id' => $id,
            'title' => substr($title, 0, 24),
        ];

        if ($description) {
            $row['description'] = substr($description, 0, 72);
        }

        $this->currentSection['rows'][] = $row;

        return $this;
    }

    /**
     * End the current section.
     */
    public function endSection(): self
    {
        if ($this->currentSection === null) {
            throw new \RuntimeException('No section to end.');
        }

        if (empty($this->currentSection['rows'])) {
            throw new \InvalidArgumentException('Section must have at least one row');
        }

        $this->sections[] = $this->currentSection;
        $this->currentSection = null;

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

        if ($this->currentSection !== null) {
            throw new \RuntimeException('Section not ended. Call endSection() before sending.');
        }

        if (empty($this->sections)) {
            throw new \InvalidArgumentException('At least one section is required');
        }

        if (count($this->sections) > 10) {
            throw new \InvalidArgumentException('Maximum 10 sections allowed');
        }

        $interactiveData = [
            'type' => 'list',
            'body' => ['text' => $this->body],
            'action' => [
                'button' => $this->buttonText,
                'sections' => $this->sections,
            ],
        ];

        if ($this->header) {
            $interactiveData['header'] = [
                'type' => 'text',
                'text' => $this->header,
            ];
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
