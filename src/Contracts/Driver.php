<?php

declare(strict_types=1);

namespace Emam\WhatsappManager\Contracts;

use Emam\WhatsappManager\Messages\WhatsappMessage;

/**
 * Driver Interface
 * 
 * Defines the contract that all WhatsApp provider drivers must implement.
 * This interface ensures consistency across different WhatsApp API providers
 * and enables the Strategy pattern for interchangeable driver implementations.
 * 
 * Design Pattern: Strategy Pattern - defines the interface for all strategies
 * SOLID Principle: Interface Segregation - focused, cohesive interface
 * SOLID Principle: Dependency Inversion - depend on abstraction, not concretion
 * 
 * @package Emam\WhatsappManager\Contracts
 * @author  Hamada Emam <hamada.emam.tech@gmail.com>
 */
interface Driver
{
    /**
     * Send a message via the provider
     * 
     * Sends a WhatsApp message through the provider's API. The message object
     * contains all necessary information (type, content, recipient, etc.) and
     * the driver is responsible for transforming it into the provider-specific
     * API format.
     * 
     * @param string          $to      Recipient phone number (E.164 format recommended)
     * @param WhatsappMessage $message Message object to send
     * 
     * @return mixed Provider's API response (typically array or object)
     * 
     * @throws \Emam\WhatsappManager\Exceptions\WhatsappException If sending fails
     */
    public function send(string $to, WhatsappMessage $message): mixed;

    /**
     * Get the driver code/identifier
     * 
     * Returns a unique identifier for this driver (e.g., 'official', 'textly').
     * This code is used for driver selection and configuration lookup.
     * 
     * @return string Unique driver identifier
     */
    public function getCode(): string;

    /**
     * Handle incoming webhook payload
     * 
     * Processes webhook data from the provider and normalizes it into a
     * consistent format. This enables unified webhook handling across
     * different providers.
     * 
     * @param array<string, mixed> $payload Raw webhook payload from provider
     * 
     * @return mixed Normalized webhook data
     */
    public function handleWebhook(array $payload): mixed;

    /**
     * Get required configuration fields
     * 
     * Returns an array of configuration field names that are required
     * for this driver to function. This enables dynamic configuration
     * validation and user-friendly error messages.
     * 
     * Example: ['token', 'phone_number_id'] for Official driver
     * 
     * @return array<string> Array of required configuration field names
     */
    public function getRequiredConfigFields(): array;

    /**
     * Get optional configuration fields with defaults
     * 
     * Returns an associative array of optional configuration fields
     * and their default values. This allows drivers to define sensible
     * defaults while still allowing customization.
     * 
     * Example: ['timeout' => 30, 'verify_ssl' => true]
     * 
     * @return array<string, mixed> Associative array of field => default value
     */
    public function getOptionalConfigFields(): array;
}
