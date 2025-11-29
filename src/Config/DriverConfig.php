<?php

declare(strict_types=1);

namespace Emam\WhatsappManager\Config;

use Emam\WhatsappManager\Contracts\ConfigInterface;
use Emam\WhatsappManager\Exceptions\ConfigException;

/**
 * Driver Configuration
 * 
 * Manages driver-specific configuration with validation and type safety.
 * Each driver can declare its required configuration fields, and this class
 * ensures those fields are present and valid.
 * 
 * Design Pattern: Value Object - encapsulates driver configuration
 * SOLID Principle: Single Responsibility - manages driver config only
 * 
 * @package Emam\WhatsappManager\Config
 * @author  Hamada Emam <hamada.emam.tech@gmail.com>
 */
class DriverConfig
{
    /**
     * Configuration manager instance
     * 
     * @var ConfigInterface
     */
    protected ConfigInterface $config;

    /**
     * Driver name/code
     * 
     * @var string
     */
    protected string $driverName;

    /**
     * Required configuration fields for this driver
     * 
     * @var array<string>
     */
    protected array $requiredFields = [];

    /**
     * Optional configuration fields with defaults
     * 
     * @var array<string, mixed>
     */
    protected array $optionalFields = [];

    /**
     * Constructor
     * 
     * @param ConfigInterface $config     Configuration manager instance
     * @param string          $driverName Driver name/code
     */
    public function __construct(ConfigInterface $config, string $driverName)
    {
        $this->config = $config;
        $this->driverName = $driverName;
    }

    /**
     * Set required configuration fields
     * 
     * Defines which configuration fields are required for this driver.
     * 
     * @param array<string> $fields Array of required field names
     * 
     * @return self For method chaining
     */
    public function requireFields(array $fields): self
    {
        $this->requiredFields = $fields;
        return $this;
    }

    /**
     * Set optional configuration fields with defaults
     * 
     * Defines optional configuration fields and their default values.
     * 
     * @param array<string, mixed> $fields Associative array of field => default value
     * 
     * @return self For method chaining
     */
    public function optionalFields(array $fields): self
    {
        $this->optionalFields = $fields;
        return $this;
    }

    /**
     * Validate driver configuration
     * 
     * Validates that all required fields are present in the configuration.
     * 
     * @return bool True if validation passes
     * 
     * @throws ConfigException If required fields are missing
     */
    public function validate(): bool
    {
        $missingFields = [];
        $driverConfigKey = "drivers.{$this->driverName}";

        // Check if driver configuration exists
        if (!$this->config->has($driverConfigKey)) {
            throw new ConfigException(
                "Configuration for driver '{$this->driverName}' not found. " .
                    "Please add configuration under 'drivers.{$this->driverName}'"
            );
        }

        // Validate each required field
        foreach ($this->requiredFields as $field) {
            $fullKey = "{$driverConfigKey}.{$field}";

            if (!$this->config->has($fullKey)) {
                $missingFields[] = $field;
                continue;
            }

            // Check if value is not empty
            $value = $this->config->get($fullKey);
            if (empty($value) && $value !== '0' && $value !== 0 && $value !== false) {
                $missingFields[] = $field;
            }
        }

        if (!empty($missingFields)) {
            throw new ConfigException(
                "Driver '{$this->driverName}' is missing required configuration fields: " .
                    implode(', ', $missingFields)
            );
        }

        return true;
    }

    /**
     * Get a configuration value for this driver
     * 
     * Retrieves a configuration value specific to this driver.
     * Falls back to optional field defaults if value is not set.
     * 
     * @param string $key     Configuration key (without driver prefix)
     * @param mixed  $default Default value if not found
     * 
     * @return mixed Configuration value
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $fullKey = "drivers.{$this->driverName}.{$key}";
        $value = $this->config->get($fullKey);

        // If value not found, check optional fields for default
        if ($value === null && array_key_exists($key, $this->optionalFields)) {
            return $this->optionalFields[$key];
        }

        return $value ?? $default;
    }

    /**
     * Get all configuration for this driver
     * 
     * Returns all configuration values for this driver, including defaults
     * for optional fields that aren't set.
     * 
     * @return array<string, mixed> Driver configuration
     */
    public function all(): array
    {
        $driverConfigKey = "drivers.{$this->driverName}";
        $config = $this->config->get($driverConfigKey, []);

        // Merge with optional field defaults
        foreach ($this->optionalFields as $field => $default) {
            if (!isset($config[$field])) {
                $config[$field] = $default;
            }
        }

        return $config;
    }

    /**
     * Check if a configuration key exists for this driver
     * 
     * @param string $key Configuration key (without driver prefix)
     * 
     * @return bool True if key exists
     */
    public function has(string $key): bool
    {
        $fullKey = "drivers.{$this->driverName}.{$key}";
        return $this->config->has($fullKey);
    }

    /**
     * Get the driver name
     * 
     * @return string Driver name/code
     */
    public function getDriverName(): string
    {
        return $this->driverName;
    }

    /**
     * Get required fields for this driver
     * 
     * @return array<string> Required field names
     */
    public function getRequiredFields(): array
    {
        return $this->requiredFields;
    }

    /**
     * Get optional fields for this driver
     * 
     * @return array<string, mixed> Optional fields with defaults
     */
    public function getOptionalFields(): array
    {
        return $this->optionalFields;
    }
}
