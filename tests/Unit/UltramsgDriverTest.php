<?php

use Emam\WhatsappManager\Drivers\UltramsgDriver;
use Emam\WhatsappManager\Exceptions\WhatsappException;
use Emam\WhatsappManager\Messages\WhatsappMessage;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;

test('ultramsg driver sends text message', function () {
    $mock = new MockHandler([
        new Response(200, [], json_encode(['sent' => 'true', 'id' => '123'])),
    ]);
    $handlerStack = HandlerStack::create($mock);
    $container = [];
    $handlerStack->push(Middleware::history($container));
    $client = new Client(['handler' => $handlerStack]);

    $driver = new UltramsgDriver(['id' => 'instance123', 'token' => 'test-token'], $client);
    $message = WhatsappMessage::create('Hello Ultramsg');

    $driver->send('+1234567890', $message);

    $request = $container[0]['request'];
    $body = json_decode($request->getBody(), true);

    expect($request->getMethod())->toBe('POST');
    expect($request->getUri()->getPath())->toContain('/instance123/messages/chat');
    expect($body['to'])->toBe('+1234567890');
    expect($body['body'])->toBe('Hello Ultramsg');
    expect($body['token'])->toBe('test-token');
});

test('ultramsg driver throws exception on error', function () {
    $mock = new MockHandler([
        new Response(200, [], json_encode(['error' => 'Invalid token'])),
    ]);
    $handlerStack = HandlerStack::create($mock);
    $client = new Client(['handler' => $handlerStack]);

    $driver = new UltramsgDriver(['id' => 'instance123', 'token' => 'bad-token'], $client);
    $message = WhatsappMessage::create('Test');

    $driver->send('+1234567890', $message);
})->throws(WhatsappException::class);

test('ultramsg driver returns correct code', function () {
    $driver = new UltramsgDriver([]);
    expect($driver->getCode())->toBe('ultramsg');
});

test('ultramsg driver handles webhook payload', function () {
    $driver = new UltramsgDriver([]);
    $payload = ['data' => 'test'];

    // Currently returns raw payload
    $result = $driver->handleWebhook($payload);

    expect($result)->toBe($payload);
});
