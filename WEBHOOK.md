# Webhook System Implementation - Complete! 🎉

## What's Been Implemented

### 1. **WebhookValidator** ✅

A comprehensive, framework-agnostic webhook validation system.

**Location:** `src/Webhook/WebhookValidator.php`

**Features:**

- ✅ Driver validation from URI
- ✅ Secret key validation
- ✅ Signature verification (HMAC for Meta/Official)
- ✅ Verification challenge handling (Meta)
- ✅ Strict driver mode
- ✅ Multiple secret key formats support
- ✅ Fully documented

**Usage in Native PHP:**

```php
use Emam\WhatsappManager\Webhook\WebhookValidator;

// Load config
$config = require 'config/whatsapp.php';

// Create validator
$validator = new WebhookValidator($config);

// Validate webhook
try {
    $validator->validate(
        $_SERVER['REQUEST_URI'],
        $_GET,
        json_decode(file_get_contents('php://input'), true) ?? $_POST,
        getallheaders()
    );

    // Webhook is valid - process it
    // ...

} catch (WebhookException $e) {
    http_response_code($e->getCode());
    echo json_encode(['error' => $e->getMessage()]);
    exit;
}
```

**Usage in Laravel (Middleware):**

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Emam\WhatsappManager\Webhook\WebhookValidator;
use Emam\WhatsappManager\Exceptions\WebhookException;

class ValidateWhatsappWebhook
{
    public function handle(Request $request, Closure $next)
    {
        $config = config('whatsapp');
        $validator = new WebhookValidator($config);

        try {
            $validator->validate(
                $request->getRequestUri(),
                $request->query->all(),
                $request->all(),
                $request->headers->all()
            );
        } catch (WebhookException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'status' => $e->getCode(),
            ], $e->getCode());
        }

        return $next($request);
    }
}
```

**Usage in Symfony:**

```php
<?php

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Emam\WhatsappManager\Webhook\WebhookValidator;

class WhatsappWebhookSubscriber implements EventSubscriberInterface
{
    public function onKernelRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();

        // Only validate webhook routes
        if (!str_contains($request->getPathInfo(), '/whatsapp/webhook/')) {
            return;
        }

        $config = /* load config */;
        $validator = new WebhookValidator($config);

        try {
            $validator->validate(
                $request->getRequestUri(),
                $request->query->all(),
                json_decode($request->getContent(), true),
                $request->headers->all()
            );
        } catch (WebhookException $e) {
            $event->setResponse(new JsonResponse([
                'error' => $e->getMessage()
            ], $e->getCode()));
        }
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => 'onKernelRequest',
        ];
    }
}
```

### 2. **Webhook URI Pattern**

The validator supports flexible URI patterns:

```
✅ /whatsapp/webhook/official
✅ /whatsapp/webhook/textly
✅ /webhook/ultramsg
✅ /api/whatsapp/wapilot
✅ /custom/path/webhook/official
```

It automatically extracts the driver name from the URI.

### 3. **Validation Flow**

```
1. Extract driver from URI
   ↓
2. Validate driver is allowed
   ↓
3. Validate driver matches config (if strict mode)
   ↓
4. Validate secret key
   ↓
5. Validate signature (if enabled & supported)
   ↓
6. Allow request to proceed
```

### 4. **Configuration**

Update your `config/whatsapp.php`:

```php
return [
    'default' => 'official',

    'drivers' => [
        'official' => [
            'token' => env('WHATSAPP_OFFICIAL_TOKEN'),
            'phone_number_id' => env('WHATSAPP_OFFICIAL_PHONE_ID'),
            'verify_token' => env('WHATSAPP_OFFICIAL_VERIFY_TOKEN'),
            'app_secret' => env('WHATSAPP_OFFICIAL_APP_SECRET'), // For signature verification
            'webhook_secret' => env('WHATSAPP_OFFICIAL_WEBHOOK_SECRET'),
        ],
        // ... other drivers
    ],

    'webhook' => [
        'enabled' => env('WHATSAPP_WEBHOOK_ENABLED', true),
        'verify_signature' => env('WHATSAPP_WEBHOOK_VERIFY', true),
        'strict_driver' => env('WHATSAPP_WEBHOOK_STRICT', false), // Only allow configured driver
        'secret' => env('WHATSAPP_WEBHOOK_SECRET'), // Global secret (fallback)
    ],
];
```

### 5. **Security Features**

✅ **Driver Validation**: Only allowed drivers can receive webhooks
✅ **Secret Key Validation**: Validates secret/verify_token
✅ **Signature Verification**: HMAC-SHA256 for Meta/Official webhooks
✅ **Strict Mode**: Optionally only allow configured driver
✅ **Timing Attack Protection**: Uses `hash_equals()` for comparisons
✅ **Verification Challenge**: Handles Meta webhook setup

### 6. **Example Webhook Endpoint (Native PHP)**

Create `public/webhook.php`:

```php
<?php

require __DIR__ . '/../vendor/autoload.php';

use Emam\WhatsappManager\Webhook\WebhookValidator;
use Emam\WhatsappManager\WhatsappManager;
use Emam\WhatsappManager\Exceptions\WebhookException;

// Load configuration
$config = require __DIR__ . '/../config/whatsapp.php';

// Create validator
$validator = new WebhookValidator($config);

try {
    // Handle verification challenge (Meta)
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $challenge = $validator->handleVerificationChallenge($_GET);
        if ($challenge) {
            echo $challenge;
            exit;
        }
    }

    // Validate webhook
    $validator->validate(
        $_SERVER['REQUEST_URI'],
        $_GET,
        json_decode(file_get_contents('php://input'), true) ?? [],
        getallheaders()
    );

    // Extract driver from URI
    $uri = $_SERVER['REQUEST_URI'];
    preg_match('/webhook\/(\w+)/', $uri, $matches);
    $driver = $matches[1] ?? 'official';

    // Get webhook payload
    $payload = json_decode(file_get_contents('php://input'), true) ?? [];

    // Process webhook
    $manager = new WhatsappManager($config);
    $result = $manager->driver($driver)->handleWebhook($payload);

    // Log or process the result
    error_log("Webhook received: " . json_encode($result));

    // Return success
    http_response_code(200);
    echo json_encode(['status' => 'success']);

} catch (WebhookException $e) {
    http_response_code($e->getCode());
    echo json_encode(['error' => $e->getMessage()]);
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error']);
}
```

### 7. **Example Laravel Route**

```php
Route::middleware([ValidateWhatsappWebhook::class])
    ->match(
        ['GET', 'POST'],
        '/whatsapp/webhook/{driver}',
        [WhatsappWebhookController::class, 'handle']
    );
```

### 8. **Example Controller**

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Emam\WhatsappManager\WhatsappManager;

class WhatsappWebhookController extends Controller
{
    public function handle(Request $request, string $driver)
    {
        // Webhook is already validated by middleware

        $config = config('whatsapp');
        $manager = new WhatsappManager($config);

        // Process webhook
        $result = $manager->driver($driver)->handleWebhook($request->all());

        // Handle the result (save to DB, trigger events, etc.)
        // ...

        return response()->json(['status' => 'success']);
    }
}
```

## Next Steps

Now I need to update all drivers to implement:

1. `getRequiredConfigFields()` - Returns array of required config keys
2. `getOptionalConfigFields()` - Returns array of optional config with defaults

This will complete the implementation!

Would you like me to proceed with updating all the drivers?
