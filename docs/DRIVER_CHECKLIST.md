# Driver Development Checklist

Use this checklist when adding a new WhatsApp provider driver.

## Provider Information

- **Provider Name**: ******\_\_\_******
- **API Documentation**: ******\_\_\_******
- **Base URL**: ******\_\_\_******
- **Authentication Method**: ******\_\_\_******

---

## 📋 Implementation Checklist

### Phase 1: Setup & Scaffolding

- [ ] Run driver generator: `php bin/generate-driver.php ProviderName`
- [ ] Review generated files:
  - [ ] `src/Drivers/ProviderNameDriver.php`
  - [ ] `tests/Unit/ProviderNameDriverTest.php`
- [ ] Add driver to `WhatsappManager.php`
- [ ] Add base URL to `ProviderConfig.php`
- [ ] Add configuration to `config/whatsapp.php`
- [ ] Add environment variables to `.env.example`

### Phase 2: Core Implementation

- [ ] **Implement `send()` method**

  - [ ] Text messages
  - [ ] Image messages
  - [ ] Audio messages
  - [ ] Video messages
  - [ ] Document messages
  - [ ] Location messages
  - [ ] Contact messages
  - [ ] Template messages
  - [ ] Interactive messages (if supported)

- [ ] **Implement `buildPayload()` method**

  - [ ] Handle all message types
  - [ ] Map WhatsappMessage to provider format
  - [ ] Handle media URLs vs IDs
  - [ ] Handle captions and metadata

- [ ] **Implement `handleWebhook()` method**

  - [ ] Parse incoming messages
  - [ ] Parse status updates
  - [ ] Parse delivery receipts
  - [ ] Return standardized format

- [ ] **Configure fields**
  - [ ] Define required config fields
  - [ ] Define optional config fields
  - [ ] Set sensible defaults

### Phase 3: Error Handling

- [ ] Handle API errors gracefully
- [ ] Throw `WhatsappException` with clear messages
- [ ] Log errors appropriately
- [ ] Handle rate limiting (if applicable)
- [ ] Handle timeout scenarios
- [ ] Validate configuration on initialization

### Phase 4: Testing

- [ ] **Unit Tests**

  - [ ] Test successful message sending
  - [ ] Test error scenarios
  - [ ] Test webhook handling
  - [ ] Test configuration validation
  - [ ] Test all message types
  - [ ] Mock HTTP responses

- [ ] **Integration Tests** (Optional)

  - [ ] Test with real API (sandbox)
  - [ ] Test webhook validation
  - [ ] Test end-to-end flow

- [ ] **Run all tests**
  - [ ] `php vendor/bin/pest tests/Unit/ProviderNameDriverTest.php`
  - [ ] All tests passing (100%)

### Phase 5: Documentation

- [ ] **Code Documentation**

  - [ ] PHPDoc for class
  - [ ] PHPDoc for all methods
  - [ ] Parameter descriptions
  - [ ] Return type documentation
  - [ ] Exception documentation

- [ ] **Usage Documentation**

  - [ ] Add to README.md
  - [ ] Add to USAGE_GUIDE.md
  - [ ] Include code examples
  - [ ] Document configuration
  - [ ] Document limitations

- [ ] **API Mapping**
  - [ ] Document provider-specific features
  - [ ] Document unsupported features
  - [ ] Document workarounds

### Phase 6: Advanced Features (Optional)

- [ ] **Template Management**

  - [ ] Implement `TemplateService` interface
  - [ ] `getTemplates()`
  - [ ] `createTemplate()`
  - [ ] `deleteTemplate()`

- [ ] **Media Management**

  - [ ] `uploadMedia()`
  - [ ] `downloadMedia()`
  - [ ] `getMediaInfo()`

- [ ] **Additional Features**
  - [ ] Bulk messaging
  - [ ] Message scheduling
  - [ ] Analytics/reporting
  - [ ] Custom features

### Phase 7: Quality Assurance

- [ ] **Code Quality**

  - [ ] PSR-12 compliant
  - [ ] PHPStan level 5 passing
  - [ ] No code smells
  - [ ] DRY principle followed
  - [ ] SOLID principles followed

- [ ] **Security**

  - [ ] Secure credential storage
  - [ ] Input validation
  - [ ] Output sanitization
  - [ ] Webhook signature verification (if supported)

- [ ] **Performance**
  - [ ] Efficient HTTP requests
  - [ ] Proper timeout handling
  - [ ] Connection pooling (if applicable)
  - [ ] Caching (if applicable)

### Phase 8: Final Review

- [ ] Code review by peer
- [ ] All tests passing
- [ ] Documentation complete
- [ ] Examples working
- [ ] No TODOs remaining
- [ ] Changelog updated
- [ ] Version bumped (if needed)

---

## 🧪 Testing Commands

```bash
# Run driver tests
php vendor/bin/pest tests/Unit/ProviderNameDriverTest.php

# Run all tests
php vendor/bin/pest

# Run with coverage
php vendor/bin/pest --coverage

# Run PHPStan
vendor/bin/phpstan analyse

# Run PHP-CS-Fixer
vendor/bin/php-cs-fixer fix
```

---

## 📝 Example Usage

```php
use Emam\WhatsappManager\WhatsappManager;
use Emam\WhatsappManager\Messages\WhatsappMessage;

$config = require 'config/whatsapp.php';
$manager = new WhatsappManager($config);

// Send text message
$message = WhatsappMessage::create('Hello World');
$manager->driver('providername')->send('+1234567890', $message);

// Send image
$message = WhatsappMessage::create()
    ->image('https://example.com/image.png', 'Check this!');
$manager->driver('providername')->send('+1234567890', $message);
```

---

## 🐛 Common Issues

### Issue: "Configuration 'api_key' is required"

**Solution**: Add API key to config or .env file

### Issue: "Driver [providername] not supported"

**Solution**: Register driver in WhatsappManager.php

### Issue: "Base URL not configured"

**Solution**: Add base URL to ProviderConfig.php

### Issue: Tests failing

**Solution**: Check mock responses match provider format

---

## 📚 Resources

- [Adding New Driver Guide](ADDING_NEW_DRIVER.md)
- [Driver Interface](../src/Contracts/Driver.php)
- [AbstractDriver](../src/Drivers/AbstractDriver.php)
- [Existing Drivers](../src/Drivers/)
- [Test Examples](../tests/Unit/)

---

## ✅ Sign-off

- [ ] Developer: ******\_\_\_******
- [ ] Reviewer: ******\_\_\_******
- [ ] Date: ******\_\_\_******
- [ ] Ready for merge: Yes / No

---

**Notes:**

_Add any additional notes, considerations, or special requirements here._
