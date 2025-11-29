<?php

use Emam\WhatsappManager\Messages\WhatsappMessage;

test('creates text message', function () {
    $message = WhatsappMessage::create('Hello World');

    expect($message->getType())->toBe(WhatsappMessage::TYPE_TEXT)
        ->and($message->getText())->toBe('Hello World');
});

test('creates template message', function () {
    $message = WhatsappMessage::create()
        ->template('welcome_template', 'en_US', [
            ['type' => 'body', 'parameters' => [['type' => 'text', 'text' => 'John']]],
        ]);

    expect($message->getType())->toBe(WhatsappMessage::TYPE_TEMPLATE)
        ->and($message->getTemplateName())->toBe('welcome_template')
        ->and($message->getTemplateLanguage())->toBe('en_US')
        ->and($message->getTemplateComponents())->toBeArray();
});

test('creates interactive message', function () {
    $interactiveData = [
        'type' => 'button',
        'body' => ['text' => 'Choose an option'],
        'action' => [
            'buttons' => [
                ['type' => 'reply', 'reply' => ['id' => '1', 'title' => 'Option 1']],
            ],
        ],
    ];

    $message = WhatsappMessage::create()->interactive($interactiveData);

    expect($message->getType())->toBe(WhatsappMessage::TYPE_INTERACTIVE)
        ->and($message->getInteractiveData())->toBe($interactiveData);
});

test('supports raw payload override', function () {
    $message = WhatsappMessage::create('Test')
        ->raw(['custom_field' => 'custom_value']);

    expect($message->getRaw())->toBe(['custom_field' => 'custom_value']);
});

test('converts to string', function () {
    $message = WhatsappMessage::create('Hello');

    expect((string) $message)->toBe('Hello');
});
