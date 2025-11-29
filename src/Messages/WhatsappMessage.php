<?php

namespace Emam\WhatsappManager\Messages;

class WhatsappMessage
{
    public const TYPE_TEXT = 'text';
    public const TYPE_TEMPLATE = 'template';
    public const TYPE_INTERACTIVE = 'interactive';

    protected string $type = self::TYPE_TEXT;
    protected ?string $text = null;

    // Template fields
    protected ?string $templateName = null;
    protected ?string $templateLanguage = 'en';
    protected array $templateComponents = [];

    // Interactive fields
    protected array $interactiveData = [];

    // Raw payload override
    protected array $raw = [];

    public function __construct(string $text = '')
    {
        $this->text = $text;
    }

    public static function create(string $text = ''): self
    {
        return new self($text);
    }

    public function template(string $name, string $language = 'en', array $components = []): self
    {
        $this->type = self::TYPE_TEMPLATE;
        $this->templateName = $name;
        $this->templateLanguage = $language;
        $this->templateComponents = $components;

        return $this;
    }

    public function interactive(array $data): self
    {
        $this->type = self::TYPE_INTERACTIVE;
        $this->interactiveData = $data;

        return $this;
    }

    public function raw(array $data): self
    {
        $this->raw = $data;

        return $this;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getText(): ?string
    {
        return $this->text;
    }

    public function getTemplateName(): ?string
    {
        return $this->templateName;
    }

    public function getTemplateLanguage(): ?string
    {
        return $this->templateLanguage;
    }

    public function getTemplateComponents(): array
    {
        return $this->templateComponents;
    }

    public function getInteractiveData(): array
    {
        return $this->interactiveData;
    }

    public function getRaw(): array
    {
        return $this->raw;
    }

    public function __toString(): string
    {
        return $this->text ?? '';
    }
}
