# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added
- Initial release
- Support for Paystack, Flutterwave, and Monnify payment gateways
- DTOs (Data Transfer Objects) for type-safe requests and responses
- Transaction and TransactionLog models with migrations
- `user_id` field in transactions table to track which user initiated each transaction
- User relationship on Transaction model
- Webhook support for all gateways
- Artisan commands: `payment-gateways:install`, `payment-gateways:publish`, `payment-gateways:migrate`
- Comprehensive unit and feature tests
- Programming to an interface for easy extensibility

### Features
- Initiate transaction (returns payment URL)
- Verify transaction
- Handle webhooks
- Automatic request/response logging
- User tracking for transactions
- Configurable gateway credentials
- Country-agnostic design - add any payment gateway from any country

