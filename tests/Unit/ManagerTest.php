<?php

use Emam\WhatsappManager\Contracts\Driver;
use Emam\WhatsappManager\Drivers\TextlyDriver;
use Emam\WhatsappManager\Messages\WhatsappMessage;
use Emam\WhatsappManager\WhatsappManager;

test('manager resolves default driver', function () {
    $config = [
        'default' => 'textly',
        'drivers' => [
            'textly' => ['token' => 'test-token'],
        ],
    ];

    $manager = new WhatsappManager($config);
    $driver = $manager->driver();

    expect($driver)->toBeInstanceOf(TextlyDriver::class);
});

test('manager resolves specific driver', function () {
    $config = [
        'default' => 'official',
        'drivers' => [
            'textly' => ['token' => 'test-token'],
        ],
    ];

    $manager = new WhatsappManager($config);
    $driver = $manager->driver('textly');

    expect($driver)->toBeInstanceOf(TextlyDriver::class);
});

test('manager supports custom drivers via extend', function () {
    $manager = new WhatsappManager([]);

    $manager->extend('custom', function () {
        return new class() implements Driver {
            public function getCode(): string
            {
                return 'custom';
            }

            public function send(string $to, WhatsappMessage $message): mixed
            {
                return [];
            }

            public function handleWebhook(array $payload): mixed
            {
                return [];
            }

            public function getRequiredConfigFields(): array
            {
                return [];
            }

            public function getOptionalConfigFields(): array
            {
                return [];
            }
        };
    });

    $driver = $manager->driver('custom');

    expect($driver->getCode())->toBe('custom');
});

test('manager throws exception for unknown driver', function () {
    $manager = new WhatsappManager([]);

    expect(fn() => $manager->driver('unknown'))
        ->toThrow(InvalidArgumentException::class);
});
