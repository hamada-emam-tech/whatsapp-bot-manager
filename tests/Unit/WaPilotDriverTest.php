<?php

use Emam\WhatsappManager\Drivers\WaPilotDriver;
use Emam\WhatsappManager\Exceptions\WhatsappException;
use Emam\WhatsappManager\Messages\WhatsappMessage;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;

test('wapilot driver sends text message', function () {
    $mock = new MockHandler([
        new Response(200, [], json_encode(['success' => true, 'id' => '123'])),
    ]);
    $handlerStack = HandlerStack::create($mock);
    $container = [];
    $handlerStack->push(Middleware::history($container));
    $client = new Client(['handler' => $handlerStack]);

    $driver = new WaPilotDriver(['id' => '123456', 'token' => 'test-token'], $client);
    $message = WhatsappMessage::create('Hello WaPilot');

    $driver->send('+1234567890', $message);

    $request = $container[0]['request'];
    $body = json_decode($request->getBody(), true);

    expect($request->getMethod())->toBe('POST');
    expect($request->getUri()->getPath())->toContain('/123456/send-message');
    expect($body['chat_id'])->toBe('1234567890');
    expect($body['text'])->toBe('Hello WaPilot');
});

test('wapilot driver sends interactive message', function () {
    $mock = new MockHandler([
        new Response(200, [], json_encode(['success' => true])),
    ]);
    $handlerStack = HandlerStack::create($mock);
    $container = [];
    $handlerStack->push(Middleware::history($container));
    $client = new Client(['handler' => $handlerStack]);

    $driver = new WaPilotDriver(['id' => '123456', 'token' => 'test-token'], $client);

    $interactiveData = [
        'type' => 'button',
        'body' => ['text' => 'Choose'],
    ];

    $message = WhatsappMessage::create()->interactive($interactiveData);
    $driver->send('+1234567890', $message);

    $request = $container[0]['request'];

    // WaPilot switches endpoint for interactive/list messages in the implementation
    expect($request->getUri()->getPath())->toContain('/123456/send-list');
});

test('wapilot driver throws exception on error', function () {
    $mock = new MockHandler([
        new Response(200, [], json_encode(['error' => 'Invalid token'])),
    ]);
    $handlerStack = HandlerStack::create($mock);
    $client = new Client(['handler' => $handlerStack]);

    $driver = new WaPilotDriver(['id' => '123456', 'token' => 'bad-token'], $client);
    $message = WhatsappMessage::create('Test');

    $driver->send('+1234567890', $message);
})->throws(WhatsappException::class);

test('wapilot driver returns correct code', function () {
    $driver = new WaPilotDriver([]);
    expect($driver->getCode())->toBe('wapilot');
});

test('wapilot driver handles webhook payload', function () {
    $driver = new WaPilotDriver([]);

    $payload = [
        'payload' => [
            'from' => '1234567890@c.us',
            'id' => 'msg_123',
            'text' => 'Hello',
        ],
    ];

    $result = $driver->handleWebhook($payload);

    expect($result['type'])->toBe('message');
    expect($result['from'])->toBe('+1234567890');
    expect($result['body'])->toBe('Hello');
    expect($result['messageId'])->toBe('msg_123');
});
