<?php

declare(strict_types=1);

namespace Emam\WhatsappManager\Config;

use Emam\WhatsappManager\Contracts\ConfigInterface;
use Emam\WhatsappManager\Exceptions\ConfigException;

/**
 * Configuration Manager
 * 
 * Provides dynamic configuration management with support for dot notation,
 * validation, and multiple configuration sources. This class implements
 * the ConfigInterface and serves as the central configuration repository
 * for the WhatsApp Manager package.
 * 
 * Design Pattern: Repository Pattern for configuration storage
 * SOLID Principle: Single Responsibility - manages configuration only
 * 
 * @package Emam\WhatsappManager\Config
 * @author  Hamada Emam <hamada.emam.tech@gmail.com>
 */
class ConfigManager implements ConfigInterface
{
    /**
     * Configuration data storage
     * 
     * @var array<string, mixed>
     */
    protected array $config = [];

    /**
     * Constructor
     * 
     * Initializes the configuration manager with optional initial configuration.
     * 
     * @param array<string, mixed> $config Initial configuration array
     */
    public function __construct(array $config = [])
    {
        $this->config = $config;
    }

    /**
     * {@inheritDoc}
     * 
     * Supports dot notation for nested array access.
     * Example: get('drivers.official.token') accesses $config['drivers']['official']['token']
     */
    public function get(string $key, mixed $default = null): mixed
    {
        // Handle direct key access (no dots)
        if (!str_contains($key, '.')) {
            return $this->config[$key] ?? $default;
        }

        // Handle dot notation for nested arrays
        $keys = explode('.', $key);
        $value = $this->config;

        foreach ($keys as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value;
    }

    /**
     * {@inheritDoc}
     * 
     * Supports dot notation for setting nested values.
     * Example: set('drivers.official.token', 'abc123') sets $config['drivers']['official']['token'] = 'abc123'
     */
    public function set(string $key, mixed $value): void
    {
        // Handle direct key setting (no dots)
        if (!str_contains($key, '.')) {
            $this->config[$key] = $value;
            return;
        }

        // Handle dot notation for nested arrays
        $keys = explode('.', $key);
        $current = &$this->config;

        // Navigate to the final key, creating arrays as needed
        foreach ($keys as $i => $segment) {
            // If this is the last key, set the value
            if ($i === count($keys) - 1) {
                $current[$segment] = $value;
                break;
            }

            // Create nested array if it doesn't exist
            if (!isset($current[$segment]) || !is_array($current[$segment])) {
                $current[$segment] = [];
            }

            // Move reference to next level
            $current = &$current[$segment];
        }
    }

    /**
     * {@inheritDoc}
     */
    public function has(string $key): bool
    {
        // For direct keys
        if (!str_contains($key, '.')) {
            return array_key_exists($key, $this->config);
        }

        // For dot notation
        $keys = explode('.', $key);
        $value = $this->config;

        foreach ($keys as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return false;
            }
            $value = $value[$segment];
        }

        return true;
    }

    /**
     * {@inheritDoc}
     */
    public function all(): array
    {
        return $this->config;
    }

    /**
     * {@inheritDoc}
     * 
     * Validates that all required configuration keys exist and are not empty.
     * Supports dot notation for nested keys.
     * 
     * @throws ConfigException If any required key is missing or empty
     */
    public function validate(array $requiredKeys): bool
    {
        $missingKeys = [];

        foreach ($requiredKeys as $key) {
            // Check if key exists
            if (!$this->has($key)) {
                $missingKeys[] = $key;
                continue;
            }

            // Check if value is not empty
            $value = $this->get($key);
            if (empty($value) && $value !== '0' && $value !== 0 && $value !== false) {
                $missingKeys[] = $key;
            }
        }

        if (!empty($missingKeys)) {
            throw new ConfigException(
                'Missing or empty required configuration keys: ' . implode(', ', $missingKeys)
            );
        }

        return true;
    }

    /**
     * Load configuration from a JSON file
     * 
     * Loads configuration from a JSON file and merges it with existing configuration.
     * 
     * @param string $filePath Path to the JSON configuration file
     * @param bool   $merge    Whether to merge with existing config (true) or replace (false)
     * 
     * @return self For method chaining
     * 
     * @throws ConfigException If file doesn't exist or contains invalid JSON
     */
    public function loadFromJson(string $filePath, bool $merge = true): self
    {
        if (!file_exists($filePath)) {
            throw new ConfigException("Configuration file not found: {$filePath}");
        }

        $content = file_get_contents($filePath);
        if ($content === false) {
            throw new ConfigException("Failed to read configuration file: {$filePath}");
        }

        $data = json_decode($content, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new ConfigException(
                "Invalid JSON in configuration file: {$filePath}. Error: " . json_last_error_msg()
            );
        }

        if ($merge) {
            $this->config = array_merge($this->config, $data);
        } else {
            $this->config = $data;
        }

        return $this;
    }

    /**
     * Load configuration from environment variables
     * 
     * Loads configuration from environment variables with a given prefix.
     * Example: WHATSAPP_DRIVER_TOKEN becomes ['driver']['token']
     * 
     * @param string $prefix    Environment variable prefix (e.g., 'WHATSAPP_')
     * @param bool   $lowercase Convert keys to lowercase
     * 
     * @return self For method chaining
     */
    public function loadFromEnv(string $prefix = 'WHATSAPP_', bool $lowercase = true): self
    {
        foreach ($_ENV as $key => $value) {
            // Check if this env var has our prefix
            if (!str_starts_with($key, $prefix)) {
                continue;
            }

            // Remove prefix and convert to config key
            $configKey = substr($key, strlen($prefix));

            if ($lowercase) {
                $configKey = strtolower($configKey);
            }

            // Convert underscores to dots for nested config
            $configKey = str_replace('_', '.', $configKey);

            // Set the value
            $this->set($configKey, $value);
        }

        return $this;
    }

    /**
     * Merge additional configuration
     * 
     * Merges additional configuration array with existing configuration.
     * 
     * @param array<string, mixed> $config Configuration to merge
     * 
     * @return self For method chaining
     */
    public function merge(array $config): self
    {
        $this->config = array_merge($this->config, $config);
        return $this;
    }
}
