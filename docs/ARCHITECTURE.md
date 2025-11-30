# Architecture Deep Dive: The Manager Pattern

This document explains the architectural patterns used in the **Whatsapp Manager Package**. We follow the "Manager" architectural pattern commonly found in Laravel (e.g., `Cache`, `Filesystem`, `Auth`).

The **Manager Pattern** is not a single design pattern but a composition of four distinct "Gang of Four" patterns working in harmony:

1. **Strategy Pattern**
2. **Factory Pattern**
3. **Registry Pattern**
4. **Facade Pattern**

---

## 1. The Strategy Pattern (The "What")

**Concept:** Defines a family of algorithms (drivers), encapsulates each one, and makes them interchangeable. It allows the client to choose an algorithm from a family of algorithms at runtime.

**In Our Code:**
We define a contract that all drivers must follow. This ensures that whether we are using `Textly`, `Official`, or `Twilio`, the method to send a message is always the same.

- **Contract:** `src/Contracts/DriverInterface.php`
- **Concrete Strategies:**
  - `src/Drivers/TextlyDriver.php`
  - `src/Drivers/OfficialDriver.php` (Meta/Facebook)
  - `src/Drivers/UltramsgDriver.php`
  - `src/Drivers/WaPilotDriver.php`
  - `src/Drivers/AbstractDriver.php` (Base strategy with shared HTTP logic)

**Code Reference:**

```php
// src/Contracts/DriverInterface.php
interface DriverInterface {
    public function send(string $to, $message): void;
}

// src/Drivers/TextlyDriver.php
class TextlyDriver extends AbstractDriver {
    public function send(string $to, $message): void { ... }
}

// src/Drivers/OfficialDriver.php
class OfficialDriver extends AbstractDriver {
    public function send(string $to, WhatsappMessage $message): void { ... }
}
```

## 5. Unified Message Object

**Concept:** Instead of passing raw strings or arrays, we use a unified `WhatsappMessage` object. This ensures type safety and provides a fluent API for building complex messages (templates, interactive buttons, etc.).

**Code Reference:**

```php
// src/Messages/WhatsappMessage.php
$message = WhatsappMessage::create('Hello')
    ->template('hello_world', 'en_US')
    ->interactive([...]);

$manager->driver()->send('123456', $message);
```

## 6. Centralized Configuration

**Concept:** API Endpoints and Versions are centralized in `ProviderConfig` to make updates easier and ensure consistency across the package.

**Code Reference:**

```php
// src/Support/ProviderConfig.php
class ProviderConfig {
    public const OFFICIAL_BASE_URL = 'https://graph.facebook.com';
    public const OFFICIAL_API_VERSION = 'v23.0';
    // ...
}
```

---

## 2. The Factory Pattern (The "How")

**Concept:** Handles the logic of object creation. It separates the "use" of an object from its "construction."

**In Our Code:**
The `Manager` class acts as the Factory. It decides _how_ to build a driver based on the configuration. It handles checking for custom drivers or auto-discovering native drivers.

- **Location:** `src/Manager.php` -> `createDriver()` method.

**Code Reference:**

```php
// src/Manager.php
protected function createDriver(string $name): DriverInterface
{
    // 1. Check for custom creators (Extension point)
    if (isset($this->customCreators[$name])) { ... }

    // 2. Auto-discovery (Native Factory logic)
    $class = "Emam\\WhatsappManager\\Drivers\\" . ucfirst($name) . "Driver";
    return new $class(...);
}
```

---

## 3. The Registry Pattern (The "Where")

**Concept:** Acts as a repository or cache to store created instances. It ensures that we don't re-instantiate the same driver multiple times (Singleton behavior per driver).

**In Our Code:**
The `Manager` class maintains an array of active drivers. When you request a driver, it checks this array first.

- **Location:** `src/Manager.php` -> `$drivers` property and `driver()` method.

**Code Reference:**

```php
// src/Manager.php
protected array $drivers = []; // <--- The Registry

public function driver(?string $name = null): DriverInterface
{
    // ...
    if (!isset($this->drivers[$name])) {
        $this->drivers[$name] = $this->createDriver($name); // <--- Store in Registry
    }
    return $this->drivers[$name]; // <--- Retrieve from Registry
}
```

---

## 4. The Facade Pattern (The "Face")

**Concept:** Provides a simplified static interface to a complex underlying system. It hides the complexity of the Manager instantiation and provides a clean, static syntax.

**In Our Code:**
The `Whatsapp` class acts as the Facade. It proxies static calls to the underlying `Manager` instance.

- **Location:** `src/Whatsapp.php`

**Code Reference:**

```php
// src/Whatsapp.php
public static function __callStatic($method, $args)
{
    // Proxies calls like Whatsapp::send() -> Manager->driver()->send()
    return static::$manager->driver()->{$method}(...$args);
}
```

---

## Visualizing the Architecture

### Class Diagram

```mermaid
classDiagram
    class Whatsapp {
        <<Facade>>
        +static send()
        +static driver()
    }

    class Manager {
        <<Factory + Registry>>
        -drivers: array
        -config: array
        +driver(name): DriverInterface
        +extend(name, closure)
        #createDriver(name)
    }

    class DriverInterface {
        <<Interface>>
        +send(to, message)
    }

    class TextlyDriver {
        <<Strategy>>
        +send(to, message)
    }

    class OfficialDriver {
        <<Strategy>>
        +send(to, message)
    }

    Whatsapp ..> Manager : Proxies to
    Manager o-- DriverInterface : Manages
    TextlyDriver ..|> DriverInterface : Implements
    OfficialDriver ..|> DriverInterface : Implements
```

### Execution Flow (Sequence Diagram)

When you call `Whatsapp::send(...)`:

```mermaid
sequenceDiagram
    participant User
    participant Whatsapp (Facade)
    participant Manager
    participant Registry (Array)
    participant TextlyDriver (Strategy)

    User->>Whatsapp: send("123", "Hello")
    Note over Whatsapp: __callStatic triggers
    Whatsapp->>Manager: driver()

    Manager->>Registry: isset(drivers['textly'])?
    alt Driver Exists
        Registry-->>Manager: return instance
    else Driver Not Created
        Manager->>Manager: createDriver('textly')
        Manager-->>TextlyDriver: new TextlyDriver(config)
        TextlyDriver-->>Manager: instance
        Manager->>Registry: save instance
    end

    Manager-->>Whatsapp: return Driver Instance
    Whatsapp->>TextlyDriver: send("123", "Hello")
    TextlyDriver-->>User: (Message Sent)
```

## Summary of Benefits

1. **Extensibility:** Users can add new drivers using `Manager::extend()` without modifying the package code (Open/Closed Principle).
2. **Maintainability:** Each driver logic is isolated in its own class (Single Responsibility Principle).
3. **Performance:** Drivers are lazily loaded and cached (Registry Pattern).
4. **Usability:** The Facade provides a clean, expressive API for the end-user.

---

## SOLID Principles in This Package

- Single Responsibility Principle (SRP)
  - Drivers (e.g., OfficialDriver, TextlyDriver, UltramsgDriver, WaPilotDriver) each encapsulate only provider-specific logic.
  - WhatsappMessage solely represents the domain message with a fluent builder for payload construction.
  - Manager is responsible for driver resolution, instantiation, and caching (Factory + Registry concerns only).
  - Config and ProviderConfig encapsulate configuration and provider constants separate from behavior.
  - Whatsapp acts as a Facade to simplify consumption.

- Open/Closed Principle (OCP)
  - Add a new driver by creating a class that implements DriverInterface (or extends AbstractDriver) without modifying existing classes.
  - Manager::extend allows runtime registration of custom drivers, avoiding changes to core.

- Liskov Substitution Principle (LSP)
  - Any DriverInterface implementation can replace another without breaking clients; Manager and Whatsapp depend on the interface, not concrete classes.

- Interface Segregation Principle (ISP)
  - DriverInterface exposes only WhatsApp-related message operations required by the package; no extraneous methods are forced on drivers.

- Dependency Inversion Principle (DIP)
  - High-level modules (Manager/Whatsapp) depend on abstractions (DriverInterface) rather than concrete drivers.
  - Drivers depend on configuration abstractions (ProviderConfig/Config), not on high-level clients.

---

## Testing

This package uses Pest for unit tests and requires only native PHP tooling (no framework).

- Install dependencies:
  - composer install
- Run tests:
  - composer test
- Run with coverage (if Xdebug or PCOV enabled):
  - composer test:cov
- Static analysis:
  - composer lint
- Code style check/fix:
  - composer cs
  - composer cs:fix

Test structure:
- tests/Unit contains unit tests for the Manager and drivers.
- tests/Unit/Pest.php configures Pest for the suite.

Notes:
- Tests create and exercise drivers via the Manager just like consumers would, ensuring design patterns remain intact and behavior consistent across providers.
