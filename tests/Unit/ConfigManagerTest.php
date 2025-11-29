<?php

/**
 * Configuration Manager Tests
 * 
 * Tests for the ConfigManager class, ensuring proper configuration
 * management, dot notation support, validation, and multiple config sources.
 */

use Emam\WhatsappManager\Config\ConfigManager;
use Emam\WhatsappManager\Exceptions\ConfigException;

describe('ConfigManager', function () {

    test('can create instance with empty config', function () {
        $config = new ConfigManager();
        expect($config->all())->toBeArray()->toBeEmpty();
    });

    test('can create instance with initial config', function () {
        $config = new ConfigManager(['key' => 'value']);
        expect($config->all())->toBe(['key' => 'value']);
    });

    test('can get direct config value', function () {
        $config = new ConfigManager(['name' => 'test']);
        expect($config->get('name'))->toBe('test');
    });

    test('returns default when key does not exist', function () {
        $config = new ConfigManager();
        expect($config->get('missing', 'default'))->toBe('default');
    });

    test('can get nested config value with dot notation', function () {
        $config = new ConfigManager([
            'drivers' => [
                'official' => [
                    'token' => 'abc123'
                ]
            ]
        ]);

        expect($config->get('drivers.official.token'))->toBe('abc123');
    });

    test('returns default for missing nested key', function () {
        $config = new ConfigManager(['drivers' => []]);
        expect($config->get('drivers.official.token', 'default'))->toBe('default');
    });

    test('can set direct config value', function () {
        $config = new ConfigManager();
        $config->set('name', 'test');
        expect($config->get('name'))->toBe('test');
    });

    test('can set nested config value with dot notation', function () {
        $config = new ConfigManager();
        $config->set('drivers.official.token', 'abc123');

        expect($config->get('drivers.official.token'))->toBe('abc123');
        expect($config->get('drivers'))->toBeArray();
        expect($config->get('drivers.official'))->toBeArray();
    });

    test('can check if direct key exists', function () {
        $config = new ConfigManager(['name' => 'test']);
        expect($config->has('name'))->toBeTrue();
        expect($config->has('missing'))->toBeFalse();
    });

    test('can check if nested key exists', function () {
        $config = new ConfigManager([
            'drivers' => [
                'official' => [
                    'token' => 'abc123'
                ]
            ]
        ]);

        expect($config->has('drivers.official.token'))->toBeTrue();
        expect($config->has('drivers.official.missing'))->toBeFalse();
    });

    test('validates required keys successfully', function () {
        $config = new ConfigManager([
            'token' => 'abc123',
            'phone' => '1234567890'
        ]);

        expect($config->validate(['token', 'phone']))->toBeTrue();
    });

    test('throws exception when required key is missing', function () {
        $config = new ConfigManager(['token' => 'abc123']);

        expect(fn() => $config->validate(['token', 'phone']))
            ->toThrow(ConfigException::class);
    });

    test('throws exception when required key is empty', function () {
        $config = new ConfigManager(['token' => '']);

        expect(fn() => $config->validate(['token']))
            ->toThrow(ConfigException::class);
    });

    test('allows zero as valid value', function () {
        $config = new ConfigManager(['count' => 0]);
        expect($config->validate(['count']))->toBeTrue();
    });

    test('allows string zero as valid value', function () {
        $config = new ConfigManager(['count' => '0']);
        expect($config->validate(['count']))->toBeTrue();
    });

    test('allows false as valid value', function () {
        $config = new ConfigManager(['enabled' => false]);
        expect($config->validate(['enabled']))->toBeTrue();
    });

    test('can merge additional configuration', function () {
        $config = new ConfigManager(['key1' => 'value1']);
        $config->merge(['key2' => 'value2']);

        expect($config->get('key1'))->toBe('value1');
        expect($config->get('key2'))->toBe('value2');
    });

    test('merge overwrites existing keys', function () {
        $config = new ConfigManager(['key' => 'old']);
        $config->merge(['key' => 'new']);

        expect($config->get('key'))->toBe('new');
    });

    test('can load from JSON file', function () {
        // Create temporary JSON file
        $tempFile = sys_get_temp_dir() . '/test_config_' . uniqid() . '.json';
        file_put_contents($tempFile, json_encode(['test' => 'value']));

        $config = new ConfigManager();
        $config->loadFromJson($tempFile);

        expect($config->get('test'))->toBe('value');

        // Cleanup
        unlink($tempFile);
    });

    test('throws exception for non-existent JSON file', function () {
        $config = new ConfigManager();

        expect(fn() => $config->loadFromJson('/non/existent/file.json'))
            ->toThrow(ConfigException::class);
    });

    test('throws exception for invalid JSON', function () {
        // Create temporary file with invalid JSON
        $tempFile = sys_get_temp_dir() . '/invalid_' . uniqid() . '.json';
        file_put_contents($tempFile, '{invalid json}');

        $config = new ConfigManager();

        expect(fn() => $config->loadFromJson($tempFile))
            ->toThrow(ConfigException::class);

        // Cleanup
        unlink($tempFile);
    });

    test('can load from environment variables', function () {
        // Set test environment variables
        $_ENV['WHATSAPP_DRIVER_TOKEN'] = 'env_token';
        $_ENV['WHATSAPP_DRIVER_PHONE'] = '1234567890';
        $_ENV['OTHER_VAR'] = 'ignored';

        $config = new ConfigManager();
        $config->loadFromEnv('WHATSAPP_');

        expect($config->get('driver.token'))->toBe('env_token');
        expect($config->get('driver.phone'))->toBe('1234567890');
        expect($config->has('other.var'))->toBeFalse();

        // Cleanup
        unset($_ENV['WHATSAPP_DRIVER_TOKEN']);
        unset($_ENV['WHATSAPP_DRIVER_PHONE']);
        unset($_ENV['OTHER_VAR']);
    });

    test('supports method chaining', function () {
        $config = new ConfigManager();

        $result = $config
            ->merge(['key1' => 'value1'])
            ->merge(['key2' => 'value2']);

        expect($result)->toBeInstanceOf(ConfigManager::class);
        expect($config->get('key1'))->toBe('value1');
        expect($config->get('key2'))->toBe('value2');
    });
});
