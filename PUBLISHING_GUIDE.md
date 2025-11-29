# Publishing Guide 📦

Follow these steps to publish your package to Packagist and GitHub.

## Step 1: Push to GitHub

1. **Initialize Git** (if not already done):

   ```bash
   git init
   git add .
   git commit -m "Initial commit: WhatsApp Manager Package v1.0"
   ```

2. **Create Repository on GitHub**:

   - Go to [GitHub New Repository](https://github.com/new).
   - Name it `whatsapp-manager`.
   - Do not initialize with README/gitignore (we already have them).

3. **Push Code**:

   ```bash
   git remote add origin https://github.com/emam/whatsapp-manager.git
   git branch -M main
   git push -u origin main
   ```

4. **Create a Release (Tag)**:
   Packagist uses Git tags for versioning.
   ```bash
   git tag v1.0.0
   git push origin v1.0.0
   ```

## Step 2: Submit to Packagist

1. Go to [Packagist Submit](https://packagist.org/packages/submit).
2. Log in with your account.
3. Enter your GitHub repository URL: `https://github.com/emam/whatsapp-manager`.
4. Click **Check** and then **Submit**.

## Step 3: Set Up Auto-Update Webhook

To make Packagist automatically update when you push to GitHub:

1. Go to your **GitHub Repository Settings** > **Webhooks**.
2. Click **Add webhook**.
3. **Payload URL**: `https://packagist.org/api/github`
4. **Content type**: `application/json`
5. **Secret**: (Get your API Token from Packagist Profile)
6. **Just the push event**: Selected.
7. Click **Add webhook**.

Alternatively, you can connect your GitHub account on Packagist profile settings for automatic setup.

## Step 4: Versioning Strategy

Use **Semantic Versioning** (SemVer): `MAJOR.MINOR.PATCH`

- **v1.0.0**: Initial release
- **v1.0.1**: Bug fix (backward compatible)
- **v1.1.0**: New feature (backward compatible)
- **v2.0.0**: Breaking change

To release a new version:

1. Make changes and commit.
2. Tag the release:
   ```bash
   git tag v1.0.1
   git push origin v1.0.1
   ```
3. Packagist will auto-update within minutes.

## Step 5: Verify Installation

Once published, anyone can install your package:

```bash
composer require emam/whatsapp-manager
```
