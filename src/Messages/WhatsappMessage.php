<?php

namespace Emam\WhatsappManager\Messages;

class WhatsappMessage
{
    public const TYPE_TEXT = 'text';
    public const TYPE_TEMPLATE = 'template';
    public const TYPE_INTERACTIVE = 'interactive';
    public const TYPE_IMAGE = 'image';
    public const TYPE_AUDIO = 'audio';
    public const TYPE_VIDEO = 'video';
    public const TYPE_DOCUMENT = 'document';
    public const TYPE_STICKER = 'sticker';
    public const TYPE_LOCATION = 'location';
    public const TYPE_CONTACTS = 'contacts';
    public const TYPE_REACTION = 'reaction';

    protected string $type = self::TYPE_TEXT;
    protected ?string $text = null;

    // Template fields
    protected ?string $templateName = null;
    protected ?string $templateLanguage = 'en';
    protected array $templateComponents = [];

    // Interactive fields
    protected array $interactiveData = [];

    // Media fields
    protected ?string $mediaId = null;
    protected ?string $mediaUrl = null;
    protected ?string $caption = null;
    protected ?string $filename = null; // For documents

    // Location fields
    protected ?float $latitude = null;
    protected ?float $longitude = null;
    protected ?string $locationName = null;
    protected ?string $locationAddress = null;

    // Contacts fields
    protected array $contactsData = [];

    // Reaction fields
    protected ?string $reactionEmoji = null;
    protected ?string $reactionMessageId = null;

    // Context (Reply)
    protected ?string $contextMessageId = null;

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

    public function image(string $urlOrId, ?string $caption = null): self
    {
        return $this->media(self::TYPE_IMAGE, $urlOrId, $caption);
    }

    public function audio(string $urlOrId): self
    {
        return $this->media(self::TYPE_AUDIO, $urlOrId);
    }

    public function video(string $urlOrId, ?string $caption = null): self
    {
        return $this->media(self::TYPE_VIDEO, $urlOrId, $caption);
    }

    public function document(string $urlOrId, ?string $caption = null, ?string $filename = null): self
    {
        $this->filename = $filename;
        return $this->media(self::TYPE_DOCUMENT, $urlOrId, $caption);
    }

    public function sticker(string $urlOrId): self
    {
        return $this->media(self::TYPE_STICKER, $urlOrId);
    }

    protected function media(string $type, string $urlOrId, ?string $caption = null): self
    {
        $this->type = $type;
        $this->caption = $caption;

        if (filter_var($urlOrId, FILTER_VALIDATE_URL)) {
            $this->mediaUrl = $urlOrId;
        } else {
            $this->mediaId = $urlOrId;
        }

        return $this;
    }

    public function location(float $latitude, float $longitude, ?string $name = null, ?string $address = null): self
    {
        $this->type = self::TYPE_LOCATION;
        $this->latitude = $latitude;
        $this->longitude = $longitude;
        $this->locationName = $name;
        $this->locationAddress = $address;

        return $this;
    }

    public function contacts(array $contacts): self
    {
        $this->type = self::TYPE_CONTACTS;
        $this->contactsData = $contacts;

        return $this;
    }

    public function reaction(string $messageId, string $emoji): self
    {
        $this->type = self::TYPE_REACTION;
        $this->reactionMessageId = $messageId;
        $this->reactionEmoji = $emoji;

        return $this;
    }

    public function reply(string $messageId): self
    {
        $this->contextMessageId = $messageId;
        return $this;
    }

    public function raw(array $data): self
    {
        $this->raw = $data;

        return $this;
    }

    // Getters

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

    public function getMediaId(): ?string
    {
        return $this->mediaId;
    }

    public function getMediaUrl(): ?string
    {
        return $this->mediaUrl;
    }

    public function getCaption(): ?string
    {
        return $this->caption;
    }

    public function getFilename(): ?string
    {
        return $this->filename;
    }

    public function getLatitude(): ?float
    {
        return $this->latitude;
    }

    public function getLongitude(): ?float
    {
        return $this->longitude;
    }

    public function getLocationName(): ?string
    {
        return $this->locationName;
    }

    public function getLocationAddress(): ?string
    {
        return $this->locationAddress;
    }

    public function getContactsData(): array
    {
        return $this->contactsData;
    }

    public function getReactionEmoji(): ?string
    {
        return $this->reactionEmoji;
    }

    public function getReactionMessageId(): ?string
    {
        return $this->reactionMessageId;
    }

    public function getContextMessageId(): ?string
    {
        return $this->contextMessageId;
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
