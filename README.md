# ATM API — Proweb Test Task

ATM-i idare eden REST API. Minimum eskinaz alqoritmi (Bounded Knapsack DP), iki valyuta destegi (AZN, USD), paralel sorgularda tehlukesiz cixaris, audit trail, idempotency ve rate limiting daxildir.

> **Postman:** API-ni rahat sinamaq ucun hazir collection ve environment fayllari `postman/` qovluqundadir:
>
> - `postman/ATM-API.postman_collection.json`
> - `postman/ATM-API.postman_environment.json`
>
> Postman-de **Import** dugmesi ile her ikisini secib environment-i aktiv etmek kifayetdir. Etrafli istifade qaydasi asagida [Postman](#postman) bolmesindedir.

## Texnologiya

- PHP 8.3+
- Laravel 13
- MySQL 8 (default test suite SQLite istifade edir)
- Sanctum (token auth)
- Pest 4

## Qurasdirma

```bash
composer install
cp .env.example .env
php artisan key:generate

# .env-de DB melumatlarini duzeltdikden sonra (default: mysql, host 127.0.0.1, db atm_task)
mysql -uroot -e "CREATE DATABASE IF NOT EXISTS atm_task"

php artisan migrate --seed
php artisan serve
```

Seed-den sonra asagidaki istifadeciler movcuddur (her ikisinin parolu `password`):

| Rol      | Email              |
|----------|--------------------|
| Admin    | `admin@atm.test`   |
| Customer | `customer@atm.test`|

Her istifadeciye bir AZN ve bir USD hesabi acilir, balans 1000-dir. Seed-lenen `ATM-001` her nominaldan 50 esinaz saxlayir.

## Endpoint-ler (v1)

Butun route-lar `/api/v1` prefix-i ile baslayir. `register`, `login`, `ping` istisna olmaqla butun endpoint-ler Sanctum bearer token teleb edir.

| Method   | Path                        | Qeyd                                                                    |
|----------|-----------------------------|-------------------------------------------------------------------------|
| `GET`    | `/ping`                     | Health check                                                            |
| `POST`   | `/auth/register`            | `name`, `email`, `password`, `password_confirmation`. Token qaytarir.   |
| `POST`   | `/auth/login`               | `email`, `password`, opsional `device_name`. Token qaytarir.            |
| `POST`   | `/auth/logout`              | Cari token-i silir.                                                     |
| `GET`    | `/accounts`                 | Authentifikasiyali istifadecinin hesablarini gosterir.                  |
| `POST`   | `/accounts`                 | `currency` (`AZN`/`USD`), opsional `initial_balance`.                   |
| `POST`   | `/atm/withdraw`             | `account_id`, `atm_id`, `amount`. Opsional `Idempotency-Key` header.    |
| `GET`    | `/transactions`             | Filterler: `account_id`, `type`, `status`, `from`, `to`, `per_page`.    |
| `GET`    | `/transactions/{id}`        | Policy: sahib ve ya admin (`can:view`).                                 |
| `DELETE` | `/transactions/{id}`        | Yalniz admin (`can:delete`). Balans + ATM stok bersa, soft-delete.      |

### Withdraw — minimum eskinaz alqoritmi

Withdraw endpoint-i seçilen ATM-in kassetlerine baxaraq Bounded Knapsack DP icra edir. Her zaman hem teleb edilen meblegi, hem de ATM stokunu odeyen **minimum** sayda eskinaz qaytarir; uygun kombinasiya tapilmasa `422 ATM_CANNOT_DISPENSE` qaytarir.

PDF nümünesi: `amount=125 AZN` → cavab `100×1, 20×1, 5×1`. Hesab balansi 125 azalir, ATM kassetleri uyğun sekilde decrement olunur.

### Idempotency

`POST /atm/withdraw`-a `Idempotency-Key: <unique>` header gondersen, eyni key ile teqekrar etdikde original cavab qaytarilir, yeni transaction yaranmir. Cache + DB unique constraint birlikde race halinda da qoruyur.

### Rate limiting

| Limiter   | Tetbiq olunan yer    | Limit                                |
|-----------|----------------------|--------------------------------------|
| `auth`    | register, login      | dequiqede 10 (IP uzre)               |
| `withdraw`| `/atm/withdraw`      | dequiqede 5 (user) + 20 (IP)         |
| `api`     | global               | dequiqede 60                         |

### Performans olcumu

Her `/api/*` sorğusu `PerformanceLogMiddleware`-de olculur ve `storage/logs/laravel.log`-a yazilir. Cavabda `X-Response-Time-Ms` header-i de var.

### Audit trail

Vacib hadiseler (`user.registered`, `user.logged_in`, `user.logged_out`, `account.created`, `withdraw.succeeded`, `withdraw.failed`, `transaction.deleted`) `AuditEvent` yayir. `WriteAuditLog` listener-i bunu tutub `audit_logs` cedvelina morph reference, IP ve user agent ile yazir.

## Testler

```bash
# Default suite (Unit + Feature, SQLite in-memory uzerinde isleyir)
vendor/bin/pest
```

Netice: **26 passed**.

```bash
# Concurrency integration testi (MySQL teleb edir)
DB_CONNECTION=mysql DB_DATABASE=atm_task vendor/bin/pest --testsuite=Integration
```

Bu test 10 paralel PHP prosesi yaradir, hami eyni hesaba (balans 500, amount 100) `WithdrawAction`-i çağırır ve dogrulayir:

- tam 5-i ugurla, 5-i `INSUFFICIENT_BALANCE` ile fail olur;
- final balans tam **0**-dir (overdraft yoxdur, double-spend yoxdur);
- ATM kasset decrement-leri verilen umumi mebleghe uygun gelir;
- `audit_logs`-da tam 5 `withdraw.succeeded` + 5 `withdraw.failed` qeydiyyat var.

Bu, teleb #8-i (paralel sorgularda balans ve ATM qaliginin qorunmasi) avtomatik testle isbatlayir.

## Postman

Hazir test collection-i ve environment-i `postman/` qovluqundadir. Postman-de **Import → Files** ile her iki fayli birlikde sec:

- `postman/ATM-API.postman_collection.json` — butun endpoint-ler ucun sorgular (Auth, Accounts, Withdraw, Transactions, Health)
- `postman/ATM-API.postman_environment.json` — `base_url`, `token`, `account_id`, `atm_id`, `transaction_id` deyiskenleri

Import bitdikden sonra sag yuxari kunc-de **ATM API (Local)** environment-i aktiv et. Default `base_url` `http://127.0.0.1:8000/api/v1`-dir, yeni `php artisan serve` islek olmalidir.

Collection script-leri ile bearer token, customer/admin user id, AZN account id ve dinamik `Idempotency-Key` avtomatik yadda saxlanir.

Tovsiye olunan axin:

1. **Auth → Login (Customer)** — token avtomatik yadda saxlanir.
2. **Accounts → List** — AZN `account_id`-si yadda saxlanir.
3. **Withdraw → Withdraw 125 AZN (PDF example)** — chained id-leri istifade edir.
4. **Transactions → List / Show**.
5. Admin emeliyyatlari ucun: **Auth → Login (Admin)** sonra **Transactions → Delete**.

## Memarlig

```
app/
├── Actions/V1/{Auth,Account,Withdraw,Transaction}/   single-action use case, method-injected
├── DTO/V1/                                           final readonly class, FormRequest-den qurulur
├── Enums/                                            backed enum-lar (UserRole, CurrencyCode, TransactionStatus, TransactionType, AuditAction)
├── Events/AuditEvent.php
├── Exceptions/Domain/                                statusCode + errorCode metoduna malik domain exception-lar
├── Http/
│   ├── Controllers/Api/V1/                           single-action controller (__invoke), yalniz yonlendirir
│   ├── Middleware/                                   IdempotencyMiddleware, PerformanceLogMiddleware
│   ├── Requests/V1/                                  FormRequest validation + authorize
│   └── Resources/V1/                                 JsonResource wrapper-leri
├── Listeners/WriteAuditLog.php                       AuditEvent ucun auto-discovered handler
├── Models/                                           enum cast-li Eloquent model-leri
├── Pipelines/Withdraw/                               WithdrawContext + 8 pipeline addimi
├── Policies/TransactionPolicy.php                    view + delete qaydalari (admin gate)
├── Services/Withdraw/                                BanknoteCalculatorService (Bounded Knapsack DP)
└── Support/Responses/ApiResponse.php                 success/error envelope
```

Withdraw sorgusu mustaqil step-lerden ibaret bir `Pipeline`-den keçir:

```
CheckIdempotencyStep
  → LoadAtmStep
  → LoadAccountStep              (lockForUpdate)
  → ValidateAmountStep
  → CheckBalanceStep
  → CalculateBanknotesStep       (kassetleri lockForUpdate edir + DP)
  → PersistTransactionStep       (balans + kasset decrement, transaction + breakdown yaratmaq)
  → DispatchAuditEventStep
```

Pipeline-in tamami `DB::transaction` icinde icra olunur. Ugursuzluq `DomainException` atir, `bootstrap/app.php`-deki merkezi handler onu JSON error-a cevirir, `WithdrawAction` ise `withdraw.failed` audit qeydi yazir.

## License

MIT
