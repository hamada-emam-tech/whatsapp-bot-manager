#!/usr/bin/env php
<?php

/**
 * WhatsApp Manager - Driver Generator
 * 
 * This CLI tool generates a new driver scaffold for WhatsApp providers.
 * 
 * Usage:
 *   php bin/generate-driver.php ProviderName
 * 
 * Example:
 *   php bin/generate-driver.php Twilio
 */

if (php_sapi_name() !== 'cli') {
    exit('This script must be run from the command line.');
}

// Get provider name from arguments
$providerName = $argv[1] ?? null;

if (!$providerName) {
    echo "❌ Error: Provider name is required\n\n";
    echo "Usage: php bin/generate-driver.php ProviderName\n";
    echo "Example: php bin/generate-driver.php Twilio\n";
    exit(1);
}

// Validate provider name
if (!preg_match('/^[A-Z][a-zA-Z0-9]+$/', $providerName)) {
    echo "❌ Error: Provider name must start with uppercase and contain only letters and numbers\n";
    echo "Example: Twilio, MessageBird, Vonage\n";
    exit(1);
}

$driverName = $providerName . 'Driver';
$driverCode = strtolower($providerName);

echo "🚀 Generating driver for: {$providerName}\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

// 1. Generate Driver Class
$driverPath = __DIR__ . "/../src/Drivers/{$driverName}.php";
$driverContent = <<<PHP
<?php

declare(strict_types=1);

namespace Emam\\WhatsappManager\\Drivers;

use Emam\\WhatsappManager\\Exceptions\\WhatsappException;
use Emam\\WhatsappManager\\Messages\\WhatsappMessage;
use Emam\\WhatsappManager\\Support\\ProviderConfig;

/**
 * {$providerName} WhatsApp Driver
 * 
 * @see https://docs.{$driverCode}.com/api (Update with actual documentation URL)
 */
class {$driverName} extends AbstractDriver
{
    /**
     * Send a message via {$providerName} API.
     *
     * @param string \$to
     * @param WhatsappMessage \$message
     * @return mixed
     * @throws WhatsappException
     */
    public function send(string \$to, WhatsappMessage \$message): mixed
    {
        \$to = ltrim(\$to, '+');
        \$baseUrl = ProviderConfig::getBaseUrl('{$driverCode}');
        \$url = "{\$baseUrl}/messages/send"; // Update with actual endpoint

        \$payload = \$this->buildPayload(\$to, \$message);

        try {
            \$response = \$this->post(\$url, \$payload, [
                'Authorization' => 'Bearer ' . \$this->getConfigValue('api_key'),
                // Add other headers as needed
            ]);

            \$body = json_decode(\$response->getBody()->getContents(), true);

            if (isset(\$body['error'])) {
                throw new WhatsappException("{$providerName} Error: " . json_encode(\$body['error']));
            }

            return \$body;
        } catch (\\Exception \$e) {
            throw new WhatsappException("Failed to send via {$providerName}: " . \$e->getMessage(), 0, \$e);
        }
    }

    /**
     * Build message payload for {$providerName} API.
     */
    protected function buildPayload(string \$to, WhatsappMessage \$message): array
    {
        \$payload = ['to' => \$to];

        switch (\$message->getType()) {
            case WhatsappMessage::TYPE_TEXT:
                \$payload['type'] = 'text';
                \$payload['text'] = \$message->getText();
                break;

            case WhatsappMessage::TYPE_IMAGE:
                \$payload['type'] = 'image';
                \$payload['image'] = \$message->getMediaUrl() ?? \$message->getMediaId();
                if (\$message->getCaption()) {
                    \$payload['caption'] = \$message->getCaption();
                }
                break;

            // TODO: Add more message types as needed
        }

        // Merge raw overrides
        if (!empty(\$message->getRaw())) {
            \$payload = array_merge(\$payload, \$message->getRaw());
        }

        return \$payload;
    }

    /**
     * {@inheritDoc}
     */
    public function getCode(): string
    {
        return '{$driverCode}';
    }

    /**
     * {@inheritDoc}
     */
    public function getRequiredConfigFields(): array
    {
        return [
            'api_key',
            // Add other required fields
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
            // Add other optional fields
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function handleWebhook(array \$payload): mixed
    {
        // TODO: Parse {$providerName} webhook format
        \$from = \$payload['from'] ?? null;
        \$messageId = \$payload['message_id'] ?? null;
        \$type = \$payload['type'] ?? 'text';
        \$body = \$payload['text'] ?? null;

        return [
            'type' => 'message',
            'messageId' => \$messageId,
            'from' => \$from,
            'messageType' => \$type,
            'body' => \$body,
            'raw' => \$payload,
        ];
    }
}

PHP;

file_put_contents($driverPath, $driverContent);
echo "✅ Created driver class: src/Drivers/{$driverName}.php\n";

// 2. Generate Test File
$testPath = __DIR__ . "/../tests/Unit/{$driverName}Test.php";
$testContent = <<<PHP
<?php

use Emam\\WhatsappManager\\Drivers\\{$driverName};
use Emam\\WhatsappManager\\Messages\\WhatsappMessage;
use Emam\\WhatsappManager\\Exceptions\\WhatsappException;
use GuzzleHttp\\Client;
use GuzzleHttp\\Handler\\MockHandler;
use GuzzleHttp\\HandlerStack;
use GuzzleHttp\\Psr7\\Response;

test('{$driverCode} driver sends text message', function () {
    \$mock = new MockHandler([
        new Response(200, [], json_encode(['success' => true, 'id' => 'msg_123'])),
    ]);

    \$handlerStack = HandlerStack::create(\$mock);
    \$client = new Client(['handler' => \$handlerStack]);

    \$driver = new {$driverName}([
        'api_key' => 'test-api-key',
    ], \$client);

    \$message = WhatsappMessage::create('Hello World');
    \$response = \$driver->send('+1234567890', \$message);

    expect(\$response)->toHaveKey('success');
    expect(\$response['success'])->toBeTrue();
});

test('{$driverCode} driver throws exception on error', function () {
    \$mock = new MockHandler([
        new Response(400, [], json_encode(['error' => 'Invalid API key'])),
    ]);

    \$handlerStack = HandlerStack::create(\$mock);
    \$client = new Client(['handler' => \$handlerStack]);

    \$driver = new {$driverName}([
        'api_key' => 'bad-key',
    ], \$client);

    \$message = WhatsappMessage::create('Test');
    \$driver->send('+1234567890', \$message);
})->throws(WhatsappException::class);

test('{$driverCode} driver returns correct code', function () {
    \$driver = new {$driverName}([]);
    expect(\$driver->getCode())->toBe('{$driverCode}');
});

test('{$driverCode} driver handles webhook payload', function () {
    \$driver = new {$driverName}([]);

    \$payload = [
        'from' => '+1234567890',
        'message_id' => 'msg_123',
        'type' => 'text',
        'text' => 'Hello',
    ];

    \$result = \$driver->handleWebhook(\$payload);

    expect(\$result['type'])->toBe('message');
    expect(\$result['from'])->toBe('+1234567890');
    expect(\$result['body'])->toBe('Hello');
});

PHP;

file_put_contents($testPath, $testContent);
echo "✅ Created test file: tests/Unit/{$driverName}Test.php\n";

// 3. Generate instructions
echo "\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "✨ Driver scaffold generated successfully!\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

echo "📝 Next Steps:\n\n";

echo "1️⃣  Register driver in WhatsappManager.php:\n";
echo "   Add this method to src/WhatsappManager.php:\n\n";
echo "   protected function create{$providerName}Driver(): Driver\n";
echo "   {\n";
echo "       \$config = \$this->config['drivers']['{$driverCode}'] ?? [];\n";
echo "       return new {$driverName}(\$config);\n";
echo "   }\n\n";

echo "2️⃣  Add to ProviderConfig.php:\n";
echo "   Edit src/Support/ProviderConfig.php:\n\n";
echo "   protected static array \$baseUrls = [\n";
echo "       // ...\n";
echo "       '{$driverCode}' => 'https://api.{$driverCode}.com/v1',\n";
echo "   ];\n\n";

echo "3️⃣  Add configuration:\n";
echo "   Edit config/whatsapp.php:\n\n";
echo "   'drivers' => [\n";
echo "       '{$driverCode}' => [\n";
echo "           'api_key' => env('WHATSAPP_{$providerName}_API_KEY'),\n";
echo "       ],\n";
echo "   ],\n\n";

echo "4️⃣  Update .env file:\n\n";
echo "   WHATSAPP_{$providerName}_API_KEY=your_api_key_here\n\n";

echo "5️⃣  Implement driver logic:\n";
echo "   - Update buildPayload() method\n";
echo "   - Update handleWebhook() method\n";
echo "   - Add required/optional config fields\n";
echo "   - Refer to {$providerName} API documentation\n\n";

echo "6️⃣  Run tests:\n\n";
echo "   php vendor/bin/pest tests/Unit/{$driverName}Test.php\n\n";

echo "7️⃣  Use your driver:\n\n";
echo "   \$manager->driver('{$driverCode}')->send('+1234567890', \$message);\n\n";

echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "📚 Documentation: docs/ADDING_NEW_DRIVER.md\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

echo "🎉 Happy coding!\n";

PHP;

file_put_contents(__DIR__ . '/generate-driver.php', $testContent);
echo "✅ Created generator script: bin/generate-driver.php\n";
