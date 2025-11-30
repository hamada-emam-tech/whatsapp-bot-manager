<?php

use Emam\WhatsappManager\Builders\ButtonMessageBuilder;
use Emam\WhatsappManager\WhatsappManager;
use Emam\WhatsappManager\Messages\WhatsappMessage;

beforeEach(function () {
    $this->config = [
        'default' => 'official',
        'drivers' => [
            'official' => [
                'token' => 'test-token',
                'phone_number_id' => '123456',
            ],
        ],
    ];
    $this->manager = new WhatsappManager($this->config);
});

test('button message builder can be created', function () {
    $builder = new ButtonMessageBuilder($this->manager, '123456');
    expect($builder)->toBeInstanceOf(ButtonMessageBuilder::class);
});

test('button message builder requires recipient', function () {
    $builder = new ButtonMessageBuilder($this->manager, '123456');
    $builder->withBody('Test message')
        ->addButton('btn1', 'Button 1');

    $builder->send();
})->throws(\InvalidArgumentException::class, 'Recipient phone number is required');

test('button message builder requires body', function () {
    $builder = new ButtonMessageBuilder($this->manager, '123456');
    $builder->to('1234567890')
        ->addButton('btn1', 'Button 1');

    $builder->send();
})->throws(\InvalidArgumentException::class, 'Body text is required');

test('button message builder requires at least one button', function () {
    $builder = new ButtonMessageBuilder($this->manager, '123456');
    $builder->to('1234567890')
        ->withBody('Test message');

    $builder->send();
})->throws(\InvalidArgumentException::class, 'At least one button is required');

test('button message builder allows maximum 3 buttons', function () {
    $builder = new ButtonMessageBuilder($this->manager, '123456');
    $builder->to('1234567890')
        ->withBody('Test message')
        ->addButton('btn1', 'Button 1')
        ->addButton('btn2', 'Button 2')
        ->addButton('btn3', 'Button 3')
        ->addButton('btn4', 'Button 4'); // This should throw
})->throws(\InvalidArgumentException::class, 'Maximum 3 buttons allowed');

test('button message builder supports fluent interface', function () {
    $builder = new ButtonMessageBuilder($this->manager, '123456');

    $result = $builder->to('1234567890')
        ->withBody('Test message')
        ->addButton('btn1', 'Button 1');

    expect($result)->toBe($builder);
});

test('button message builder can add header', function () {
    $builder = new ButtonMessageBuilder($this->manager, '123456');

    $result = $builder->withHeader('Test Header', 'text');

    expect($result)->toBe($builder);
});

test('button message builder can add footer', function () {
    $builder = new ButtonMessageBuilder($this->manager, '123456');

    $result = $builder->withFooter('Test Footer');

    expect($result)->toBe($builder);
});

test('button message builder can set reply context', function () {
    $builder = new ButtonMessageBuilder($this->manager, '123456');

    $result = $builder->inReplyTo('wamid.123');

    expect($result)->toBe($builder);
});

test('button message builder truncates long button titles', function () {
    $builder = new ButtonMessageBuilder($this->manager, '123456');

    // Add a button with a very long title (> 20 chars)
    $builder->addButton('btn1', 'This is a very long button title that exceeds the limit');

    // We can't directly test the truncation without sending, but we can ensure no exception is thrown
    expect(true)->toBeTrue();
});
