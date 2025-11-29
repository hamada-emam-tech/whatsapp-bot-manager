<?php

declare(strict_types=1);

namespace Emam\WhatsappManager\Publishing;

use Emam\WhatsappManager\Exceptions\PublishException;

/**
 * Publisher
 * 
 * Handles publishing of package files (configuration, drivers, etc.) to the
 * user's project directory. This allows users to customize configuration and
 * extend drivers without modifying vendor files.
 * 
 * Similar to Laravel's vendor:publish command, but framework-agnostic.
 * 
 * Design Pattern: Command Pattern - encapsulates publishing operations
 * SOLID Principle: Single Responsibility - handles file publishing only
 * 
 * Usage:
 * ```php
 * $publisher = new Publisher('/path/to/project');
 * 
 * // Publish config files
 * $publisher->publishConfig();
 * 
 * // Publish specific driver
 * $publisher->publishDriver('OfficialDriver');
 * 
 * // Publish everything
 * $publisher->publishAll();
 * ```
 * 
 * @package Emam\WhatsappManager\Publishing
 * @author  Hamada Emam <hamada.emam.tech@gmail.com>
 */
class Publisher
{
    /**
     * Project root directory where files will be published
     * 
     * @var string
     */
    protected string $projectRoot;

    /**
     * Package source directory (where package files are located)
     * 
     * @var string
     */
    protected string $packageRoot;

    /**
     * Published files tracking
     * 
     * @var array<string, string>
     */
    protected array $publishedFiles = [];

    /**
     * Whether to force overwrite existing files
     * 
     * @var bool
     */
    protected bool $force = false;

    /**
     * Constructor
     * 
     * @param string $projectRoot Project root directory
     * @param string|null $packageRoot Package root directory (auto-detected if null)
     */
    public function __construct(string $projectRoot, ?string $packageRoot = null)
    {
        $this->projectRoot = rtrim($projectRoot, '/');
        $this->packageRoot = $packageRoot ?? $this->detectPackageRoot();

        // Validate directories
        if (!is_dir($this->projectRoot)) {
            throw new PublishException("Project root directory does not exist: {$this->projectRoot}");
        }

        if (!is_dir($this->packageRoot)) {
            throw new PublishException("Package root directory does not exist: {$this->packageRoot}");
        }
    }

    /**
     * Set force overwrite mode
     * 
     * When enabled, existing files will be overwritten without confirmation.
     * 
     * @param bool $force Whether to force overwrite
     * 
     * @return self For method chaining
     */
    public function setForce(bool $force): self
    {
        $this->force = $force;
        return $this;
    }

    /**
     * Publish configuration files
     * 
     * Publishes the default configuration file to the project's config directory.
     * The published file can be edited by the user without affecting the package.
     * 
     * @param string $targetDir Target directory (default: 'config')
     * 
     * @return array<string, string> Array of source => destination paths
     * 
     * @throws PublishException If publishing fails
     */
    public function publishConfig(string $targetDir = 'config'): array
    {
        $configSource = $this->packageRoot . '/config/whatsapp.php';
        $configDest = $this->projectRoot . '/' . trim($targetDir, '/') . '/whatsapp.php';

        // Create config file if it doesn't exist in package
        if (!file_exists($configSource)) {
            $this->createDefaultConfigFile($configSource);
        }

        $this->publishFile($configSource, $configDest);

        return [$configSource => $configDest];
    }

    /**
     * Publish a specific driver
     * 
     * Publishes a driver file to the project's components directory,
     * allowing users to customize driver behavior.
     * 
     * @param string $driverName Driver class name (e.g., 'OfficialDriver')
     * @param string $targetDir Target directory (default: 'app/WhatsApp/Drivers')
     * 
     * @return array<string, string> Array of source => destination paths
     * 
     * @throws PublishException If driver doesn't exist or publishing fails
     */
    public function publishDriver(string $driverName, string $targetDir = 'app/WhatsApp/Drivers'): array
    {
        // Ensure driver name ends with 'Driver'
        if (!str_ends_with($driverName, 'Driver')) {
            $driverName .= 'Driver';
        }

        $driverSource = $this->packageRoot . '/src/Drivers/' . $driverName . '.php';

        if (!file_exists($driverSource)) {
            throw new PublishException("Driver not found: {$driverName}");
        }

        $driverDest = $this->projectRoot . '/' . trim($targetDir, '/') . '/' . $driverName . '.php';

        $this->publishFile($driverSource, $driverDest);

        return [$driverSource => $driverDest];
    }

    /**
     * Publish all drivers
     * 
     * Publishes all available drivers to the project's components directory.
     * 
     * @param string $targetDir Target directory (default: 'app/WhatsApp/Drivers')
     * 
     * @return array<string, string> Array of source => destination paths
     * 
     * @throws PublishException If publishing fails
     */
    public function publishAllDrivers(string $targetDir = 'app/WhatsApp/Drivers'): array
    {
        $driversDir = $this->packageRoot . '/src/Drivers';
        $published = [];

        if (!is_dir($driversDir)) {
            throw new PublishException("Drivers directory not found: {$driversDir}");
        }

        $files = glob($driversDir . '/*Driver.php');

        foreach ($files as $driverSource) {
            $driverName = basename($driverSource);
            $driverDest = $this->projectRoot . '/' . trim($targetDir, '/') . '/' . $driverName;

            $this->publishFile($driverSource, $driverDest);
            $published[$driverSource] = $driverDest;
        }

        return $published;
    }

    /**
     * Publish message classes
     * 
     * Publishes message builder classes for customization.
     * 
     * @param string $targetDir Target directory (default: 'app/WhatsApp/Messages')
     * 
     * @return array<string, string> Array of source => destination paths
     * 
     * @throws PublishException If publishing fails
     */
    public function publishMessages(string $targetDir = 'app/WhatsApp/Messages'): array
    {
        $messagesDir = $this->packageRoot . '/src/Messages';
        $published = [];

        if (!is_dir($messagesDir)) {
            throw new PublishException("Messages directory not found: {$messagesDir}");
        }

        $files = glob($messagesDir . '/*.php');

        foreach ($files as $messageSource) {
            $messageName = basename($messageSource);
            $messageDest = $this->projectRoot . '/' . trim($targetDir, '/') . '/' . $messageName;

            $this->publishFile($messageSource, $messageDest);
            $published[$messageSource] = $messageDest;
        }

        return $published;
    }

    /**
     * Publish everything
     * 
     * Publishes all publishable files (config, drivers, messages).
     * 
     * @return array<string, array<string, string>> Array of published files by type
     * 
     * @throws PublishException If publishing fails
     */
    public function publishAll(): array
    {
        return [
            'config' => $this->publishConfig(),
            'drivers' => $this->publishAllDrivers(),
            'messages' => $this->publishMessages(),
        ];
    }

    /**
     * Get list of published files
     * 
     * Returns an array of all files published in the current session.
     * 
     * @return array<string, string> Array of source => destination paths
     */
    public function getPublishedFiles(): array
    {
        return $this->publishedFiles;
    }

    /**
     * Publish a single file
     * 
     * Copies a file from source to destination, creating directories as needed.
     * 
     * @param string $source Source file path
     * @param string $destination Destination file path
     * 
     * @return void
     * 
     * @throws PublishException If file operations fail
     */
    protected function publishFile(string $source, string $destination): void
    {
        // Check if source exists
        if (!file_exists($source)) {
            throw new PublishException("Source file not found: {$source}");
        }

        // Check if destination exists and force is not enabled
        if (file_exists($destination) && !$this->force) {
            throw new PublishException(
                "Destination file already exists: {$destination}. Use force mode to overwrite."
            );
        }

        // Create destination directory if it doesn't exist
        $destDir = dirname($destination);
        if (!is_dir($destDir)) {
            if (!mkdir($destDir, 0755, true)) {
                throw new PublishException("Failed to create directory: {$destDir}");
            }
        }

        // Copy file
        if (!copy($source, $destination)) {
            throw new PublishException("Failed to copy file from {$source} to {$destination}");
        }

        // Make file writable
        chmod($destination, 0644);

        // Track published file
        $this->publishedFiles[$source] = $destination;
    }

    /**
     * Detect package root directory
     * 
     * Attempts to automatically detect the package root directory by looking
     * for composer.json with the package name.
     * 
     * @return string Package root directory path
     * 
     * @throws PublishException If package root cannot be detected
     */
    protected function detectPackageRoot(): string
    {
        // Start from current file and go up
        $currentDir = __DIR__;

        for ($i = 0; $i < 5; $i++) {
            $composerFile = $currentDir . '/composer.json';

            if (file_exists($composerFile)) {
                $composer = json_decode(file_get_contents($composerFile), true);

                // Check if this is our package
                if (isset($composer['name']) && $composer['name'] === 'emam/whatsapp-manager') {
                    return $currentDir;
                }
            }

            $currentDir = dirname($currentDir);
        }

        throw new PublishException("Could not detect package root directory");
    }

    /**
     * Create default configuration file
     * 
     * Creates a default configuration file with all available options.
     * 
     * @param string $path Path where config file should be created
     * 
     * @return void
     */
    protected function createDefaultConfigFile(string $path): void
    {
        $configContent = <<<'PHP'
<?php

/**
 * WhatsApp Manager Configuration
 * 
 * This file contains all configuration options for the WhatsApp Manager package.
 * You can customize these settings according to your needs.
 */

return [
    /*
    |--------------------------------------------------------------------------
    | Default Driver
    |--------------------------------------------------------------------------
    |
    | This option controls the default WhatsApp driver that will be used.
    | Supported: "official", "textly", "ultramsg", "wapilot"
    |
    */
    'default' => env('WHATSAPP_DRIVER', 'official'),

    /*
    |--------------------------------------------------------------------------
    | Driver Configurations
    |--------------------------------------------------------------------------
    |
    | Here you may configure the driver settings for each WhatsApp provider.
    | Each driver has its own required configuration fields.
    |
    */
    'drivers' => [
        
        'official' => [
            'token' => env('WHATSAPP_OFFICIAL_TOKEN'),
            'phone_number_id' => env('WHATSAPP_OFFICIAL_PHONE_ID'),
            'business_account_id' => env('WHATSAPP_OFFICIAL_BUSINESS_ID'),
            'verify_token' => env('WHATSAPP_OFFICIAL_VERIFY_TOKEN'),
            'timeout' => 30,
            'verify_ssl' => true,
        ],

        'textly' => [
            'token' => env('WHATSAPP_TEXTLY_TOKEN'),
            'timeout' => 30,
            'verify_ssl' => true,
        ],

        'ultramsg' => [
            'id' => env('WHATSAPP_ULTRAMSG_ID'),
            'token' => env('WHATSAPP_ULTRAMSG_TOKEN'),
            'timeout' => 30,
            'verify_ssl' => true,
        ],

        'wapilot' => [
            'id' => env('WHATSAPP_WAPILOT_ID'),
            'token' => env('WHATSAPP_WAPILOT_TOKEN'),
            'timeout' => 30,
            'verify_ssl' => true,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Webhook Configuration
    |--------------------------------------------------------------------------
    |
    | Configure webhook handling for incoming messages and status updates.
    |
    */
    'webhook' => [
        'enabled' => env('WHATSAPP_WEBHOOK_ENABLED', true),
        'verify_signature' => env('WHATSAPP_WEBHOOK_VERIFY', true),
        'secret' => env('WHATSAPP_WEBHOOK_SECRET'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Logging
    |--------------------------------------------------------------------------
    |
    | Enable logging of WhatsApp API requests and responses.
    |
    */
    'logging' => [
        'enabled' => env('WHATSAPP_LOGGING_ENABLED', false),
        'channel' => env('WHATSAPP_LOG_CHANNEL', 'default'),
    ],
];

PHP;

        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        file_put_contents($path, $configContent);
    }
}
