<laravel-boost-guidelines>
=== .ai/parsian rules ===

=== parsian architecture & api guidelines ===

# Parsian Commerce Backend — Engineering & Agent Guidelines

All agents working on this repository MUST strictly follow these standards derived from `Api-spec.md` (v1.0, PostgreSQL v4 schema).

## 1. Modular Domain Architecture & Thin Controllers

- **Thin Controllers Only:** Controllers under `app/Http/Controllers/Api/V1/{Domain}/` MUST stay minimal and only:
  1. Receive a typed `FormRequest` (or route-bound model/slug),
  2. Authorize via Laravel Policies (`$this->authorize(...)` / middleware) where applicable,
  3. Delegate all business logic, transactions, and caching to a Service/Action (`app/Services/{Domain}/...`),
  4. Return a standardized response via the `ApiResponse` trait (`successResponse`, `createdResponse`, `acceptedResponse`, `paginatedResponse`).
- **Zero Business Logic in Controllers:** Never place Eloquent queries, `DB::transaction`, validation arrays, or state transitions inside controllers.
- **Separation of Concerns:**
  - `app/Http/Controllers/Api/V1/{Domain}/` — HTTP endpoints with Scramble `#[Group(...)]`, `#[Response(...)]`, and summary PHPDoc.
  - `app/Http/Requests/Api/V1/{Domain}/` — FormRequests for input validation & query parameter rules.
  - `app/Http/Resources/Api/V1/{Domain}/` — `JsonResource` transformers. Never expose raw DB columns or price fields on public catalog/cart endpoints.
  - `app/Services/{Domain}/` — Domain business logic, `DB::transaction(...)`, `lockForUpdate()`, cache invalidation, and job dispatch.
  - `app/Policies/` — Laravel Policies protecting every customer/staff resource (returning `404 NOT_FOUND` when accessing another customer's order/receipt/file/address to prevent ID enumeration).
  - `app/Enums/` — PHP 8.1+ Backed Enums (`UserRole`, `CategorySegment`, `ErrorCode`, `SmsStatus`, `FileCollection`, etc.).
  - `app/Jobs/` — Queued jobs (`ShouldQueue`, and `ShouldBeEncrypted` for sensitive OTP dispatches).

## 2. Unified API Response & Error Envelope (`Api-spec.md` §2)

- **Mandatory Trait:** Every API controller inherits `App\Http\Concerns\ApiResponse` via base `App\Http\Controllers\Controller`. Never hand-roll `response()->json(...)` in controllers.
- **Request ID & Persian Normalization Middleware:**
  - `AssignRequestIdMiddleware` attaches `request_id` (`X-Request-Id` header + `Log::withContext` + `meta.request_id`).
  - `NormalizePersianInputMiddleware` normalizes Arabic `ي`/`ك` to Persian `ی`/`ک` and Persian/Arabic digits (`۰-۹`/`٠-٩`) to ASCII `0-9` on mobile numbers, codes, postal codes, and search queries.
- **Success Envelope:**
  - Single resource / payload: `{"data": ..., "meta": {"request_id": "..."}}`
  - Paginated list: `{"data": [...], "meta": {"request_id": "...", "current_page": 1, "last_page": 1, "per_page": 15, "total": 0}}`
- **Error Envelope:**
  - Domain / HTTP error: `{"error": {"code": "ERROR_CODE", "message": "..."}}`
  - Validation error (422): `{"error": {"code": "VALIDATION_ERROR", "message": "...", "fields": {"field": ["..."]}}}`
- **Standard Error Codes (`App\Enums\ErrorCode`):**
  - `UNAUTHENTICATED` (401), `FORBIDDEN` (403), `NOT_FOUND` (404), `INVALID_STATE` (409), `STALE_STATE` (409), `RECEIPT_DUPLICATE` (409), `QUOTE_EXPIRED` (410), `VALIDATION_ERROR` (422), `OTP_INVALID` (422), `OTP_EXPIRED` (422), `RATE_LIMITED` (429 with `Retry-After`).
- Services MUST throw `App\Exceptions\DomainException` rather than returning HTTP responses.

## 3. Standard Pagination, Sorting & Filtering (`Api-spec.md` §2 & §5.3)

- Paginated `FormRequest` classes extend `App\Http\Requests\Api\V1\PaginatedQueryRequest` (using `HasPaginationParameters` & `PaginationParams`):
  - `page` (int >= 1, default 1)
  - `per_page` (int 1..100, default 15)
  - `sort` (string, e.g. `-created_at` for descending, `created_at` for ascending, validated against an allowlist)
  - `filter[...]` / `spec[...]` structured query filters.

## 4. Data Types, PostgreSQL, Caching & Security (`Api-spec.md` §2 & §10)

- **PostgreSQL 17:** Use `jsonb` for `products.specs` (`GIN` `jsonb_path_ops`) and `pg_trgm` `GIN` indexes for `products.name` & `products.code`. Guard PostgreSQL-only `USING GIN` DDL with `if (DB::getDriverName() === 'pgsql')` so SQLite `:memory:` tests run cleanly.
- **Money & Quantities:** Monetary values are integer Rials (`unsignedBigInteger`); product quantities in JSON are decimal strings formatted to 2 decimal places (e.g., `"12.50"`). Timestamps are UTC ISO-8601.
- **OTP & Logging Security:** Hash OTPs with HMAC-SHA256 (`config('app.key')`), enforce `otps.attempts` max 5, dispatch OTP SMS via `ShouldBeEncrypted` queue job, and NEVER store raw OTPs in `sms_logs.params` or application logs.
- **Roles:** `customer`, `vendor`, `finance`, `admin`.
- **Caching:** Cache public `provinces`, `cities`, `categories`, and `units` in Laravel `Cache` with explicit invalidation on admin edits.

## 5. Localization & Separate Language Files (`lang/fa` & `lang/en`)

- **Zero Hardcoded UI/Error Text in PHP Classes:** Never hardcode Persian or English user-facing messages inside controllers, services, FormRequests, resources, or enums.
- **Dedicated Translation Files:** Store all localized strings in `lang/fa/` and `lang/en/` (`errors.php`, `messages.php`, `enums.php`, `validation.php`, `auth.php`, `pagination.php`, `passwords.php`) and resolve them with `__()` (e.g., `__('errors.'.$this->value)`, `__('messages.cart_item_not_found')`, `__('enums.user_role.'.$this->value)`).
- **Locale Resolution:** `SetLocale` middleware resolves the request locale from `Accept-Language` against `config('app.supported_locales')` (`['en', 'fa']`, defaulting to `fa`).

## 6. Scramble OpenAPI Documentation & Code Comments Language

- **English-Only Comments & OpenAPI Docs:** ALL source code comments (`//`, `/* ... */`), PHPDoc blocks, Scramble attributes (`#[Group]`, `#[HeaderParameter]`, `#[QueryParameter]`, `#[Response]`), FormRequest field docblocks, and `config/scramble.php` titles/descriptions MUST be written strictly in **English**. Never write Persian comments or Persian OpenAPI descriptions.
- Every controller MUST declare `#[Group('...')]`, `#[Response(...)]`, and concise English summary PHPDoc; FormRequests & JsonResources MUST stay strongly typed so `/docs/api` and `/docs/api.json` remain warning-free.
- Every endpoint and rule MUST have PHPUnit Feature & Unit tests (`RefreshDatabase` + Factories) covering happy paths, validation errors, error codes, rate limits, policies, and edge cases.
- Run `php artisan test`, `vendor/bin/pint --dirty --format agent`, and `php artisan scramble:export` before completing any task.

=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.5. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
