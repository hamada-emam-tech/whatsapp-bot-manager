<?php

declare(strict_types=1);

namespace Emam\WhatsappManager\Templates;

use Emam\WhatsappManager\Drivers\OfficialDriver;
use InvalidArgumentException;

/**
 * Template Builder - Fluent API for creating WhatsApp templates.
 * 
 * This class implements the Builder Pattern to provide an intuitive,
 * chainable interface for constructing WhatsApp message templates.
 * 
 * Example:
 * ```php
 * $template = TemplateBuilder::create($driver)
 *     ->utility()
 *     ->name('order_confirmation')
 *     ->language('en_US')
 *     ->header('Order Confirmed', 'text')
 *     ->body('Your order {{1}} has been confirmed. Delivery: {{2}}')
 *     ->footer('Thank you for your order!')
 *     ->quickReplyButton('Track Order')
 *     ->quickReplyButton('Contact Support')
 *     ->build();
 * ```
 * 
 * @see https://developers.facebook.com/docs/whatsapp/business-management-api/message-templates
 */
class TemplateBuilder
{
    protected string $name = '';
    protected string $category = '';
    protected string $language = '';
    protected array $components = [];
    protected ?array $headerComponent = null;
    protected ?array $bodyComponent = null;
    protected ?array $footerComponent = null;
    protected array $buttons = [];

    /**
     * Valid template categories.
     */
    private const VALID_CATEGORIES = ['UTILITY', 'MARKETING', 'AUTHENTICATION'];

    /**
     * Valid header formats.
     */
    private const VALID_HEADER_FORMATS = ['TEXT', 'IMAGE', 'VIDEO', 'DOCUMENT'];

    /**
     * Valid button types.
     */
    private const VALID_BUTTON_TYPES = ['QUICK_REPLY', 'URL', 'PHONE_NUMBER'];

    public function __construct(
        protected OfficialDriver $driver
    ) {}

    /**
     * Create a new template builder instance.
     */
    public static function create(OfficialDriver $driver): self
    {
        return new self($driver);
    }

    /**
     * Set template category to UTILITY.
     * 
     * Utility templates are for transactional messages like
     * order confirmations, shipping updates, etc.
     */
    public function utility(): self
    {
        $this->category = 'UTILITY';
        return $this;
    }

    /**
     * Set template category to MARKETING.
     * 
     * Marketing templates are for promotional messages,
     * sales, discounts, etc.
     */
    public function marketing(): self
    {
        $this->category = 'MARKETING';
        return $this;
    }

    /**
     * Set template category to AUTHENTICATION.
     * 
     * Authentication templates are for OTP codes,
     * password resets, etc.
     */
    public function authentication(): self
    {
        $this->category = 'AUTHENTICATION';
        return $this;
    }

    /**
     * Set the template name.
     * 
     * Template names must be lowercase with underscores.
     * Example: 'order_confirmation', 'welcome_message'
     * 
     * @param string $name Template name (lowercase, underscores only)
     */
    public function name(string $name): self
    {
        // Validate name format
        if (!preg_match('/^[a-z0-9_]+$/', $name)) {
            throw new InvalidArgumentException(
                'Template name must contain only lowercase letters, numbers, and underscores'
            );
        }

        $this->name = $name;
        return $this;
    }

    /**
     * Set the template language.
     * 
     * @param string $language Language code (e.g., 'en_US', 'es_ES', 'fr_FR')
     */
    public function language(string $language): self
    {
        $this->language = $language;
        return $this;
    }

    /**
     * Add a header component.
     * 
     * @param string $content Header content (for TEXT format) or empty for media
     * @param string $format Header format: TEXT, IMAGE, VIDEO, DOCUMENT
     */
    public function header(string $content = '', string $format = 'TEXT'): self
    {
        $format = strtoupper($format);

        if (!in_array($format, self::VALID_HEADER_FORMATS)) {
            throw new InvalidArgumentException(
                "Invalid header format. Must be one of: " . implode(', ', self::VALID_HEADER_FORMATS)
            );
        }

        $this->headerComponent = [
            'type' => 'HEADER',
            'format' => $format,
        ];

        if ($format === 'TEXT' && !empty($content)) {
            $this->headerComponent['text'] = $content;
        }

        return $this;
    }

    /**
     * Add a body component.
     * 
     * Use {{1}}, {{2}}, etc. for dynamic parameters.
     * 
     * @param string $text Body text with optional parameters
     */
    public function body(string $text): self
    {
        if (empty($text)) {
            throw new InvalidArgumentException('Body text cannot be empty');
        }

        $this->bodyComponent = [
            'type' => 'BODY',
            'text' => $text,
        ];

        return $this;
    }

    /**
     * Add a footer component.
     * 
     * @param string $text Footer text (max 60 characters)
     */
    public function footer(string $text): self
    {
        if (strlen($text) > 60) {
            throw new InvalidArgumentException('Footer text must be 60 characters or less');
        }

        $this->footerComponent = [
            'type' => 'FOOTER',
            'text' => $text,
        ];

        return $this;
    }

    /**
     * Add a quick reply button.
     * 
     * @param string $text Button text (max 25 characters)
     */
    public function quickReplyButton(string $text): self
    {
        if (strlen($text) > 25) {
            throw new InvalidArgumentException('Button text must be 25 characters or less');
        }

        if (count($this->buttons) >= 10) {
            throw new InvalidArgumentException('Maximum 10 buttons allowed');
        }

        $this->buttons[] = [
            'type' => 'QUICK_REPLY',
            'text' => $text,
        ];

        return $this;
    }

    /**
     * Add a URL button.
     * 
     * @param string $text Button text (max 25 characters)
     * @param string $url Button URL (can include {{1}} for dynamic parameter)
     */
    public function urlButton(string $text, string $url): self
    {
        if (strlen($text) > 25) {
            throw new InvalidArgumentException('Button text must be 25 characters or less');
        }

        if (count($this->buttons) >= 10) {
            throw new InvalidArgumentException('Maximum 10 buttons allowed');
        }

        $this->buttons[] = [
            'type' => 'URL',
            'text' => $text,
            'url' => $url,
        ];

        return $this;
    }

    /**
     * Add a phone number button.
     * 
     * @param string $text Button text (max 25 characters)
     * @param string $phoneNumber Phone number with country code
     */
    public function phoneButton(string $text, string $phoneNumber): self
    {
        if (strlen($text) > 25) {
            throw new InvalidArgumentException('Button text must be 25 characters or less');
        }

        if (count($this->buttons) >= 10) {
            throw new InvalidArgumentException('Maximum 10 buttons allowed');
        }

        $this->buttons[] = [
            'type' => 'PHONE_NUMBER',
            'text' => $text,
            'phone_number' => $phoneNumber,
        ];

        return $this;
    }

    /**
     * Build and create the template.
     * 
     * @return array Template creation response
     * @throws InvalidArgumentException If required fields are missing
     */
    public function build(): array
    {
        $this->validate();
        $components = $this->buildComponents();

        return $this->driver->createTemplate(
            $this->name,
            $this->category,
            $this->language,
            $components
        );
    }

    /**
     * Validate the template configuration.
     */
    protected function validate(): void
    {
        if (empty($this->name)) {
            throw new InvalidArgumentException('Template name is required');
        }

        if (empty($this->category)) {
            throw new InvalidArgumentException('Template category is required. Use utility(), marketing(), or authentication()');
        }

        if (empty($this->language)) {
            throw new InvalidArgumentException('Template language is required');
        }

        if ($this->bodyComponent === null) {
            throw new InvalidArgumentException('Body component is required');
        }
    }

    /**
     * Build the components array.
     */
    protected function buildComponents(): array
    {
        $components = [];

        // Add header if present
        if ($this->headerComponent !== null) {
            $components[] = $this->headerComponent;
        }

        // Add body (required)
        $components[] = $this->bodyComponent;

        // Add footer if present
        if ($this->footerComponent !== null) {
            $components[] = $this->footerComponent;
        }

        // Add buttons if present
        if (!empty($this->buttons)) {
            $components[] = [
                'type' => 'BUTTONS',
                'buttons' => $this->buttons,
            ];
        }

        return $components;
    }

    /**
     * Get the current template configuration (for debugging).
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'category' => $this->category,
            'language' => $this->language,
            'components' => $this->buildComponents(),
        ];
    }
}
