# Publishing Guide

This guide will help you publish this package to Packagist and GitHub.

## Prerequisites

1. GitHub account: `olotudammy`
2. Packagist account (create at https://packagist.org)
3. Composer installed

## Steps to Publish

### 1. Initialize Git Repository (if not already done)

```bash
git init
git add .
git commit -m "Initial commit"
```

### 2. Create GitHub Repository

1. Go to https://github.com/new
2. Repository name: `payment-gateways`
3. Description: "A Laravel package for integrating multiple payment gateways"
4. Set as Public
5. Do NOT initialize with README, .gitignore, or license (we already have them)
6. Click "Create repository"

### 3. Push to GitHub

```bash
git remote add origin https://github.com/olotudammy/payment-gateways.git
git branch -M main
git push -u origin main
```

### 4. Create a Release Tag

```bash
# Create and push a version tag
git tag -a v1.0.0 -m "Initial release"
git push origin v1.0.0
```

### 5. Submit to Packagist

1. Go to https://packagist.org/packages/submit
2. Enter repository URL: `https://github.com/olotudammy/payment-gateways`
3. Click "Check" and then "Submit"
4. Packagist will automatically detect your package

### 6. Enable Auto-Update (Optional but Recommended)

1. Go to your Packagist package page
2. Click "Settings"
3. Enable "GitHub Service Hook"
4. This will auto-update Packagist when you push new tags

## Package Installation

Once published, users can install your package with:

```bash
composer require olotudammy/payment-gateways
```

## Versioning

Follow [Semantic Versioning](https://semver.org/):
- **MAJOR** version for incompatible API changes
- **MINOR** version for new functionality in a backwards compatible manner
- **PATCH** version for backwards compatible bug fixes

Create new tags for releases:
```bash
git tag -a v1.0.1 -m "Bug fixes"
git push origin v1.0.1
```

## Testing Before Publishing

Make sure all tests pass:
```bash
composer install
composer test
```

## Notes

- The package name in `composer.json` is `olotudammy/payment-gateways`
- GitHub repository should be: `https://github.com/olotudammy/payment-gateways`
- Keep the namespace as `SoftPayment\PaymentGateways` (this is the internal namespace and doesn't need to match the package name)

