# Design Patterns Deep Dive

This document extracts and explains the design patterns used in this package, why they fit, how they collaborate, and where to find them in the codebase.

## 1) Strategy Pattern

- Intent: Define a family of algorithms (sending via different WhatsApp providers), encapsulate each one, and make them interchangeable at runtime behind a common contract.
- Why here: Each provider (Official/Meta, Textly, Ultramsg, WaPilot, …) differs in endpoints/payloads/auth. Callers need a single "send message" capability regardless of the provider.
- Where in code:
  - Contract: `src/Contracts/DriverInterface.php`
  - Concrete strategies: `src/Drivers/OfficialDriver.php`, `TextlyDriver.php`, `UltramsgDriver.php`, `WaPilotDriver.php`
  - Shared base: `src/Drivers/AbstractDriver.php`
- Usage: `Manager->driver('official')->send(...)` returns a `DriverInterface` implementation. Caller is oblivious to which provider is behind it.
- Benefits: Separation of concerns, easy provider swapping/extension.
- Trade-offs: Keep behavior parity and consistent contract semantics across drivers.

## 2) Factory (Factory Method / Simple Factory in Manager)

- Intent: Centralize/encapsulate object creation so clients don’t construct drivers directly.
- Why here: Drivers require config (tokens, IDs, base URLs). Discovery/extension belongs in one place.
- Where in code: `src/Manager.php` (`createDriver()` and `driver()`)
- Usage: `Manager::driver($name)` checks cache and calls `createDriver($name)` when needed. Optional extension via custom creators.
- Benefits: Clean construction concerns, supports custom drivers without changing core.
- Trade-offs: Manager must know how to resolve a driver name to a class/creator.

## 3) Registry Pattern (instance cache in Manager)

- Intent: Keep a central registry/cache of driver instances and reuse them.
- Why here: Driver creation may set up HTTP clients and parse config; reuse is efficient and yields consistent behavior.
- Where in code: `src/Manager.php` with `$drivers` array and `driver()` method.
- Usage: Once created, a driver is stored; subsequent calls for that name return the cached instance.
- Benefits: Performance and consistent lifecycle per run.
- Trade-offs: Avoid mutable, cross-call state in driver instances unless deliberately managed.

## 4) Facade Pattern

- Intent: Expose a simplified interface over the subsystem so users can call a single entry point.
- Why here: Consumers prefer `Whatsapp::send()` over wiring managers and config each time.
- Where in code: `src/Whatsapp.php`
- Usage: Static calls proxy to an underlying `Manager` which still uses Factory/Registry/Strategy internally.
- Benefits: Clean API for consumers, hides complexity.
- Trade-offs: Static facades can obscure dependencies; keep test seams for injection/mocking.

## 5) Template Method (in AbstractDriver)

- Intent: Define algorithm skeleton in a base class, letting subclasses override steps.
- Why here: Common flow across providers (validation, payload building, HTTP call, error handling) with provider-specific differences.
- Where in code: `src/Drivers/AbstractDriver.php` with overridable hooks (e.g., `endpoint()`, `headers()`, `preparePayload()`), used by concrete drivers.
- Usage: Concrete drivers override hooks; shared flow enforces consistency and reduces duplication.
- Benefits: Shared lifecycle and logic centralization.
- Trade-offs: Inheritance coupling; keep the base lean and cohesive.

## 6) Adapter Pattern (drivers as adapters)

- Intent: Convert provider-specific API (endpoints/payloads/responses) into a common contract and domain model.
- Why here: Each provider’s API differs; drivers adapt to `DriverInterface` and domain objects like `WhatsappMessage`.
- Where in code: `src/Drivers/*Driver.php` mapping between `WhatsappMessage` and provider payloads, and normalizing responses/errors.
- Usage: Client supplies `WhatsappMessage`; driver adapts to exact provider call.
- Benefits: Provider-agnostic consumer code.
- Trade-offs: Keep adapters updated as provider APIs evolve.

## 7) Fluent Builder (Message object)

- Intent: Provide a fluent, expressive API to build complex messages without exposing internal representation.
- Why here: WhatsApp messages vary (text, template, media, interactive). A fluent builder keeps client code readable and robust.
- Where in code: `src/Messages/WhatsappMessage.php`
- Usage: `WhatsappMessage::text('Hi')->button(...)->media(...)` then `driver->send(...)`.
- Benefits: Encapsulated validation and structure; reduces brittle array usage.
- Trade-offs: Keep the builder cohesive; avoid turning it into a catch-all.

---

## Collaboration of Patterns (End-to-End)

1. Client builds a `WhatsappMessage` using the fluent builder.
2. Client calls `Manager->driver('official')->send(...)`.
3. Manager uses Factory logic to instantiate the driver if needed and caches it via the Registry.
4. The driver acts as an Adapter to the provider’s API; often following a Template Method in `AbstractDriver` to run common steps.
5. Optionally, clients call through the `Whatsapp` Facade for an even simpler API that internally reaches the Manager.

---

## SOLID Alignment (Brief)

- SRP: Drivers (provider logic), Manager (resolve/create/cache), WhatsappMessage (message shape), Config (configuration), Whatsapp (facade).
- OCP: Add new drivers by implementing `DriverInterface` (or extending `AbstractDriver`) without modifying clients.
- LSP: Any `DriverInterface` implementation must be substitutable.
- ISP: `DriverInterface` is minimal and focused on WhatsApp operations.
- DIP: High-level modules (Manager/Facade) depend on the `DriverInterface` abstraction.

---

## Practical Extension Guide

- Implement a new driver under `src/Drivers` that implements `Contracts/DriverInterface` (or extends `AbstractDriver`).
- Map `WhatsappMessage` to your provider’s payload; normalize responses and errors.
- Register config under `drivers[name]` and optionally use `Manager::extend('name', fn ($config) => new YourDriver($config))`.
- Keep provider details inside the driver; expose only domain types and consistent exceptions outward.

---

## References in Repo

- Contracts: `src/Contracts/DriverInterface.php`
- Drivers: `src/Drivers/*`
- Manager: `src/Manager.php`
- Facade: `src/Whatsapp.php`
- Message: `src/Messages/WhatsappMessage.php`
- Config: `src/Support/Config.php`, `src/Support/ProviderConfig.php`
