<?php

use Emam\WhatsappManager\Drivers\TextlyDriver;
use Emam\WhatsappManager\Exceptions\WhatsappException;
use Emam\WhatsappManager\Messages\WhatsappMessage;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;

test('textly driver sends text message successfully', function () {
    $mock = new MockHandler([
        new Response(200, [], json_encode(['success' => true, 'message_id' => '123'])),
    ]);

    $handlerStack = HandlerStack::create($mock);
    $client = new Client(['handler' => $handlerStack]);

    $driver = new TextlyDriver(['token' => 'test-token'], $client);
    $message = WhatsappMessage::create('Hello from Textly');

    $driver->send('+1234567890', $message);

    expect(true)->toBeTrue(); // If we get here, no exception was thrown
});

test('textly driver throws exception on API error', function () {
    $mock = new MockHandler([
        new Response(400, [], json_encode(['error' => 'Invalid token'])),
    ]);

    $handlerStack = HandlerStack::create($mock);
    $client = new Client(['handler' => $handlerStack]);

    $driver = new TextlyDriver(['token' => 'bad-token'], $client);
    $message = WhatsappMessage::create('Test');

    $driver->send('+1234567890', $message);
})->throws(WhatsappException::class);

test('textly driver throws exception on network error', function () {
    $mock = new MockHandler([
        new RequestException('Network error', $this->createMock(RequestInterface::class)),
    ]);

    $handlerStack = HandlerStack::create($mock);
    $client = new Client(['handler' => $handlerStack]);

    $driver = new TextlyDriver(['token' => 'test-token'], $client);
    $message = WhatsappMessage::create('Test');

    $driver->send('+1234567890', $message);
})->throws(WhatsappException::class);

test('textly driver returns correct code', function () {
    $driver = new TextlyDriver(['token' => 'test-token']);

    expect($driver->getCode())->toBe('textly');
});

test('textly driver handles webhook payload', function () {
    $driver = new TextlyDriver(['token' => 'test-token']);
    $payload = ['event' => 'message_received', 'data' => []];

    $result = $driver->handleWebhook($payload);

    expect($result)->toBe($payload);
});

test('textly driver returns settings fields', function () {
    $driver = new TextlyDriver(['token' => 'test-token']);

    $fields = $driver->settingsFields();

    expect($fields)->toBeArray()
        ->and($fields)->toContain('token');
});
