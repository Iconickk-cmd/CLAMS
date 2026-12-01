# Chamira CLAMS

**Chamira Leveraged Advanced Management System**

Developed by CHAMIRA SYSTEMS, Chamira CLAMS is a multi-tenant Human Resource Management platform designed to serve multiple customer organisations with isolated HR data.

## Project status

Under active development. The current foundation includes company records, employee records, account classification, role scopes, tenant resolution, database constraints and automated security tests.

## Technology

- PHP 8.4+
- Laravel 12
- PostgreSQL 18
- Laravel Sanctum
- PHPUnit
- Angular frontend integration

## Architecture

- Shared PostgreSQL database with company-level data isolation.
- Each customer organisation has its own company record.
- Company-owned records are associated with a company.
- Company accounts belong to one company and link to an employee.
- Platform administrators are Chamira Systems accounts, not customer employees.
- Platform and company roles have separate scopes.
- Tenant access is enforced by the backend.

## Roles

Platform: SystemAdministrator.

Company: HRManager, HROfficer, Management, ReadOnly, Employee.

## Current implementation

- Company registration structure.
- Multi-tenant account classification.
- Company-scoped employee records.
- Company-specific employee number uniqueness.
- Optional same-company supervisor relationships.
- User-to-employee account relationships.
- Tenant context and middleware.
- Fail-closed employee tenant filtering.
- Company context API endpoint.
- PostgreSQL integrity constraints.
- Automated tenant isolation and account security tests.

## Development setup

Requirements: PHP 8.4+, Composer, PostgreSQL and the PHP pdo_pgsql extension.

1. Install dependencies: composer install
2. Copy .env.example to .env.
3. Configure PostgreSQL database credentials in .env.
4. Create the chamira_clams database.
5. Generate the key: php artisan key:generate
6. Run migrations: php artisan migrate
7. Start the API: php artisan serve

## Automated tests

Create a separate database named chamira_clams_test and configure .env.testing.

Run tests with: php artisan test --env=testing

Never run automated tests against a production database.

## API

API routes are defined in routes/api.php.

Company context: GET /api/company/context (authenticated company accounts only).

Authentication routes currently include POST /api/login, GET /api/me and POST /api/logout.

## Security principles

- Enforce tenant isolation on the server.
- Never trust client-supplied company IDs for access control.
- Keep platform permissions separate from company permissions.
- Protect environment files, passwords and tokens.
- Restrict and audit authorised support access to tenant data.

## Branding

CHAMIRA SYSTEMS

CLAMS | Chamira Leveraged Advanced Management System

Navy: #17264F

Blue: #315BCE