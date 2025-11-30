<?php

use Emam\WhatsappManager\Drivers\OfficialDriver;
use Emam\WhatsappManager\Exceptions\WhatsappException;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;

beforeEach(function () {
    $this->config = [
        'token' => 'test-token',
        'phone_number_id' => '123456789',
        'business_account_id' => 'waba_123456',
    ];
});

describe('Template Management', function () {

    test('can get all templates', function () {
        $mock = new MockHandler([
            new Response(200, [], json_encode([
                'data' => [
                    [
                        'name' => 'hello_world',
                        'language' => 'en_US',
                        'status' => 'APPROVED',
                        'category' => 'UTILITY',
                        'id' => '123456',
                    ],
                    [
                        'name' => 'order_confirmation',
                        'language' => 'en_US',
                        'status' => 'APPROVED',
                        'category' => 'UTILITY',
                        'id' => '789012',
                    ],
                ],
            ])),
        ]);

        $handlerStack = HandlerStack::create($mock);
        $client = new Client(['handler' => $handlerStack]);

        $driver = new OfficialDriver($this->config, $client);
        $templates = $driver->getTemplates(100);

        expect($templates)->toBeArray();
        expect($templates)->toHaveCount(2);
        expect($templates[0]['name'])->toBe('hello_world');
        expect($templates[1]['name'])->toBe('order_confirmation');
    });

    test('can get templates with custom limit', function () {
        $mock = new MockHandler([
            new Response(200, [], json_encode([
                'data' => array_fill(0, 50, [
                    'name' => 'test_template',
                    'language' => 'en_US',
                    'status' => 'APPROVED',
                ]),
            ])),
        ]);

        $handlerStack = HandlerStack::create($mock);
        $client = new Client(['handler' => $handlerStack]);

        $driver = new OfficialDriver($this->config, $client);
        $templates = $driver->getTemplates(50);

        expect($templates)->toHaveCount(50);
    });

    test('throws exception when business_account_id is missing for getTemplates', function () {
        $config = [
            'token' => 'test-token',
            'phone_number_id' => '123456789',
            // business_account_id missing
        ];

        $driver = new OfficialDriver($config);
        $driver->getTemplates();
    })->throws(WhatsappException::class, "Configuration 'business_account_id' is required");

    test('can create utility template', function () {
        $mock = new MockHandler([
            new Response(200, [], json_encode([
                'id' => 'template_123',
                'status' => 'PENDING',
                'category' => 'UTILITY',
            ])),
        ]);

        $handlerStack = HandlerStack::create($mock);
        $client = new Client(['handler' => $handlerStack]);

        $driver = new OfficialDriver($this->config, $client);

        $components = [
            [
                'type' => 'HEADER',
                'format' => 'TEXT',
                'text' => 'Order Confirmation',
            ],
            [
                'type' => 'BODY',
                'text' => 'Your order {{1}} has been confirmed.',
            ],
            [
                'type' => 'FOOTER',
                'text' => 'Thank you!',
            ],
        ];

        $result = $driver->createTemplate(
            'order_confirmation',
            'UTILITY',
            'en_US',
            $components
        );

        expect($result)->toBeArray();
        expect($result['id'])->toBe('template_123');
        expect($result['status'])->toBe('PENDING');
        expect($result['category'])->toBe('UTILITY');
    });

    test('can create marketing template', function () {
        $mock = new MockHandler([
            new Response(200, [], json_encode([
                'id' => 'template_456',
                'status' => 'PENDING',
                'category' => 'MARKETING',
            ])),
        ]);

        $handlerStack = HandlerStack::create($mock);
        $client = new Client(['handler' => $handlerStack]);

        $driver = new OfficialDriver($this->config, $client);

        $components = [
            [
                'type' => 'HEADER',
                'format' => 'IMAGE',
            ],
            [
                'type' => 'BODY',
                'text' => 'Summer Sale! Get {{1}}% off. Use code: {{2}}',
            ],
            [
                'type' => 'FOOTER',
                'text' => 'Valid until end of month',
            ],
            [
                'type' => 'BUTTONS',
                'buttons' => [
                    [
                        'type' => 'URL',
                        'text' => 'Shop Now',
                        'url' => 'https://example.com/sale',
                    ],
                ],
            ],
        ];

        $result = $driver->createTemplate(
            'summer_sale',
            'MARKETING',
            'en_US',
            $components
        );

        expect($result)->toBeArray();
        expect($result['category'])->toBe('MARKETING');
    });

    test('can create template with quick reply buttons', function () {
        $mock = new MockHandler([
            new Response(200, [], json_encode([
                'id' => 'template_789',
                'status' => 'PENDING',
            ])),
        ]);

        $handlerStack = HandlerStack::create($mock);
        $client = new Client(['handler' => $handlerStack]);

        $driver = new OfficialDriver($this->config, $client);

        $components = [
            [
                'type' => 'BODY',
                'text' => 'Would you like to confirm your appointment?',
            ],
            [
                'type' => 'BUTTONS',
                'buttons' => [
                    [
                        'type' => 'QUICK_REPLY',
                        'text' => 'Confirm',
                    ],
                    [
                        'type' => 'QUICK_REPLY',
                        'text' => 'Reschedule',
                    ],
                ],
            ],
        ];

        $result = $driver->createTemplate(
            'appointment_confirmation',
            'UTILITY',
            'en_US',
            $components
        );

        expect($result)->toBeArray();
    });

    test('can create template with phone number button', function () {
        $mock = new MockHandler([
            new Response(200, [], json_encode([
                'id' => 'template_101',
                'status' => 'PENDING',
            ])),
        ]);

        $handlerStack = HandlerStack::create($mock);
        $client = new Client(['handler' => $handlerStack]);

        $driver = new OfficialDriver($this->config, $client);

        $components = [
            [
                'type' => 'BODY',
                'text' => 'Need help? Contact our support team.',
            ],
            [
                'type' => 'BUTTONS',
                'buttons' => [
                    [
                        'type' => 'PHONE_NUMBER',
                        'text' => 'Call Support',
                        'phone_number' => '+1234567890',
                    ],
                ],
            ],
        ];

        $result = $driver->createTemplate(
            'support_contact',
            'UTILITY',
            'en_US',
            $components
        );

        expect($result)->toBeArray();
    });

    test('throws exception when creating template with invalid category', function () {
        $mock = new MockHandler([
            new Response(400, [], json_encode([
                'error' => [
                    'message' => 'Invalid category',
                    'code' => 100,
                ],
            ])),
        ]);

        $handlerStack = HandlerStack::create($mock);
        $client = new Client(['handler' => $handlerStack]);

        $driver = new OfficialDriver($this->config, $client);

        $driver->createTemplate(
            'test_template',
            'INVALID_CATEGORY',
            'en_US',
            []
        );
    })->throws(WhatsappException::class);

    test('can delete template by name', function () {
        $mock = new MockHandler([
            new Response(200, [], json_encode([
                'success' => true,
            ])),
        ]);

        $handlerStack = HandlerStack::create($mock);
        $client = new Client(['handler' => $handlerStack]);

        $driver = new OfficialDriver($this->config, $client);
        $result = $driver->deleteTemplate('old_template');

        expect($result)->toBeTrue();
    });

    test('returns false when template deletion fails', function () {
        $mock = new MockHandler([
            new Response(200, [], json_encode([
                'success' => false,
            ])),
        ]);

        $handlerStack = HandlerStack::create($mock);
        $client = new Client(['handler' => $handlerStack]);

        $driver = new OfficialDriver($this->config, $client);
        $result = $driver->deleteTemplate('nonexistent_template');

        expect($result)->toBeFalse();
    });

    test('throws exception when deleting template with API error', function () {
        $mock = new MockHandler([
            new Response(400, [], json_encode([
                'error' => [
                    'message' => 'Template not found',
                    'code' => 100,
                ],
            ])),
        ]);

        $handlerStack = HandlerStack::create($mock);
        $client = new Client(['handler' => $handlerStack]);

        $driver = new OfficialDriver($this->config, $client);
        $driver->deleteTemplate('nonexistent_template');
    })->throws(WhatsappException::class);

    test('throws exception when business_account_id is missing for createTemplate', function () {
        $config = [
            'token' => 'test-token',
            'phone_number_id' => '123456789',
        ];

        $driver = new OfficialDriver($config);
        $driver->createTemplate('test', 'UTILITY', 'en_US', []);
    })->throws(WhatsappException::class, "Configuration 'business_account_id' is required");

    test('throws exception when business_account_id is missing for deleteTemplate', function () {
        $config = [
            'token' => 'test-token',
            'phone_number_id' => '123456789',
        ];

        $driver = new OfficialDriver($config);
        $driver->deleteTemplate('test');
    })->throws(WhatsappException::class, "Configuration 'business_account_id' is required");
});

describe('Template Component Validation', function () {

    test('can create template with header component', function () {
        $mock = new MockHandler([
            new Response(200, [], json_encode(['id' => 'template_123'])),
        ]);

        $handlerStack = HandlerStack::create($mock);
        $client = new Client(['handler' => $handlerStack]);

        $driver = new OfficialDriver($this->config, $client);

        $components = [
            [
                'type' => 'HEADER',
                'format' => 'TEXT',
                'text' => 'Welcome!',
            ],
            [
                'type' => 'BODY',
                'text' => 'Hello {{1}}',
            ],
        ];

        $result = $driver->createTemplate('test', 'UTILITY', 'en_US', $components);
        expect($result)->toHaveKey('id');
    });

    test('can create template with image header', function () {
        $mock = new MockHandler([
            new Response(200, [], json_encode(['id' => 'template_456'])),
        ]);

        $handlerStack = HandlerStack::create($mock);
        $client = new Client(['handler' => $handlerStack]);

        $driver = new OfficialDriver($this->config, $client);

        $components = [
            [
                'type' => 'HEADER',
                'format' => 'IMAGE',
            ],
            [
                'type' => 'BODY',
                'text' => 'Check out our new product!',
            ],
        ];

        $result = $driver->createTemplate('test', 'MARKETING', 'en_US', $components);
        expect($result)->toHaveKey('id');
    });

    test('can create template with video header', function () {
        $mock = new MockHandler([
            new Response(200, [], json_encode(['id' => 'template_789'])),
        ]);

        $handlerStack = HandlerStack::create($mock);
        $client = new Client(['handler' => $handlerStack]);

        $driver = new OfficialDriver($this->config, $client);

        $components = [
            [
                'type' => 'HEADER',
                'format' => 'VIDEO',
            ],
            [
                'type' => 'BODY',
                'text' => 'Watch our latest video!',
            ],
        ];

        $result = $driver->createTemplate('test', 'MARKETING', 'en_US', $components);
        expect($result)->toHaveKey('id');
    });

    test('can create template with document header', function () {
        $mock = new MockHandler([
            new Response(200, [], json_encode(['id' => 'template_101'])),
        ]);

        $handlerStack = HandlerStack::create($mock);
        $client = new Client(['handler' => $handlerStack]);

        $driver = new OfficialDriver($this->config, $client);

        $components = [
            [
                'type' => 'HEADER',
                'format' => 'DOCUMENT',
            ],
            [
                'type' => 'BODY',
                'text' => 'Please review the attached document.',
            ],
        ];

        $result = $driver->createTemplate('test', 'UTILITY', 'en_US', $components);
        expect($result)->toHaveKey('id');
    });

    test('can create template with multiple parameters', function () {
        $mock = new MockHandler([
            new Response(200, [], json_encode(['id' => 'template_202'])),
        ]);

        $handlerStack = HandlerStack::create($mock);
        $client = new Client(['handler' => $handlerStack]);

        $driver = new OfficialDriver($this->config, $client);

        $components = [
            [
                'type' => 'BODY',
                'text' => 'Hello {{1}}, your order {{2}} will arrive on {{3}}.',
            ],
        ];

        $result = $driver->createTemplate('test', 'UTILITY', 'en_US', $components);
        expect($result)->toHaveKey('id');
    });
});

describe('Template Languages', function () {

    test('can create template in different languages', function ($language) {
        $mock = new MockHandler([
            new Response(200, [], json_encode(['id' => 'template_lang'])),
        ]);

        $handlerStack = HandlerStack::create($mock);
        $client = new Client(['handler' => $handlerStack]);

        $driver = new OfficialDriver($this->config, $client);

        $components = [
            ['type' => 'BODY', 'text' => 'Test message'],
        ];

        $result = $driver->createTemplate('test', 'UTILITY', $language, $components);
        expect($result)->toHaveKey('id');
    })->with([
        'en_US',
        'es_ES',
        'fr_FR',
        'de_DE',
        'pt_BR',
        'ar',
        'zh_CN',
    ]);
});
