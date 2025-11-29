<?php

declare(strict_types=1);

namespace Emam\WhatsappManager\Drivers;

use Emam\WhatsappManager\Contracts\Driver;
use Emam\WhatsappManager\Config\DriverConfig;
use Emam\WhatsappManager\Exceptions\WhatsappException;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Psr\Http\Message\ResponseInterface;

/**
 * Abstract Driver
 * 
 * Base class for all WhatsApp provider drivers. Implements common functionality
 * shared across all drivers, including HTTP client management, configuration
 * handling, and helper methods for API requests.
 * 
 * Design Pattern: Template Method - defines the skeleton of driver operations
 * Design Pattern: Strategy - concrete implementations define specific behaviors
 * SOLID Principle: Open/Closed - open for extension, closed for modification
 * SOLID Principle: Liskov Substitution - all drivers are interchangeable
 * 
 * @package Emam\WhatsappManager\Drivers
 * @author  Hamada Emam <hamada.emam.tech@gmail.com>
 */
abstract class AbstractDriver implements Driver
{
    /**
     * Driver configuration array
     * 
     * Stores driver-specific configuration values such as API tokens,
     * endpoints, and other settings required for the driver to function.
     * 
     * @var array<string, mixed>
     */
    protected array $config = [];

    /**
     * HTTP client for making API requests
     * 
     * Guzzle HTTP client instance used for all API communications.
     * Can be injected for testing purposes.
     * 
     * @var Client
     */
    protected Client $client;

    /**
     * Driver configuration manager
     * 
     * Manages driver-specific configuration with validation and defaults.
     * 
     * @var DriverConfig|null
     */
    protected ?DriverConfig $driverConfig = null;

    /**
     * Constructor
     * 
     * Initializes the driver with configuration and HTTP client.
     * The client can be injected for testing purposes.
     * 
     * @param array<string, mixed> $config Configuration array for this driver
     * @param Client|null          $client Optional HTTP client (for testing)
     */
    public function __construct(array $config = [], ?Client $client = null)
    {
        $this->config = $config;

        // Initialize HTTP client with sensible defaults
        $this->client = $client ?? new Client([
            'timeout' => $this->getConfigValue('timeout', 30),
            'verify' => $this->getConfigValue('verify_ssl', true),
            'headers' => [
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
                'User-Agent' => 'WhatsApp-Manager/1.0',
            ],
        ]);
    }

    /**
     * Set driver configuration manager
     * 
     * Allows injection of a DriverConfig instance for advanced configuration
     * management with validation.
     * 
     * @param DriverConfig $driverConfig Driver configuration manager
     * 
     * @return self For method chaining
     */
    public function setDriverConfig(DriverConfig $driverConfig): self
    {
        $this->driverConfig = $driverConfig;
        return $this;
    }

    /**
     * Get driver configuration manager
     * 
     * @return DriverConfig|null Driver configuration manager or null if not set
     */
    public function getDriverConfig(): ?DriverConfig
    {
        return $this->driverConfig;
    }

    /**
     * {@inheritDoc}
     * 
     * Default implementation returns empty array. Drivers should override
     * this method to specify their optional configuration fields.
     */
    public function getOptionalConfigFields(): array
    {
        return [
            'timeout' => 30,        // HTTP request timeout in seconds
            'verify_ssl' => true,   // Whether to verify SSL certificates
            'retry_attempts' => 3,  // Number of retry attempts for failed requests
        ];
    }

    /**
     * Get a configuration value
     * 
     * Retrieves a configuration value by key, with optional default value.
     * First checks the driver config manager, then falls back to the config array.
     * 
     * @param string $key     Configuration key
     * @param mixed  $default Default value if key doesn't exist
     * 
     * @return mixed Configuration value or default
     */
    protected function getConfigValue(string $key, mixed $default = null): mixed
    {
        // Try driver config manager first
        if ($this->driverConfig !== null) {
            return $this->driverConfig->get($key, $default);
        }

        // Fall back to config array
        return $this->config[$key] ?? $default;
    }

    /**
     * Get a setting value (alias for getConfigValue for backward compatibility)
     * 
     * @param string $key     Configuration key
     * @param mixed  $default Default value if key doesn't exist
     * 
     * @return mixed Configuration value or default
     * 
     * @deprecated Use getConfigValue() instead
     */
    protected function getSetting(string $key, mixed $default = null): mixed
    {
        return $this->getConfigValue($key, $default);
    }


    /**
     * Get a required configuration value
     * 
     * Retrieves a required configuration value. Throws exception if not found.
     * 
     * @param string $key Configuration key
     * 
     * @return mixed Configuration value
     * 
     * @throws WhatsappException If configuration key is missing
     */
    protected function getRequiredConfigValue(string $key): mixed
    {
        $value = $this->getConfigValue($key);

        if ($value === null || $value === '') {
            throw new WhatsappException(
                "Required configuration '{$key}' is missing for driver '{$this->getCode()}'"
            );
        }

        return $value;
    }

    /**
     * Check if a configuration key exists
     * 
     * @param string $key Configuration key
     * 
     * @return bool True if key exists
     */
    protected function hasConfigValue(string $key): bool
    {
        if ($this->driverConfig !== null) {
            return $this->driverConfig->has($key);
        }

        return array_key_exists($key, $this->config);
    }

    /**
     * Send a POST request to the API
     * 
     * Sends an HTTP POST request with JSON payload. Handles errors and
     * returns the response.
     * 
     * @param string               $url     API endpoint URL
     * @param array<string, mixed> $data    Request payload (will be JSON encoded)
     * @param array<string, mixed> $headers Additional headers to send
     * 
     * @return ResponseInterface HTTP response
     * 
     * @throws WhatsappException If request fails
     */
    protected function post(string $url, array $data = [], array $headers = []): ResponseInterface
    {
        try {
            return $this->client->post($url, [
                'json' => $data,
                'headers' => $headers,
            ]);
        } catch (GuzzleException $e) {
            throw new WhatsappException(
                "HTTP POST request failed: {$e->getMessage()}",
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * Send a GET request to the API
     * 
     * Sends an HTTP GET request with query parameters. Handles errors and
     * returns the response.
     * 
     * @param string               $url     API endpoint URL
     * @param array<string, mixed> $query   Query parameters
     * @param array<string, mixed> $headers Additional headers to send
     * 
     * @return ResponseInterface HTTP response
     * 
     * @throws WhatsappException If request fails
     */
    protected function get(string $url, array $query = [], array $headers = []): ResponseInterface
    {
        try {
            return $this->client->get($url, [
                'query' => $query,
                'headers' => $headers,
            ]);
        } catch (GuzzleException $e) {
            throw new WhatsappException(
                "HTTP GET request failed: {$e->getMessage()}",
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * Send a PUT request to the API
     * 
     * Sends an HTTP PUT request with JSON payload.
     * 
     * @param string               $url     API endpoint URL
     * @param array<string, mixed> $data    Request payload (will be JSON encoded)
     * @param array<string, mixed> $headers Additional headers to send
     * 
     * @return ResponseInterface HTTP response
     * 
     * @throws WhatsappException If request fails
     */
    protected function put(string $url, array $data = [], array $headers = []): ResponseInterface
    {
        try {
            return $this->client->put($url, [
                'json' => $data,
                'headers' => $headers,
            ]);
        } catch (GuzzleException $e) {
            throw new WhatsappException(
                "HTTP PUT request failed: {$e->getMessage()}",
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * Send a DELETE request to the API
     * 
     * Sends an HTTP DELETE request.
     * 
     * @param string               $url     API endpoint URL
     * @param array<string, mixed> $headers Additional headers to send
     * 
     * @return ResponseInterface HTTP response
     * 
     * @throws WhatsappException If request fails
     */
    protected function delete(string $url, array $headers = []): ResponseInterface
    {
        try {
            return $this->client->delete($url, [
                'headers' => $headers,
            ]);
        } catch (GuzzleException $e) {
            throw new WhatsappException(
                "HTTP DELETE request failed: {$e->getMessage()}",
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * Parse JSON response body
     * 
     * Parses the JSON response body and returns it as an associative array.
     * Throws exception if JSON is invalid.
     * 
     * @param ResponseInterface $response HTTP response
     * 
     * @return array<string, mixed> Parsed JSON data
     * 
     * @throws WhatsappException If JSON parsing fails
     */
    protected function parseJsonResponse(ResponseInterface $response): array
    {
        $body = (string) $response->getBody();
        $data = json_decode($body, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new WhatsappException(
                "Failed to parse JSON response: " . json_last_error_msg()
            );
        }

        return $data ?? [];
    }

    /**
     * Format phone number to E.164 format
     * 
     * Ensures phone number is in E.164 format (e.g., +1234567890).
     * Removes common formatting characters and adds + prefix if missing.
     * 
     * @param string $phoneNumber Phone number to format
     * 
     * @return string Formatted phone number
     */
    protected function formatPhoneNumber(string $phoneNumber): string
    {
        // Remove common formatting characters
        $cleaned = preg_replace('/[^0-9+]/', '', $phoneNumber);

        // Add + prefix if missing
        if (!str_starts_with($cleaned, '+')) {
            $cleaned = '+' . $cleaned;
        }

        return $cleaned;
    }

    /**
     * Validate phone number format
     * 
     * Validates that a phone number is in a valid format.
     * 
     * @param string $phoneNumber Phone number to validate
     * 
     * @return bool True if valid
     */
    protected function isValidPhoneNumber(string $phoneNumber): bool
    {
        // Basic validation: starts with + and contains 10-15 digits
        return (bool) preg_match('/^\+[1-9]\d{9,14}$/', $phoneNumber);
    }
}
