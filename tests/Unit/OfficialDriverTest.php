<?php

use Emam\WhatsappManager\Drivers\OfficialDriver;
use Emam\WhatsappManager\Exceptions\WhatsappException;
use Emam\WhatsappManager\Messages\WhatsappMessage;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;

test('official driver sends text message', function () {
    // 1. Setup Mock Handler
    $mock = new MockHandler([
        new Response(200, [], json_encode(['messages' => [['id' => 'wamid.HBg...']]])),
    ]);
    $handlerStack = HandlerStack::create($mock);

    // Add history middleware to inspect requests
    $container = [];
    $history = Middleware::history($container);
    $handlerStack->push($history);

    $client = new Client(['handler' => $handlerStack]);

    // 2. Create Driver with Mocked Client
    $config = [
        'phone_number_id' => '123456',
        'token' => 'test-token',
    ];
    $driver = new OfficialDriver($config, $client);

    // 3. Send Message
    $message = WhatsappMessage::create('Hello World');
    $driver->send('123456789', $message);

    // 4. Assertions
    expect($container)->toHaveCount(1);

    $request = $container[0]['request'];
    $body = json_decode($request->getBody(), true);

    expect($request->getMethod())->toBe('POST');
    expect($request->getUri()->getPath())->toContain('/123456/messages');
    expect($body['messaging_product'])->toBe('whatsapp');
    expect($body['to'])->toBe('123456789');
    expect($body['type'])->toBe('text');
    expect($body['text']['body'])->toBe('Hello World');
});

test('official driver sends template message', function () {
    $mock = new MockHandler([
        new Response(200, [], json_encode(['messages' => [['id' => 'wamid.template...']]])),
    ]);
    $handlerStack = HandlerStack::create($mock);
    $container = [];
    $handlerStack->push(Middleware::history($container));
    $client = new Client(['handler' => $handlerStack]);

    $driver = new OfficialDriver(['id' => '123456', 'token' => 'test-token'], $client);

    $message = WhatsappMessage::create()->template('welcome_template', 'en_US', [
        ['type' => 'body', 'parameters' => [['type' => 'text', 'text' => 'John']]],
    ]);

    $driver->send('+1234567890', $message);

    $request = $container[0]['request'];
    $body = json_decode($request->getBody(), true);

    expect($body['type'])->toBe('template');
    expect($body['template']['name'])->toBe('welcome_template');
    expect($body['template']['language']['code'])->toBe('en_US');
});

test('official driver sends interactive message', function () {
    $mock = new MockHandler([
        new Response(200, [], json_encode(['messages' => [['id' => 'wamid.interactive...']]])),
    ]);
    $handlerStack = HandlerStack::create($mock);
    $container = [];
    $handlerStack->push(Middleware::history($container));
    $client = new Client(['handler' => $handlerStack]);

    $driver = new OfficialDriver(['id' => '123456', 'token' => 'test-token'], $client);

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
    $driver->send('+1234567890', $message);

    $request = $container[0]['request'];
    $body = json_decode($request->getBody(), true);

    expect($body['type'])->toBe('interactive');
    expect($body['interactive'])->toBe($interactiveData);
});

test('official driver throws exception on API error', function () {
    $mock = new MockHandler([
        new Response(400, [], json_encode(['error' => ['message' => 'Invalid token', 'code' => 190]])),
    ]);

    $handlerStack = HandlerStack::create($mock);
    $client = new Client(['handler' => $handlerStack]);

    $driver = new OfficialDriver([
        'token' => 'test-token',
        'phone_number_id' => '123456',
    ], $client);

    $message = WhatsappMessage::create('Hello World');
    $driver->send('+123456789', $message);
})->throws(WhatsappException::class);

test('official driver handles webhook payload', function () {
    $driver = new OfficialDriver([]);

    $payload = [
        'entry' => [[
            'changes' => [[
                'value' => [
                    'messages' => [[
                        'from' => '123456789',
                        'id' => 'wamid.123',
                        'type' => 'text',
                        'text' => ['body' => 'Hello'],
                    ]],
                ],
            ]],
        ]],
    ];

    $result = $driver->handleWebhook($payload);

    expect($result['type'])->toBe('message');
    expect($result['from'])->toBe('+123456789');
    expect($result['body'])->toBe('Hello');
    expect($result['messageId'])->toBe('wamid.123');
    expect($result['messageType'])->toBe('text');
});

test('official driver handles status webhook', function () {
    $driver = new OfficialDriver([]);

    $payload = [
        'entry' => [[
            'changes' => [[
                'value' => [
                    'statuses' => [[
                        'id' => 'wamid.status123',
                        'status' => 'delivered',
                        'recipient_id' => '123456789',
                    ]],
                ],
            ]],
        ]],
    ];

    $result = $driver->handleWebhook($payload);

    expect($result['type'])->toBe('status');
    expect($result['status'])->toBe('delivered');
    expect($result['messageId'])->toBe('wamid.status123');
});

test('official driver handles button reply webhook', function () {
    $driver = new OfficialDriver([]);

    $payload = [
        'entry' => [[
            'changes' => [[
                'value' => [
                    'messages' => [[
                        'from' => '123456789',
                        'id' => 'wamid.button123',
                        'type' => 'interactive',
                        'interactive' => [
                            'type' => 'button_reply',
                            'button_reply' => [
                                'id' => 'btn_1',
                                'title' => 'Option 1',
                            ],
                        ],
                    ]],
                ],
            ]],
        ]],
    ];

    $result = $driver->handleWebhook($payload);

    expect($result['type'])->toBe('message');
    expect($result['messageType'])->toBe('interactive');
    expect($result['body'])->toBe('btn_1');
});

test('official driver returns correct code', function () {
    $driver = new OfficialDriver([]);

    expect($driver->getCode())->toBe('official');
});

test('official driver returns settings fields', function () {
    $driver = new OfficialDriver([]);

    $fields = $driver->settingsFields();

    expect($fields)->toBeArray()
        ->and($fields)->toContain('token')
        ->and($fields)->toContain('phone_number_id');
});

test('official driver strips plus from phone number', function () {
    $mock = new MockHandler([
        new Response(200, [], json_encode(['messages' => [['id' => 'wamid.test']]])),
    ]);
    $handlerStack = HandlerStack::create($mock);
    $container = [];
    $handlerStack->push(Middleware::history($container));
    $client = new Client(['handler' => $handlerStack]);

    $driver = new OfficialDriver(['id' => '123456', 'token' => 'test-token'], $client);
    $message = WhatsappMessage::create('Test');

    $driver->send('+1234567890', $message);

    $request = $container[0]['request'];
    $body = json_decode($request->getBody(), true);

    expect($body['to'])->toBe('1234567890'); // Plus should be stripped
});
