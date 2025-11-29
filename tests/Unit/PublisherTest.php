<?php

/**
 * Publisher Tests
 * 
 * Comprehensive tests for the Publisher class, ensuring proper file
 * publishing, directory creation, error handling, and force mode.
 */

use Emam\WhatsappManager\Publishing\Publisher;
use Emam\WhatsappManager\Exceptions\PublishException;

/**
 * Helper function to recursively remove directory
 */
function removeTestDirectory(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }

    $files = array_diff(scandir($dir), ['.', '..']);

    foreach ($files as $file) {
        $path = $dir . '/' . $file;
        is_dir($path) ? removeTestDirectory($path) : unlink($path);
    }

    rmdir($dir);
}

/**
 * Mock env() function for testing
 */
if (!function_exists('env')) {
    function env(string $key, mixed $default = null): mixed
    {
        return $_ENV[$key] ?? $default;
    }
}

describe('Publisher', function () {

    beforeEach(function () {
        // Create temporary directories for testing
        $this->testProjectRoot = sys_get_temp_dir() . '/whatsapp_test_project_' . uniqid();
        $this->testPackageRoot = __DIR__ . '/../..';

        mkdir($this->testProjectRoot, 0755, true);
    });

    afterEach(function () {
        // Clean up test directories
        if (is_dir($this->testProjectRoot)) {
            removeTestDirectory($this->testProjectRoot);
        }
    });

    test('can create publisher instance', function () {
        $publisher = new Publisher($this->testProjectRoot, $this->testPackageRoot);
        expect($publisher)->toBeInstanceOf(Publisher::class);
    });

    test('throws exception for non-existent project root', function () {
        expect(fn() => new Publisher('/non/existent/path', $this->testPackageRoot))
            ->toThrow(PublishException::class);
    });

    test('can set force mode', function () {
        $publisher = new Publisher($this->testProjectRoot, $this->testPackageRoot);
        $result = $publisher->setForce(true);

        expect($result)->toBeInstanceOf(Publisher::class);
    });

    test('can publish config file', function () {
        $publisher = new Publisher($this->testProjectRoot, $this->testPackageRoot);
        $published = $publisher->publishConfig();

        expect($published)->toBeArray();
        expect(count($published))->toBe(1);

        // Check if config file was created
        $configPath = $this->testProjectRoot . '/config/whatsapp.php';
        expect(file_exists($configPath))->toBeTrue();

        // Verify file content
        $content = file_get_contents($configPath);
        expect($content)->toContain('WhatsApp Manager Configuration');
        expect($content)->toContain("'default'");
        expect($content)->toContain("'drivers'");
    });

    test('config file contains all driver configurations', function () {
        $publisher = new Publisher($this->testProjectRoot, $this->testPackageRoot);
        $publisher->publishConfig();

        $configPath = $this->testProjectRoot . '/config/whatsapp.php';
        $content = file_get_contents($configPath);

        expect($content)->toContain("'official'");
        expect($content)->toContain("'textly'");
        expect($content)->toContain("'ultramsg'");
        expect($content)->toContain("'wapilot'");
    });

    test('throws exception when publishing to existing file without force', function () {
        $publisher = new Publisher($this->testProjectRoot, $this->testPackageRoot);

        // First publish
        $publisher->publishConfig();

        // Second publish should fail
        expect(fn() => $publisher->publishConfig())
            ->toThrow(PublishException::class);
    });

    test('can overwrite existing file with force mode', function () {
        $publisher = new Publisher($this->testProjectRoot, $this->testPackageRoot);

        // First publish
        $publisher->publishConfig();

        // Modify the file
        $configPath = $this->testProjectRoot . '/config/whatsapp.php';
        file_put_contents($configPath, '<?php // modified');

        // Second publish with force
        $publisher->setForce(true)->publishConfig();

        // Verify file was overwritten
        $content = file_get_contents($configPath);
        expect($content)->toContain('WhatsApp Manager Configuration');
    });

    test('creates nested directories automatically', function () {
        $publisher = new Publisher($this->testProjectRoot, $this->testPackageRoot);
        $publisher->publishConfig('deep/nested/config');

        $configPath = $this->testProjectRoot . '/deep/nested/config/whatsapp.php';
        expect(file_exists($configPath))->toBeTrue();
    });

    test('tracks published files', function () {
        $publisher = new Publisher($this->testProjectRoot, $this->testPackageRoot);
        $publisher->publishConfig();

        $publishedFiles = $publisher->getPublishedFiles();
        expect($publishedFiles)->toBeArray();
        expect(count($publishedFiles))->toBeGreaterThan(0);
    });

    test('published files are writable', function () {
        $publisher = new Publisher($this->testProjectRoot, $this->testPackageRoot);
        $publisher->publishConfig();

        $configPath = $this->testProjectRoot . '/config/whatsapp.php';
        expect(is_writable($configPath))->toBeTrue();
    });

    test('can publish to custom directory', function () {
        $publisher = new Publisher($this->testProjectRoot, $this->testPackageRoot);
        $publisher->publishConfig('custom/config/path');

        $configPath = $this->testProjectRoot . '/custom/config/path/whatsapp.php';
        expect(file_exists($configPath))->toBeTrue();
    });

    test('handles trailing slashes in directory paths', function () {
        $publisher = new Publisher($this->testProjectRoot . '/', $this->testPackageRoot);
        $publisher->publishConfig('config/');

        $configPath = $this->testProjectRoot . '/config/whatsapp.php';
        expect(file_exists($configPath))->toBeTrue();
    });

    test('config file is valid PHP', function () {
        $publisher = new Publisher($this->testProjectRoot, $this->testPackageRoot);
        $publisher->publishConfig();

        $configPath = $this->testProjectRoot . '/config/whatsapp.php';

        // Try to include the file
        $config = include $configPath;

        expect($config)->toBeArray();
        expect($config)->toHaveKey('default');
        expect($config)->toHaveKey('drivers');
    });

    test('config file has correct structure', function () {
        $publisher = new Publisher($this->testProjectRoot, $this->testPackageRoot);
        $publisher->publishConfig();

        $configPath = $this->testProjectRoot . '/config/whatsapp.php';
        $config = include $configPath;

        expect($config['drivers'])->toHaveKey('official');
        expect($config['drivers'])->toHaveKey('textly');
        expect($config['drivers'])->toHaveKey('ultramsg');
        expect($config['drivers'])->toHaveKey('wapilot');
    });

    test('config file includes webhook configuration', function () {
        $publisher = new Publisher($this->testProjectRoot, $this->testPackageRoot);
        $publisher->publishConfig();

        $configPath = $this->testProjectRoot . '/config/whatsapp.php';
        $config = include $configPath;

        expect($config)->toHaveKey('webhook');
        expect($config['webhook'])->toHaveKey('enabled');
        expect($config['webhook'])->toHaveKey('verify_signature');
    });

    test('config file includes logging configuration', function () {
        $publisher = new Publisher($this->testProjectRoot, $this->testPackageRoot);
        $publisher->publishConfig();

        $configPath = $this->testProjectRoot . '/config/whatsapp.php';
        $config = include $configPath;

        expect($config)->toHaveKey('logging');
        expect($config['logging'])->toHaveKey('enabled');
        expect($config['logging'])->toHaveKey('channel');
    });

    test('supports method chaining', function () {
        $publisher = new Publisher($this->testProjectRoot, $this->testPackageRoot);

        $result = $publisher->setForce(true);
        expect($result)->toBeInstanceOf(Publisher::class);
    });
})->group('publisher');
