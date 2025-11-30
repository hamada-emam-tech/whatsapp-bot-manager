# Adding a New WhatsApp Provider Driver

## 📖 Complete Guide to Creating Custom Drivers

This guide will walk you through creating a new WhatsApp provider driver for the WhatsApp Manager package.

---

## 🎯 Overview

The WhatsApp Manager package uses the **Strategy Pattern** to support multiple WhatsApp providers. Each provider is implemented as a "driver" that follows a common interface.

### Current Drivers:

- ✅ **Official** - Meta WhatsApp Business API
- ✅ **Textly** - Textly.io
- ✅ **Ultramsg** - Ultramsg.com
- ✅ **WaPilot** - WaPilot.com

### You Can Add:

- 🔄 **Your Custom Provider**
- 🔄 **Any WhatsApp API Service**

---

## 🚀 Quick Start (5 Steps)

### Step 1: Create Your Driver Class

```php
<?php

declare(strict_types=1);

namespace Emam\WhatsappManager\Drivers;

use Emam\WhatsappManager\Exceptions\WhatsappException;
use Emam\WhatsappManager\Messages\WhatsappMessage;

class YourProviderDriver extends AbstractDriver
{
    /**
     * Send a message via Your Provider API.
     */
    public function send(string $to, WhatsappMessage $message): mixed
    {
        // Your implementation here
    }

    /**
     * Get the driver code.
     */
    public function getCode(): string
    {
        return 'yourprovider';
    }

    /**
     * Get required configuration fields.
     */
    public function getRequiredConfigFields(): array
    {
        return ['api_key', 'instance_id'];
    }

    /**
     * Get optional configuration fields.
     */
    public function getOptionalConfigFields(): array
    {
        return [
            'timeout' => 30,
            'verify_ssl' => true,
        ];
    }

    /**
     * Handle incoming webhook payload.
     */
    public function handleWebhook(array $payload): mixed
    {
        // Your webhook handling logic
    }
}
```

### Step 2: Register Your Driver

Add to `WhatsappManager.php`:

```php
protected function createYourproviderDriver(): Driver
{
    $config = $this->config['drivers']['yourprovider'] ?? [];
    return new YourProviderDriver($config);
}
```

### Step 3: Add Configuration

Add to `config/whatsapp.php`:

```php
'drivers' => [
    'yourprovider' => [
        'api_key' => env('WHATSAPP_YOURPROVIDER_API_KEY'),
        'instance_id' => env('WHATSAPP_YOURPROVIDER_INSTANCE_ID'),
    ],
],
```

### Step 4: Create Tests

```php
<?php

use Emam\WhatsappManager\Drivers\YourProviderDriver;

test('yourprovider driver sends text message', function () {
    // Your tests here
});
```

### Step 5: Use Your Driver

```php
$manager->driver('yourprovider')->send('+1234567890', $message);
```

---

## 📋 Detailed Implementation Guide

### 1. Understanding the Driver Interface

All drivers must implement the `Driver` interface:

```php
interface Driver
{
    public function send(string $to, WhatsappMessage $message): mixed;
    public function getCode(): string;
    public function handleWebhook(array $payload): mixed;
    public function getRequiredConfigFields(): array;
    public function getOptionalConfigFields(): array;
}
```

### 2. Extending AbstractDriver

The `AbstractDriver` provides common functionality:

- ✅ HTTP client (Guzzle)
- ✅ Configuration management
- ✅ Common HTTP methods (GET, POST, PUT, DELETE)
- ✅ Error handling helpers

**Benefits:**

- Less code to write
- Consistent error handling
- Built-in HTTP client
- Configuration helpers

### 3. Implementing the send() Method

This is the core method that sends messages:

```php
public function send(string $to, WhatsappMessage $message): mixed
{
    // 1. Prepare the recipient
    $to = ltrim($to, '+');

    // 2. Get API endpoint
    $url = "https://api.yourprovider.com/send";

    // 3. Build payload based on message type
    $payload = $this->buildPayload($to, $message);

    // 4. Send request
    try {
        $response = $this->post($url, $payload, [
            'Authorization' => 'Bearer ' . $this->getConfigValue('api_key'),
        ]);

        $body = json_decode($response->getBody()->getContents(), true);

        if (isset($body['error'])) {
            throw new WhatsappException("Error: " . $body['error']);
        }

        return $body;

    } catch (\Exception $e) {
        throw new WhatsappException("Failed to send: " . $e->getMessage(), 0, $e);
    }
}

protected function buildPayload(string $to, WhatsappMessage $message): array
{
    $payload = ['to' => $to];

    switch ($message->getType()) {
        case WhatsappMessage::TYPE_TEXT:
            $payload['type'] = 'text';
            $payload['text'] = $message->getText();
            break;

        case WhatsappMessage::TYPE_IMAGE:
            $payload['type'] = 'image';
            $payload['image'] = $message->getMediaUrl() ?? $message->getMediaId();
            if ($message->getCaption()) {
                $payload['caption'] = $message->getCaption();
            }
            break;

        // Add more types as needed
    }

    return $payload;
}
```

### 4. Implementing handleWebhook()

Process incoming webhooks from your provider:

```php
public function handleWebhook(array $payload): mixed
{
    // Parse provider-specific webhook format
    $from = $payload['from'] ?? null;
    $messageId = $payload['message_id'] ?? null;
    $type = $payload['type'] ?? 'text';
    $body = $payload['text'] ?? null;

    return [
        'type' => 'message',
        'messageId' => $messageId,
        'from' => $from,
        'messageType' => $type,
        'body' => $body,
        'raw' => $payload,
    ];
}
```

### 5. Configuration Fields

Define what configuration your driver needs:

```php
public function getRequiredConfigFields(): array
{
    return [
        'api_key',      // Required
        'instance_id',  // Required
    ];
}

public function getOptionalConfigFields(): array
{
    return [
        'timeout' => 30,           // Default timeout
        'verify_ssl' => true,      // SSL verification
        'base_url' => 'https://api.yourprovider.com',
    ];
}
```

---

## 🧪 Testing Your Driver

### Create Test File

`tests/Unit/YourProviderDriverTest.php`:

```php
<?php

use Emam\WhatsappManager\Drivers\YourProviderDriver;
use Emam\WhatsappManager\Messages\WhatsappMessage;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;

test('yourprovider driver sends text message', function () {
    $mock = new MockHandler([
        new Response(200, [], json_encode(['success' => true, 'id' => '123'])),
    ]);

    $handlerStack = HandlerStack::create($mock);
    $client = new Client(['handler' => $handlerStack]);

    $driver = new YourProviderDriver([
        'api_key' => 'test-key',
        'instance_id' => 'test-instance',
    ], $client);

    $message = WhatsappMessage::create('Hello World');
    $response = $driver->send('+1234567890', $message);

    expect($response)->toHaveKey('success');
    expect($response['success'])->toBeTrue();
});

test('yourprovider driver throws exception on error', function () {
    $mock = new MockHandler([
        new Response(400, [], json_encode(['error' => 'Invalid API key'])),
    ]);

    $handlerStack = HandlerStack::create($mock);
    $client = new Client(['handler' => $handlerStack]);

    $driver = new YourProviderDriver([
        'api_key' => 'bad-key',
        'instance_id' => 'test-instance',
    ], $client);

    $message = WhatsappMessage::create('Test');
    $driver->send('+1234567890', $message);
})->throws(\Emam\WhatsappManager\Exceptions\WhatsappException::class);

test('yourprovider driver returns correct code', function () {
    $driver = new YourProviderDriver([]);
    expect($driver->getCode())->toBe('yourprovider');
});

test('yourprovider driver handles webhook payload', function () {
    $driver = new YourProviderDriver([]);

    $payload = [
        'from' => '+1234567890',
        'message_id' => 'msg_123',
        'type' => 'text',
        'text' => 'Hello',
    ];

    $result = $driver->handleWebhook($payload);

    expect($result['type'])->toBe('message');
    expect($result['from'])->toBe('+1234567890');
    expect($result['body'])->toBe('Hello');
});
```

---

## 📦 Complete Driver Template

Use this as a starting point:

```php
<?php

declare(strict_types=1);

namespace Emam\WhatsappManager\Drivers;

use Emam\WhatsappManager\Exceptions\WhatsappException;
use Emam\WhatsappManager\Messages\WhatsappMessage;
use Emam\WhatsappManager\Support\ProviderConfig;

/**
 * YourProvider WhatsApp Driver
 *
 * @see https://docs.yourprovider.com/api
 */
class YourProviderDriver extends AbstractDriver
{
    /**
     * Send a message via YourProvider API.
     */
    public function send(string $to, WhatsappMessage $message): mixed
    {
        $to = ltrim($to, '+');
        $baseUrl = ProviderConfig::getBaseUrl('yourprovider');
        $url = "{$baseUrl}/messages/send";

        $payload = $this->buildPayload($to, $message);

        try {
            $response = $this->post($url, $payload, [
                'Authorization' => 'Bearer ' . $this->getConfigValue('api_key'),
                'X-Instance-ID' => $this->getConfigValue('instance_id'),
            ]);

            $body = json_decode($response->getBody()->getContents(), true);

            if (isset($body['error'])) {
                throw new WhatsappException("YourProvider Error: " . json_encode($body['error']));
            }

            return $body;
        } catch (\Exception $e) {
            throw new WhatsappException("Failed to send via YourProvider: " . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Build message payload.
     */
    protected function buildPayload(string $to, WhatsappMessage $message): array
    {
        $payload = [
            'to' => $to,
            'instance_id' => $this->getConfigValue('instance_id'),
        ];

        switch ($message->getType()) {
            case WhatsappMessage::TYPE_TEXT:
                $payload['type'] = 'text';
                $payload['text'] = $message->getText();
                break;

            case WhatsappMessage::TYPE_IMAGE:
                $payload['type'] = 'image';
                $payload['image'] = $message->getMediaUrl() ?? $message->getMediaId();
                if ($message->getCaption()) {
                    $payload['caption'] = $message->getCaption();
                }
                break;

            // Add more message types as needed
        }

        // Merge raw overrides
        if (!empty($message->getRaw())) {
            $payload = array_merge($payload, $message->getRaw());
        }

        return $payload;
    }

    /**
     * {@inheritDoc}
     */
    public function getCode(): string
    {
        return 'yourprovider';
    }

    /**
     * {@inheritDoc}
     */
    public function getRequiredConfigFields(): array
    {
        return [
            'api_key',
            'instance_id',
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function getOptionalConfigFields(): array
    {
        return [
            'timeout' => 30,
            'verify_ssl' => true,
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function handleWebhook(array $payload): mixed
    {
        // Parse YourProvider webhook format
        $from = $payload['from'] ?? null;
        $messageId = $payload['message_id'] ?? null;
        $type = $payload['type'] ?? 'text';
        $body = $payload['text'] ?? null;

        return [
            'type' => 'message',
            'messageId' => $messageId,
            'from' => $from,
            'messageType' => $type,
            'body' => $body,
            'raw' => $payload,
        ];
    }
}
```

---

## 🔧 Advanced Features

### 1. Add Provider to ProviderConfig

Edit `src/Support/ProviderConfig.php`:

```php
protected static array $baseUrls = [
    'official' => 'https://graph.facebook.com/v18.0',
    'textly' => 'https://api.textly.io/v1',
    'ultramsg' => 'https://api.ultramsg.com',
    'wapilot' => 'https://wapilot.com/api/v1',
    'yourprovider' => 'https://api.yourprovider.com/v1', // Add this
];
```

### 2. Support Template Management (Optional)

Implement `TemplateService` interface:

```php
use Emam\WhatsappManager\Templates\TemplateService;

class YourProviderDriver extends AbstractDriver implements TemplateService
{
    public function getTemplates(int $limit = 100): array
    {
        // Implementation
    }

    public function createTemplate(string $name, string $category, string $language, array $components): array
    {
        // Implementation
    }

    public function deleteTemplate(string $name): bool
    {
        // Implementation
    }
}
```

### 3. Add Media Upload Support (Optional)

```php
public function uploadMedia(string $filePath, string $type = 'image'): array
{
    if (!file_exists($filePath)) {
        throw new WhatsappException("File not found: {$filePath}");
    }

    $url = "{$baseUrl}/media/upload";

    $response = $this->client->request('POST', $url, [
        'headers' => [
            'Authorization' => 'Bearer ' . $this->getConfigValue('api_key'),
        ],
        'multipart' => [
            [
                'name' => 'file',
                'contents' => fopen($filePath, 'r'),
                'filename' => basename($filePath),
            ],
        ],
    ]);

    return json_decode($response->getBody()->getContents(), true);
}
```

---

## ✅ Checklist

Before submitting your driver:

- [ ] Implements `Driver` interface
- [ ] Extends `AbstractDriver`
- [ ] Has `send()` method
- [ ] Has `getCode()` method
- [ ] Has `handleWebhook()` method
- [ ] Has `getRequiredConfigFields()` method
- [ ] Has `getOptionalConfigFields()` method
- [ ] Registered in `WhatsappManager`
- [ ] Added to `ProviderConfig`
- [ ] Has comprehensive tests
- [ ] Tests pass (100%)
- [ ] PHPDoc comments
- [ ] Error handling
- [ ] Configuration documented

---

## 🎓 Best Practices

1. **Follow SOLID Principles**

   - Single Responsibility
   - Open/Closed
   - Liskov Substitution

2. **Use Type Hints**

   - Strict types everywhere
   - Return type declarations

3. **Handle Errors Gracefully**

   - Throw `WhatsappException`
   - Include error details

4. **Write Tests**

   - 100% code coverage
   - Test success and failure cases

5. **Document Everything**
   - PHPDoc for all methods
   - Usage examples

---

## 📚 Resources

- [Driver Interface](../src/Contracts/Driver.php)
- [AbstractDriver](../src/Drivers/AbstractDriver.php)
- [Existing Drivers](../src/Drivers/)
- [Test Examples](../tests/Unit/)

---

## 🤝 Contributing

Want to add your driver to the official package?

1. Fork the repository
2. Create your driver
3. Add tests
4. Submit a pull request

We welcome all contributions!

---

**Happy Coding! 🚀**
