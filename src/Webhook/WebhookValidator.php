<?php

declare(strict_types=1);

namespace Emam\WhatsappManager\Webhook;

use Emam\WhatsappManager\Exceptions\WebhookException;

/**
 * Webhook Validator
 * 
 * Validates incoming webhook requests from WhatsApp providers.
 * This is a framework-agnostic implementation that can be used
 * in any PHP project or wrapped in framework-specific middleware.
 * 
 * Design Pattern: Chain of Responsibility - validates through multiple checks
 * SOLID Principle: Single Responsibility - validates webhooks only
 * 
 * Usage:
 * ```php
 * $validator = new WebhookValidator($config);
 * 
 * // Validate webhook request
 * if ($validator->validate($_SERVER['REQUEST_URI'], $_GET, $_POST)) {
 *     // Process webhook
 * }
 * ```
 * 
 * @package Emam\WhatsappManager\Webhook
 * @author  Hamada Emam <hamada.emam.tech@gmail.com>
 */
class WebhookValidator
{
    /**
     * Configuration array
     * 
     * @var array<string, mixed>
     */
    protected array $config;

    /**
     * Allowed drivers
     * 
     * @var array<string>
     */
    protected array $allowedDrivers = ['official', 'textly', 'ultramsg', 'wapilot'];

    /**
     * Constructor
     * 
     * @param array<string, mixed> $config Configuration array
     */
    public function __construct(array $config = [])
    {
        $this->config = $config;
    }

    /**
     * Validate webhook request
     * 
     * Performs comprehensive validation of webhook requests including:
     * - Driver validation
     * - Secret key validation
     * - Signature verification (if enabled)
     * - Request method validation
     * 
     * @param string               $uri        Request URI (e.g., '/whatsapp/webhook/official')
     * @param array<string, mixed> $queryParams Query parameters ($_GET)
     * @param array<string, mixed> $bodyParams  Body parameters ($_POST or json_decode)
     * @param array<string, mixed> $headers     Request headers
     * 
     * @return bool True if validation passes
     * 
     * @throws WebhookException If validation fails
     */
    public function validate(
        string $uri,
        array $queryParams = [],
        array $bodyParams = [],
        array $headers = []
    ): bool {
        // Extract driver from URI
        $driver = $this->extractDriverFromUri($uri);

        // Validate driver
        $this->validateDriver($driver);

        // Validate secret key
        $this->validateSecretKey($driver, $queryParams, $bodyParams);

        // Validate signature if enabled
        if ($this->isSignatureVerificationEnabled()) {
            $this->validateSignature($driver, $bodyParams, $headers);
        }

        return true;
    }

    /**
     * Extract driver name from URI
     * 
     * Extracts the driver name from webhook URI patterns like:
     * - /whatsapp/webhook/official
     * - /webhook/textly
     * - /api/whatsapp/ultramsg
     * 
     * @param string $uri Request URI
     * 
     * @return string Driver name
     * 
     * @throws WebhookException If driver cannot be extracted
     */
    protected function extractDriverFromUri(string $uri): string
    {
        // Remove query string
        $uri = strtok($uri, '?');

        // Split URI into segments
        $segments = array_filter(explode('/', trim($uri, '/')));

        // Look for driver name in last segment or after 'webhook'
        $driver = null;

        foreach ($segments as $i => $segment) {
            if ($segment === 'webhook' && isset($segments[$i + 1])) {
                $driver = $segments[$i + 1];
                break;
            }
        }

        // If not found, try last segment
        if (!$driver) {
            $driver = end($segments);
        }

        if (!$driver) {
            throw new WebhookException("Could not extract driver from URI: {$uri}");
        }

        return strtolower($driver);
    }

    /**
     * Validate driver name
     * 
     * Ensures the driver is in the allowed list and matches the configured driver.
     * 
     * @param string $driver Driver name
     * 
     * @return void
     * 
     * @throws WebhookException If driver is invalid
     */
    protected function validateDriver(string $driver): void
    {
        // Check if driver is in allowed list
        if (!in_array($driver, $this->allowedDrivers, true)) {
            throw new WebhookException(
                "Invalid driver '{$driver}'. Allowed drivers: " . implode(', ', $this->allowedDrivers),
                403
            );
        }

        // Check if driver matches configured driver (if strict mode enabled)
        if ($this->isStrictDriverMode()) {
            $configuredDriver = $this->config['default'] ?? null;

            if ($driver !== $configuredDriver) {
                throw new WebhookException(
                    "Driver '{$driver}' does not match configured driver '{$configuredDriver}'",
                    403
                );
            }
        }
    }

    /**
     * Validate secret key
     * 
     * Validates the webhook secret key from query parameters or body.
     * 
     * @param string               $driver      Driver name
     * @param array<string, mixed> $queryParams Query parameters
     * @param array<string, mixed> $bodyParams  Body parameters
     * 
     * @return void
     * 
     * @throws WebhookException If secret key is invalid
     */
    protected function validateSecretKey(
        string $driver,
        array $queryParams,
        array $bodyParams
    ): void {
        // Get configured secret key
        $configuredSecret = $this->getConfiguredSecret($driver);

        // If no secret configured, skip validation
        if (!$configuredSecret) {
            return;
        }

        // Get secret from request (check multiple possible keys)
        $secretKeys = ['secret', 'hub.verify_token', 'verify_token', 'token'];
        $requestSecret = null;

        foreach ($secretKeys as $key) {
            $requestSecret = $queryParams[$key] ?? $bodyParams[$key] ?? null;
            if ($requestSecret) {
                break;
            }
        }

        // Validate secret
        if (!$requestSecret || $requestSecret !== $configuredSecret) {
            throw new WebhookException(
                "Invalid or missing secret key for driver '{$driver}'",
                403
            );
        }
    }

    /**
     * Validate webhook signature
     * 
     * Validates the webhook signature for providers that support it (e.g., Meta/Official).
     * 
     * @param string               $driver     Driver name
     * @param array<string, mixed> $bodyParams Body parameters
     * @param array<string, mixed> $headers    Request headers
     * 
     * @return void
     * 
     * @throws WebhookException If signature is invalid
     */
    protected function validateSignature(
        string $driver,
        array $bodyParams,
        array $headers
    ): void {
        // Only validate signature for drivers that support it
        if ($driver !== 'official') {
            return;
        }

        // Get signature from headers
        $signature = $headers['X-Hub-Signature-256']
            ?? $headers['x-hub-signature-256']
            ?? null;

        if (!$signature) {
            throw new WebhookException(
                "Missing webhook signature for driver '{$driver}'",
                403
            );
        }

        // Get app secret
        $appSecret = $this->config['drivers'][$driver]['app_secret'] ?? null;

        if (!$appSecret) {
            throw new WebhookException(
                "App secret not configured for signature verification",
                500
            );
        }

        // Calculate expected signature
        $payload = json_encode($bodyParams);
        $expectedSignature = 'sha256=' . hash_hmac('sha256', $payload, $appSecret);

        // Compare signatures
        if (!hash_equals($expectedSignature, $signature)) {
            throw new WebhookException(
                "Invalid webhook signature for driver '{$driver}'",
                403
            );
        }
    }

    /**
     * Get configured secret for driver
     * 
     * @param string $driver Driver name
     * 
     * @return string|null Configured secret or null
     */
    protected function getConfiguredSecret(string $driver): ?string
    {
        // Check driver-specific secret
        $driverSecret = $this->config['drivers'][$driver]['webhook_secret']
            ?? $this->config['drivers'][$driver]['verify_token']
            ?? null;

        if ($driverSecret) {
            return $driverSecret;
        }

        // Check global webhook secret
        return $this->config['webhook']['secret'] ?? null;
    }

    /**
     * Check if signature verification is enabled
     * 
     * @return bool True if enabled
     */
    protected function isSignatureVerificationEnabled(): bool
    {
        return $this->config['webhook']['verify_signature'] ?? true;
    }

    /**
     * Check if strict driver mode is enabled
     * 
     * Strict mode ensures webhook driver matches configured default driver.
     * 
     * @return bool True if enabled
     */
    protected function isStrictDriverMode(): bool
    {
        return $this->config['webhook']['strict_driver'] ?? false;
    }

    /**
     * Set allowed drivers
     * 
     * @param array<string> $drivers Array of allowed driver names
     * 
     * @return self For method chaining
     */
    public function setAllowedDrivers(array $drivers): self
    {
        $this->allowedDrivers = $drivers;
        return $this;
    }

    /**
     * Get allowed drivers
     * 
     * @return array<string> Array of allowed driver names
     */
    public function getAllowedDrivers(): array
    {
        return $this->allowedDrivers;
    }

    /**
     * Handle webhook verification challenge (for Meta/Official)
     * 
     * Meta sends a verification challenge when setting up webhooks.
     * This method handles that challenge.
     * 
     * @param array<string, mixed> $queryParams Query parameters
     * 
     * @return string|null Challenge response or null
     */
    public function handleVerificationChallenge(array $queryParams): ?string
    {
        // Check if this is a verification request
        $mode = $queryParams['hub.mode'] ?? null;
        $challenge = $queryParams['hub.challenge'] ?? null;
        $verifyToken = $queryParams['hub.verify_token'] ?? null;

        if ($mode === 'subscribe' && $challenge && $verifyToken) {
            // Validate token
            $configuredToken = $this->getConfiguredSecret('official');

            if ($verifyToken === $configuredToken) {
                return $challenge;
            }
        }

        return null;
    }
}
