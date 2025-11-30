<?php

use Emam\WhatsappManager\Drivers\OfficialDriver;
use Emam\WhatsappManager\Templates\TemplateBuilder;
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

    $mock = new MockHandler([
        new Response(200, [], json_encode(['id' => 'template_123', 'status' => 'PENDING'])),
    ]);

    $handlerStack = HandlerStack::create($mock);
    $client = new Client(['handler' => $handlerStack]);

    $this->driver = new OfficialDriver($this->config, $client);
});

describe('TemplateBuilder - Basic Functionality', function () {

    test('can create template builder instance', function () {
        $builder = TemplateBuilder::create($this->driver);
        expect($builder)->toBeInstanceOf(TemplateBuilder::class);
    });

    test('can build simple utility template', function () {
        $result = TemplateBuilder::create($this->driver)
            ->utility()
            ->name('test_template')
            ->language('en_US')
            ->body('Hello World')
            ->build();

        expect($result)->toBeArray();
        expect($result)->toHaveKey('id');
    });

    test('can build marketing template', function () {
        $result = TemplateBuilder::create($this->driver)
            ->marketing()
            ->name('summer_sale')
            ->language('en_US')
            ->body('Summer Sale! Get 50% off')
            ->build();

        expect($result)->toBeArray();
    });

    test('can build authentication template', function () {
        $result = TemplateBuilder::create($this->driver)
            ->authentication()
            ->name('otp_code')
            ->language('en_US')
            ->body('Your OTP code is: {{1}}')
            ->build();

        expect($result)->toBeArray();
    });
});

describe('TemplateBuilder - Fluent API', function () {

    test('supports method chaining', function () {
        $builder = TemplateBuilder::create($this->driver)
            ->utility()
            ->name('test')
            ->language('en_US')
            ->body('Test');

        expect($builder)->toBeInstanceOf(TemplateBuilder::class);
    });

    test('can chain all methods', function () {
        $result = TemplateBuilder::create($this->driver)
            ->utility()
            ->name('complete_template')
            ->language('en_US')
            ->header('Welcome!', 'text')
            ->body('Hello {{1}}, your order {{2}} is ready')
            ->footer('Thank you!')
            ->quickReplyButton('Confirm')
            ->quickReplyButton('Cancel')
            ->build();

        expect($result)->toBeArray();
    });
});

describe('TemplateBuilder - Components', function () {

    test('can add text header', function () {
        $result = TemplateBuilder::create($this->driver)
            ->utility()
            ->name('test')
            ->language('en_US')
            ->header('Order Confirmation', 'text')
            ->body('Your order is confirmed')
            ->build();

        expect($result)->toBeArray();
    });

    test('can add image header', function () {
        $result = TemplateBuilder::create($this->driver)
            ->marketing()
            ->name('test')
            ->language('en_US')
            ->header('', 'image')
            ->body('Check out our new product!')
            ->build();

        expect($result)->toBeArray();
    });

    test('can add video header', function () {
        $result = TemplateBuilder::create($this->driver)
            ->marketing()
            ->name('test')
            ->language('en_US')
            ->header('', 'video')
            ->body('Watch our latest video')
            ->build();

        expect($result)->toBeArray();
    });

    test('can add document header', function () {
        $result = TemplateBuilder::create($this->driver)
            ->utility()
            ->name('test')
            ->language('en_US')
            ->header('', 'document')
            ->body('Please review the document')
            ->build();

        expect($result)->toBeArray();
    });

    test('can add footer', function () {
        $result = TemplateBuilder::create($this->driver)
            ->utility()
            ->name('test')
            ->language('en_US')
            ->body('Test message')
            ->footer('Powered by MyCompany')
            ->build();

        expect($result)->toBeArray();
    });
});

describe('TemplateBuilder - Buttons', function () {

    test('can add quick reply button', function () {
        $result = TemplateBuilder::create($this->driver)
            ->utility()
            ->name('test')
            ->language('en_US')
            ->body('Confirm your appointment?')
            ->quickReplyButton('Yes')
            ->quickReplyButton('No')
            ->build();

        expect($result)->toBeArray();
    });

    test('can add url button', function () {
        $result = TemplateBuilder::create($this->driver)
            ->marketing()
            ->name('test')
            ->language('en_US')
            ->body('Visit our website')
            ->urlButton('Shop Now', 'https://example.com')
            ->build();

        expect($result)->toBeArray();
    });

    test('can add phone button', function () {
        $result = TemplateBuilder::create($this->driver)
            ->utility()
            ->name('test')
            ->language('en_US')
            ->body('Need help?')
            ->phoneButton('Call Support', '+1234567890')
            ->build();

        expect($result)->toBeArray();
    });

    test('can add multiple button types', function () {
        $result = TemplateBuilder::create($this->driver)
            ->utility()
            ->name('test')
            ->language('en_US')
            ->body('How can we help?')
            ->quickReplyButton('FAQ')
            ->phoneButton('Call Us', '+1234567890')
            ->urlButton('Visit Site', 'https://example.com')
            ->build();

        expect($result)->toBeArray();
    });
});

describe('TemplateBuilder - Validation', function () {

    test('throws exception when name is missing', function () {
        TemplateBuilder::create($this->driver)
            ->utility()
            ->language('en_US')
            ->body('Test')
            ->build();
    })->throws(InvalidArgumentException::class, 'Template name is required');

    test('throws exception when category is missing', function () {
        TemplateBuilder::create($this->driver)
            ->name('test')
            ->language('en_US')
            ->body('Test')
            ->build();
    })->throws(InvalidArgumentException::class, 'Template category is required');

    test('throws exception when language is missing', function () {
        TemplateBuilder::create($this->driver)
            ->utility()
            ->name('test')
            ->body('Test')
            ->build();
    })->throws(InvalidArgumentException::class, 'Template language is required');

    test('throws exception when body is missing', function () {
        TemplateBuilder::create($this->driver)
            ->utility()
            ->name('test')
            ->language('en_US')
            ->build();
    })->throws(InvalidArgumentException::class, 'Body component is required');

    test('throws exception for invalid template name format', function () {
        TemplateBuilder::create($this->driver)
            ->utility()
            ->name('Invalid-Name-With-Dashes')
            ->language('en_US')
            ->body('Test')
            ->build();
    })->throws(InvalidArgumentException::class, 'Template name must contain only lowercase letters');

    test('throws exception for invalid header format', function () {
        TemplateBuilder::create($this->driver)
            ->utility()
            ->name('test')
            ->language('en_US')
            ->header('Test', 'INVALID_FORMAT')
            ->body('Test')
            ->build();
    })->throws(InvalidArgumentException::class, 'Invalid header format');

    test('throws exception for empty body', function () {
        TemplateBuilder::create($this->driver)
            ->utility()
            ->name('test')
            ->language('en_US')
            ->body('')
            ->build();
    })->throws(InvalidArgumentException::class, 'Body text cannot be empty');

    test('throws exception for footer exceeding 60 characters', function () {
        TemplateBuilder::create($this->driver)
            ->utility()
            ->name('test')
            ->language('en_US')
            ->body('Test')
            ->footer(str_repeat('a', 61))
            ->build();
    })->throws(InvalidArgumentException::class, 'Footer text must be 60 characters or less');

    test('throws exception for button text exceeding 25 characters', function () {
        TemplateBuilder::create($this->driver)
            ->utility()
            ->name('test')
            ->language('en_US')
            ->body('Test')
            ->quickReplyButton(str_repeat('a', 26))
            ->build();
    })->throws(InvalidArgumentException::class, 'Button text must be 25 characters or less');

    test('throws exception when exceeding 10 buttons', function () {
        $builder = TemplateBuilder::create($this->driver)
            ->utility()
            ->name('test')
            ->language('en_US')
            ->body('Test');

        for ($i = 1; $i <= 11; $i++) {
            $builder->quickReplyButton("Button $i");
        }

        $builder->build();
    })->throws(InvalidArgumentException::class, 'Maximum 10 buttons allowed');
});

describe('TemplateBuilder - Parameters', function () {

    test('can create template with single parameter', function () {
        $result = TemplateBuilder::create($this->driver)
            ->utility()
            ->name('test')
            ->language('en_US')
            ->body('Hello {{1}}')
            ->build();

        expect($result)->toBeArray();
    });

    test('can create template with multiple parameters', function () {
        $result = TemplateBuilder::create($this->driver)
            ->utility()
            ->name('test')
            ->language('en_US')
            ->body('Hello {{1}}, your order {{2}} will arrive on {{3}}')
            ->build();

        expect($result)->toBeArray();
    });

    test('can create template with parameter in URL button', function () {
        $result = TemplateBuilder::create($this->driver)
            ->marketing()
            ->name('test')
            ->language('en_US')
            ->body('Track your order')
            ->urlButton('Track', 'https://example.com/track/{{1}}')
            ->build();

        expect($result)->toBeArray();
    });
});

describe('TemplateBuilder - Languages', function () {

    test('can create template in different languages', function ($language) {
        $result = TemplateBuilder::create($this->driver)
            ->utility()
            ->name('test')
            ->language($language)
            ->body('Test message')
            ->build();

        expect($result)->toBeArray();
    })->with([
        'en_US',
        'es_ES',
        'fr_FR',
        'de_DE',
        'pt_BR',
        'ar',
        'zh_CN',
        'ja',
        'ko',
    ]);
});

describe('TemplateBuilder - toArray Method', function () {

    test('can convert builder to array', function () {
        $builder = TemplateBuilder::create($this->driver)
            ->utility()
            ->name('test_template')
            ->language('en_US')
            ->body('Test message');

        $array = $builder->toArray();

        expect($array)->toBeArray();
        expect($array)->toHaveKey('name');
        expect($array)->toHaveKey('category');
        expect($array)->toHaveKey('language');
        expect($array)->toHaveKey('components');
        expect($array['name'])->toBe('test_template');
        expect($array['category'])->toBe('UTILITY');
        expect($array['language'])->toBe('en_US');
    });

    test('toArray includes all components', function () {
        $builder = TemplateBuilder::create($this->driver)
            ->utility()
            ->name('test')
            ->language('en_US')
            ->header('Header', 'text')
            ->body('Body')
            ->footer('Footer')
            ->quickReplyButton('Button');

        $array = $builder->toArray();

        expect($array['components'])->toHaveCount(4); // header, body, footer, buttons
    });
});
