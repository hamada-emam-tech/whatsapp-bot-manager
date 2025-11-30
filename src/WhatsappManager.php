<?php

declare(strict_types=1);

namespace Emam\WhatsappManager;

use Closure;
use Emam\WhatsappManager\Contracts\Driver;
use Emam\WhatsappManager\Drivers\OfficialDriver;
use Emam\WhatsappManager\Drivers\TextlyDriver;
use Emam\WhatsappManager\Drivers\UltramsgDriver;
use Emam\WhatsappManager\Drivers\WaPilotDriver;
use InvalidArgumentException;

/**
 * The Manager Class.
 * Responsible for creating, caching, and managing driver instances.
 */
class WhatsappManager
{
    /**
     * The array of created "drivers".
     * @var array<string, Driver>
     */
    protected array $drivers = [];

    /**
     * The registered custom driver creators.
     * @var array<string, Closure>
     */
    protected array $customCreators = [];

    /**
     * @param array $config The configuration array for all drivers.
     */
    public function __construct(protected array $config) {}

    /**
     * Get the default driver name.
     */
    public function getDefaultDriver(): string
    {
        return $this->config['default'] ?? 'official';
    }

    /**
     * Get a driver instance.
     *
     * @param  string|null  $driver
     * @return Driver
     */
    public function driver(?string $driver = null): Driver
    {
        $driver = $driver ?: $this->getDefaultDriver();

        if (!isset($this->drivers[$driver])) {
            $this->drivers[$driver] = $this->createDriver($driver);
        }

        return $this->drivers[$driver];
    }

    /**
     * Create a new driver instance.
     */
    protected function createDriver(string $driver): Driver
    {
        // 1. Check for custom extensions (Strategy Pattern)
        if (isset($this->customCreators[$driver])) {
            return $this->customCreators[$driver]($this->config);
        }

        // 2. Check for native supported drivers (Factory Pattern)
        $method = 'create' . str_replace(' ', '', ucwords(str_replace(['-', '_'], ' ', $driver))) . 'Driver';

        if (method_exists($this, $method)) {
            return $this->$method();
        }

        throw new InvalidArgumentException("Driver [$driver] not supported.");
    }

    /**
     * Create an instance of the Official (Meta) driver.
     */
    protected function createOfficialDriver(): Driver
    {
        $config = $this->config['drivers']['official'] ?? [];

        return new OfficialDriver($config);
    }

    /**
     * Create an instance of the Textly driver.
     */
    protected function createTextlyDriver(): Driver
    {
        $config = $this->config['drivers']['textly'] ?? [];

        return new TextlyDriver($config);
    }

    /**
     * Create an instance of the Ultramsg driver.
     */
    protected function createUltramsgDriver(): Driver
    {
        $config = $this->config['drivers']['ultramsg'] ?? [];

        return new UltramsgDriver($config);
    }

    /**
     * Create an instance of the WaPilot driver.
     */
    protected function createWapilotDriver(): Driver
    {
        $config = $this->config['drivers']['wapilot'] ?? [];

        return new WaPilotDriver($config);
    }

    /**
     * Register a custom driver creator.
     */
    public function extend(string $driver, Closure $callback): self
    {
        $this->customCreators[$driver] = $callback;

        return $this;
    }

    /**
     * Create a button message builder.
     * 
     * @param string|null $phoneNumberId Optional phone number ID (for Official driver)
     */
    public function sendButtonMessage(?string $phoneNumberId = null): Builders\ButtonMessageBuilder
    {
        return new Builders\ButtonMessageBuilder($this, $phoneNumberId ?? '');
    }

    /**
     * Create a list message builder.
     * 
     * @param string|null $phoneNumberId Optional phone number ID (for Official driver)
     */
    public function sendListMessage(?string $phoneNumberId = null): Builders\ListMessageBuilder
    {
        return new Builders\ListMessageBuilder($this, $phoneNumberId ?? '');
    }

    /**
     * Dynamically call the default driver instance.
     */
    public function __call($method, $parameters)
    {
        return $this->driver()->$method(...$parameters);
    }
}
