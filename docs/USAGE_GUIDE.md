# WhatsApp Manager - Complete Usage Guide

## 📖 Table of Contents

1. [Installation & Setup](#installation--setup)
2. [Basic Usage](#basic-usage)
3. [Message Types](#message-types)
4. [Interactive Messages](#interactive-messages)
5. [Template Management](#template-management)
6. [Media Management](#media-management)
7. [Webhook Handling](#webhook-handling)
8. [Bot Engine](#bot-engine)
9. [Advanced Features](#advanced-features)
10. [Troubleshooting](#troubleshooting)

---

## Installation & Setup

### 1. Install via Composer

```bash
composer require emam/whatsapp-manager
```

### 2. Publish Configuration

```bash
php vendor/bin/publish.php config
```

This creates `config/whatsapp.php` in your project.

### 3. Configure Environment Variables

Add to your `.env` file:

```env
WHATSAPP_DRIVER=official
WHATSAPP_OFFICIAL_TOKEN=your_access_token
WHATSAPP_OFFICIAL_PHONE_ID=your_phone_number_id
WHATSAPP_OFFICIAL_BUSINESS_ACCOUNT_ID=your_waba_id
WHATSAPP_OFFICIAL_VERIFY_TOKEN=your_verify_token
WHATSAPP_OFFICIAL_APP_SECRET=your_app_secret
```

### 4. Initialize Manager

```php
use Emam\WhatsappManager\Config\ConfigManager;
use Emam\WhatsappManager\WhatsappManager;

$config = new ConfigManager(require 'config/whatsapp.php');
$manager = new WhatsappManager($config->all());
```

---

## Basic Usage

### Send a Simple Text Message

```php
use Emam\WhatsappManager\Messages\WhatsappMessage;

$message = WhatsappMessage::create('Hello, World!');
$response = $manager->driver()->send('+1234567890', $message);
```

### Send Text with URL Preview

```php
$message = WhatsappMessage::create('Check out https://example.com')
    ->raw(['preview_url' => true]);

$manager->driver()->send('+1234567890', $message);
```

### Send with Emojis

```php
$message = WhatsappMessage::create('Great job! 🎉👏');
$manager->driver()->send('+1234567890', $message);
```

---

## Message Types

### 1. Image Messages

#### Send Image via URL

```php
$message = WhatsappMessage::create()
    ->image('https://example.com/image.png', 'Check this image!');

$manager->driver()->send('+1234567890', $message);
```

#### Upload and Send Image

```php
$driver = $manager->driver('official');

// Upload image
$upload = $driver->uploadMedia('/path/to/image.jpg', 'image');
$mediaId = $upload['id'];

// Send using media ID
$message = WhatsappMessage::create()
    ->image($mediaId, 'Uploaded image');

$driver->send('+1234567890', $message);
```

### 2. Audio Messages

```php
// Via URL
$message = WhatsappMessage::create()
    ->audio('https://example.com/audio.mp3');

// Via uploaded file
$upload = $driver->uploadMedia('/path/to/audio.mp3', 'audio');
$message = WhatsappMessage::create()->audio($upload['id']);
```

### 3. Video Messages

```php
$message = WhatsappMessage::create()
    ->video('https://example.com/video.mp4', 'Watch this!');

$manager->driver()->send('+1234567890', $message);
```

### 4. Document Messages

```php
$message = WhatsappMessage::create()
    ->document(
        'https://example.com/document.pdf',
        'Important document',
        'contract.pdf' // filename
    );

$manager->driver()->send('+1234567890', $message);
```

### 5. Sticker Messages

```php
$message = WhatsappMessage::create()
    ->sticker('https://example.com/sticker.webp');

$manager->driver()->send('+1234567890', $message);
```

### 6. Location Messages

```php
$message = WhatsappMessage::create()
    ->location(
        25.2048,           // latitude
        55.2708,           // longitude
        'Burj Khalifa',    // name (optional)
        'Dubai, UAE'       // address (optional)
    );

$manager->driver()->send('+1234567890', $message);
```

### 7. Contact Messages

```php
$contacts = [
    [
        'name' => [
            'formatted_name' => 'John Doe',
            'first_name' => 'John',
            'last_name' => 'Doe'
        ],
        'phones' => [
            [
                'phone' => '+1234567890',
                'type' => 'MOBILE'
            ]
        ],
        'emails' => [
            [
                'email' => 'john@example.com',
                'type' => 'WORK'
            ]
        ]
    ]
];

$message = WhatsappMessage::create()->contacts($contacts);
$manager->driver()->send('+1234567890', $message);
```

### 8. Reaction Messages

```php
// React with thumbs up
$message = WhatsappMessage::create()
    ->reaction('wamid.HBgMNTczMTM3MTgxOTA4...', '👍');

$manager->driver()->send('+1234567890', $message);

// Remove reaction (send empty emoji)
$message = WhatsappMessage::create()
    ->reaction('wamid.HBgMNTczMTM3MTgxOTA4...', '');
```

### 9. Reply to Messages

```php
$message = WhatsappMessage::create('This is a reply to your message')
    ->reply('wamid.HBgMNTczMTM3MTgxOTA4...');

$manager->driver()->send('+1234567890', $message);
```

---

## Interactive Messages

### 1. Button Messages

```php
$manager->sendButtonMessage('phone_number_id')
    ->to('+1234567890')
    ->withBody('Do you confirm your appointment for tomorrow at 3 PM?')
    ->addButton('confirm', '✅ Confirm')
    ->addButton('reschedule', '🔄 Reschedule')
    ->addButton('cancel', '❌ Cancel')
    ->withFooter('Please select an option')
    ->send();
```

#### With Header

```php
// Text header
$manager->sendButtonMessage('phone_number_id')
    ->to('+1234567890')
    ->withHeader('Appointment Reminder', 'text')
    ->withBody('Your appointment is tomorrow')
    ->addButton('confirm', 'Confirm')
    ->send();

// Image header
$manager->sendButtonMessage('phone_number_id')
    ->to('+1234567890')
    ->withHeader('https://example.com/header.jpg', 'image')
    ->withBody('Check out our new product!')
    ->addButton('buy', 'Buy Now')
    ->send();
```

#### As Reply

```php
$manager->sendButtonMessage('phone_number_id')
    ->to('+1234567890')
    ->withBody('Would you like to continue?')
    ->addButton('yes', 'Yes')
    ->addButton('no', 'No')
    ->inReplyTo('wamid.HBg...')
    ->send();
```

### 2. List Messages

```php
$manager->sendListMessage('phone_number_id')
    ->to('+1234567890')
    ->withButtonText('View Menu')
    ->withBody('Select your favorite dish:')
    ->withHeader('Restaurant Menu')
    ->withFooter('Swipe to see all options')
    ->startSection('Main Dishes')
        ->addRow('pasta', 'Pasta Carbonara', '$12.99')
        ->addRow('pizza', 'Margherita Pizza', '$10.99')
        ->addRow('burger', 'Classic Burger', '$8.99')
    ->endSection()
    ->startSection('Desserts')
        ->addRow('tiramisu', 'Tiramisu', '$6.99')
        ->addRow('cheesecake', 'Cheesecake', '$5.99')
    ->endSection()
    ->send();
```

#### Multiple Sections Example

```php
$builder = $manager->sendListMessage('phone_number_id')
    ->to('+1234567890')
    ->withButtonText('Select Service')
    ->withBody('Choose a service category:');

// Section 1: Consultations
$builder->startSection('Consultations')
    ->addRow('general', 'General Consultation', '30 min - $50')
    ->addRow('specialist', 'Specialist Consultation', '60 min - $100')
    ->endSection();

// Section 2: Treatments
$builder->startSection('Treatments')
    ->addRow('basic', 'Basic Treatment', 'Single session')
    ->addRow('premium', 'Premium Treatment', 'Includes follow-up')
    ->endSection();

// Section 3: Emergency
$builder->startSection('Emergency')
    ->addRow('urgent', 'Urgent Care', 'Available 24/7')
    ->endSection();

$builder->send();
```

---

## Template Management

### 1. Get All Templates

```php
$driver = $manager->driver('official');
$templates = $driver->getTemplates(100); // limit

foreach ($templates as $template) {
    echo "Name: " . $template['name'] . "\n";
    echo "Status: " . $template['status'] . "\n";
    echo "Language: " . $template['language'] . "\n";
}
```

### 2. Create a Template

#### Utility Template

```php
$template = $driver->createTemplate(
    'order_confirmation',
    'UTILITY',
    'en_US',
    [
        [
            'type' => 'HEADER',
            'format' => 'TEXT',
            'text' => 'Order Confirmation'
        ],
        [
            'type' => 'BODY',
            'text' => 'Your order {{1}} has been confirmed. Estimated delivery: {{2}}.'
        ],
        [
            'type' => 'FOOTER',
            'text' => 'Thank you for your order!'
        ],
        [
            'type' => 'BUTTONS',
            'buttons' => [
                [
                    'type' => 'QUICK_REPLY',
                    'text' => 'Track Order'
                ]
            ]
        ]
    ]
);
```

#### Marketing Template with Image

```php
$template = $driver->createTemplate(
    'summer_sale',
    'MARKETING',
    'en_US',
    [
        [
            'type' => 'HEADER',
            'format' => 'IMAGE'
        ],
        [
            'type' => 'BODY',
            'text' => 'Summer Sale! Get {{1}}% off on all items. Use code: {{2}}'
        ],
        [
            'type' => 'FOOTER',
            'text' => 'Valid until end of month'
        ],
        [
            'type' => 'BUTTONS',
            'buttons' => [
                [
                    'type' => 'URL',
                    'text' => 'Shop Now',
                    'url' => 'https://example.com/sale'
                ]
            ]
        ]
    ]
);
```

### 3. Send Template Message

```php
$message = WhatsappMessage::create()
    ->template('order_confirmation', 'en_US', [
        [
            'type' => 'body',
            'parameters' => [
                ['type' => 'text', 'text' => '12345'],
                ['type' => 'text', 'text' => 'Tomorrow 3 PM']
            ]
        ]
    ]);

$driver->send('+1234567890', $message);
```

### 4. Delete a Template

```php
$success = $driver->deleteTemplate('order_confirmation');

if ($success) {
    echo "Template deleted successfully!";
}
```

---

## Media Management

### Upload Media

```php
$driver = $manager->driver('official');

// Upload image
$result = $driver->uploadMedia('/path/to/image.jpg', 'image');
$mediaId = $result['id'];

// Upload video
$result = $driver->uploadMedia('/path/to/video.mp4', 'video');

// Upload document
$result = $driver->uploadMedia('/path/to/document.pdf', 'document');

// Upload audio
$result = $driver->uploadMedia('/path/to/audio.mp3', 'audio');
```

### Download Media

```php
// Get media binary content
$content = $driver->downloadMedia('media_id');

// Save to file
file_put_contents('/path/to/save/file.jpg', $content);

// Or stream to browser
header('Content-Type: image/jpeg');
echo $content;
```

---

## Webhook Handling

### Setup Webhook Validation

```php
use Emam\WhatsappManager\Webhook\WebhookValidator;

$validator = new WebhookValidator($config->all());

try {
    // Validate incoming webhook
    $validator->validate(
        $_SERVER['REQUEST_URI'],
        $_GET,
        json_decode(file_get_contents('php://input'), true),
        getallheaders()
    );

    // Process webhook
    $payload = json_decode(file_get_contents('php://input'), true);
    $result = $manager->driver()->handleWebhook($payload);

    if ($result['type'] === 'message') {
        $from = $result['from'];
        $body = $result['body'];
        $messageType = $result['messageType'];

        // Handle message
        echo "Received {$messageType} from {$from}: {$body}";
    }

    http_response_code(200);

} catch (\Exception $e) {
    http_response_code(403);
    echo $e->getMessage();
}
```

### Laravel Example

```php
// routes/api.php
Route::post('/webhook/whatsapp', function (Request $request) {
    $validator = new WebhookValidator(config('whatsapp'));

    $validator->validate(
        $request->getRequestUri(),
        $request->query->all(),
        $request->all(),
        $request->headers->all()
    );

    $result = app(WhatsappManager::class)
        ->driver()
        ->handleWebhook($request->all());

    // Dispatch job to process message
    ProcessWhatsappMessage::dispatch($result);

    return response()->json(['status' => 'ok']);
});
```

---

## Bot Engine

### Create a Simple Bot

```php
use Emam\WhatsappManager\Bot\BotEngine;
use Emam\WhatsappManager\Bot\Matchers\ExactMatcher;
use Emam\WhatsappManager\Bot\Actions\ReplyTextAction;

$bot = new BotEngine($manager);

// Register handlers
$bot->register(new class implements HandlerInterface {
    public function getMatcher(): MatcherInterface {
        return new ExactMatcher('hello');
    }

    public function getAction(): ActionInterface {
        return new ReplyTextAction('Hello! How can I help you?');
    }
});

// Process incoming webhook
$payload = json_decode(file_get_contents('php://input'), true);
$bot->process($payload);
```

---

## Advanced Features

### Using Multiple Drivers

```php
// Send via Official driver
$manager->driver('official')->send('+1234567890', $message);

// Send via Textly
$manager->driver('textly')->send('+1234567890', $message);

// Send via default driver
$manager->driver()->send('+1234567890', $message);
```

### Custom Driver

```php
use Emam\WhatsappManager\Contracts\Driver;

class MyCustomDriver implements Driver {
    // Implement required methods
}

$manager->extend('custom', function($config) {
    return new MyCustomDriver($config['drivers']['custom']);
});

// Use custom driver
$manager->driver('custom')->send('+1234567890', $message);
```

---

## Troubleshooting

### Common Issues

#### 1. "Configuration 'business_account_id' is required"

**Solution**: Add WABA ID to your config for template management:

```env
WHATSAPP_OFFICIAL_BUSINESS_ACCOUNT_ID=your_waba_id
```

#### 2. "Maximum 3 buttons allowed"

**Solution**: Button messages support max 3 buttons. Use list messages for more options.

#### 3. "Section not ended"

**Solution**: Always call `endSection()` before `send()`:

```php
$builder->startSection('Title')
    ->addRow('id', 'Title')
    ->endSection() // Don't forget this!
    ->send();
```

#### 4. Webhook validation fails

**Solution**: Ensure your `app_secret` is correctly configured:

```env
WHATSAPP_OFFICIAL_APP_SECRET=your_app_secret
```

### Debug Mode

Enable detailed error messages:

```php
try {
    $manager->driver()->send('+1234567890', $message);
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Trace: " . $e->getTraceAsString();
}
```

---

## Best Practices

1. **Always validate phone numbers** before sending
2. **Use environment variables** for sensitive data
3. **Implement webhook validation** for security
4. **Handle exceptions** gracefully
5. **Test with WhatsApp test numbers** before production
6. **Follow WhatsApp's rate limits** and policies
7. **Use templates** for bulk messaging
8. **Cache uploaded media IDs** to avoid re-uploading

---

## Support

- 📧 Email: hamada.emam.tech@gmail.com
- 🐛 Issues: [GitHub Issues](https://github.com/emam/whatsapp-manager/issues)
- 📖 Docs: [Full Documentation](https://github.com/emam/whatsapp-manager)

---

**Happy Coding! 🚀**
