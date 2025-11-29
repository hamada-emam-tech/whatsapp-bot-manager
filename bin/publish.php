#!/usr/bin/env php
<?php

/**
 * WhatsApp Manager Publisher CLI
 * 
 * Command-line tool for publishing package files to your project.
 * 
 * Usage:
 *   php publish.php config              # Publish config file only
 *   php publish.php drivers             # Publish all drivers
 *   php publish.php driver Official     # Publish specific driver
 *   php publish.php messages            # Publish message classes
 *   php publish.php all                 # Publish everything
 *   php publish.php all --force         # Force overwrite existing files
 * 
 * @author Hamada Emam <hamada.emam.tech@gmail.com>
 */

// Autoload dependencies
$autoloadPaths = [
    __DIR__ . '/../vendor/autoload.php',
    __DIR__ . '/../../../autoload.php',
];

$autoloaded = false;
foreach ($autoloadPaths as $autoloadPath) {
    if (file_exists($autoloadPath)) {
        require_once $autoloadPath;
        $autoloaded = true;
        break;
    }
}

if (!$autoloaded) {
    echo "Error: Could not find autoload.php. Please run 'composer install' first.\n";
    exit(1);
}

use Emam\WhatsappManager\Publishing\Publisher;
use Emam\WhatsappManager\Exceptions\PublishException;

// ANSI color codes for terminal output
class Colors
{
    const GREEN = "\033[32m";
    const YELLOW = "\033[33m";
    const RED = "\033[31m";
    const BLUE = "\033[34m";
    const RESET = "\033[0m";
    const BOLD = "\033[1m";
}

/**
 * Print colored message
 */
function printMessage(string $message, string $color = Colors::RESET): void
{
    echo $color . $message . Colors::RESET . "\n";
}

/**
 * Print success message
 */
function printSuccess(string $message): void
{
    printMessage("✓ " . $message, Colors::GREEN);
}

/**
 * Print error message
 */
function printError(string $message): void
{
    printMessage("✗ " . $message, Colors::RED);
}

/**
 * Print info message
 */
function printInfo(string $message): void
{
    printMessage("ℹ " . $message, Colors::BLUE);
}

/**
 * Print warning message
 */
function printWarning(string $message): void
{
    printMessage("⚠ " . $message, Colors::YELLOW);
}

/**
 * Print header
 */
function printHeader(): void
{
    printMessage("\n" . str_repeat("=", 60), Colors::BOLD);
    printMessage("  WhatsApp Manager - File Publisher", Colors::BOLD);
    printMessage(str_repeat("=", 60) . "\n", Colors::BOLD);
}

/**
 * Print usage information
 */
function printUsage(): void
{
    printHeader();
    printInfo("Usage:");
    echo "  php publish.php <command> [options]\n\n";

    printInfo("Commands:");
    echo "  config              Publish configuration file\n";
    echo "  drivers             Publish all driver files\n";
    echo "  driver <name>       Publish specific driver (e.g., Official)\n";
    echo "  messages            Publish message classes\n";
    echo "  all                 Publish everything\n\n";

    printInfo("Options:");
    echo "  --force             Overwrite existing files\n";
    echo "  --project=<path>    Specify project root (default: current directory)\n\n";

    printInfo("Examples:");
    echo "  php publish.php config\n";
    echo "  php publish.php driver Official\n";
    echo "  php publish.php all --force\n";
    echo "  php publish.php config --project=/path/to/project\n\n";
}

// Parse command line arguments
$args = array_slice($argv, 1);

if (empty($args) || in_array('--help', $args) || in_array('-h', $args)) {
    printUsage();
    exit(0);
}

$command = $args[0];
$force = in_array('--force', $args);
$projectRoot = getcwd();

// Parse project root option
foreach ($args as $arg) {
    if (str_starts_with($arg, '--project=')) {
        $projectRoot = substr($arg, strlen('--project='));
        break;
    }
}

try {
    printHeader();

    // Create publisher instance
    $publisher = new Publisher($projectRoot);

    if ($force) {
        $publisher->setForce(true);
        printWarning("Force mode enabled - existing files will be overwritten");
    }

    printInfo("Project root: " . $projectRoot);
    echo "\n";

    // Execute command
    $published = [];

    switch ($command) {
        case 'config':
            printInfo("Publishing configuration file...");
            $published = $publisher->publishConfig();
            break;

        case 'drivers':
            printInfo("Publishing all drivers...");
            $published = $publisher->publishAllDrivers();
            break;

        case 'driver':
            if (!isset($args[1])) {
                printError("Please specify driver name (e.g., Official, Textly)");
                exit(1);
            }
            $driverName = $args[1];
            printInfo("Publishing {$driverName} driver...");
            $published = $publisher->publishDriver($driverName);
            break;

        case 'messages':
            printInfo("Publishing message classes...");
            $published = $publisher->publishMessages();
            break;

        case 'all':
            printInfo("Publishing all files...");
            $result = $publisher->publishAll();
            $published = array_merge(
                $result['config'] ?? [],
                $result['drivers'] ?? [],
                $result['messages'] ?? []
            );
            break;

        default:
            printError("Unknown command: {$command}");
            printUsage();
            exit(1);
    }

    // Print results
    echo "\n";
    printSuccess("Published " . count($published) . " file(s):");
    echo "\n";

    foreach ($published as $source => $dest) {
        $relativeDest = str_replace($projectRoot . '/', '', $dest);
        printMessage("  → " . $relativeDest, Colors::GREEN);
    }

    echo "\n";
    printSuccess("Publishing completed successfully!");
    echo "\n";
} catch (PublishException $e) {
    echo "\n";
    printError("Publishing failed: " . $e->getMessage());
    echo "\n";
    exit(1);
} catch (\Exception $e) {
    echo "\n";
    printError("Unexpected error: " . $e->getMessage());
    echo "\n";
    exit(1);
}
