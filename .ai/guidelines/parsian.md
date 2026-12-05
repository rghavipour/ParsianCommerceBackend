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
