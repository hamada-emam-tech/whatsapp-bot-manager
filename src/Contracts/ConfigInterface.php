<?php

declare(strict_types=1);

namespace Emam\WhatsappManager\Contracts;

/**
 * Configuration Interface
 * 
 * Defines the contract for configuration management in the WhatsApp Manager package.
 * This interface ensures that all configuration implementations provide consistent
 * methods for retrieving and validating configuration values.
 * 
 * @package Emam\WhatsappManager\Contracts
 * @author  Hamada Emam <hamada.emam.tech@gmail.com>
 */
interface ConfigInterface
{
    /**
     * Get a configuration value by key
     * 
     * Retrieves a configuration value using dot notation for nested values.
     * Example: 'drivers.official.token' will retrieve $config['drivers']['official']['token']
     * 
     * @param string $key     The configuration key (supports dot notation)
     * @param mixed  $default The default value to return if key doesn't exist
     * 
     * @return mixed The configuration value or default
     */
    public function get(string $key, mixed $default = null): mixed;

    /**
     * Set a configuration value
     * 
     * Sets a configuration value using dot notation for nested values.
     * 
     * @param string $key   The configuration key (supports dot notation)
     * @param mixed  $value The value to set
     * 
     * @return void
     */
    public function set(string $key, mixed $value): void;

    /**
     * Check if a configuration key exists
     * 
     * @param string $key The configuration key to check
     * 
     * @return bool True if the key exists, false otherwise
     */
    public function has(string $key): bool;

    /**
     * Get all configuration values
     * 
     * @return array<string, mixed> All configuration values
     */
    public function all(): array;

    /**
     * Validate required configuration keys
     * 
     * Validates that all required configuration keys are present and not empty.
     * 
     * @param array<string> $requiredKeys Array of required configuration keys
     * 
     * @return bool True if all required keys are present
     * 
     * @throws \Emam\WhatsappManager\Exceptions\ConfigException If validation fails
     */
    public function validate(array $requiredKeys): bool;
}
