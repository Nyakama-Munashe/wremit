# Wiremit Transfers API

A small Laravel API for creating and viewing USD transfers to a customer's saved recipients. This take-home focuses on backend behavior, SQL, validation, and automated tests.

## Requirements

- PHP 8.5 with `intl` and `pdo_sqlite` enabled
- Composer
- Python 3 (only needed for the optional query runner below)

## Run locally

From the project directory in PowerShell:

```powershell
Copy-Item .env.example .env
php artisan key:generate
if (-not (Test-Path database/database.sqlite)) { New-Item database/database.sqlite -ItemType File | Out-Null }
php artisan migrate --seed
php artisan serve
```

The API and transfer dashboard are available at `http://127.0.0.1:8000`. The seeder adds three sample customers, four recipients, and ten transfers. It is safe to run more than once.

## Run tests

```powershell
composer install
php artisan test --compact
```

The test environment uses an in-memory SQLite database. Tests cover pricing examples, creating and validating transfers, recipient ownership, reading, cancellation, customer listing and filtering, and the health endpoint.

## API

All responses are JSON. Transfer amounts are decimal strings with up to two fractional digits. Invalid input returns `400`, a missing transfer returns `404`, and trying to cancel a non-pending transfer returns `409`.

| Method | Path | Behavior |
| --- | --- | --- |
| GET | `/health` | Returns `{"status":"ok"}` when the database is reachable, otherwise `503`. |
| POST | `/transfers` | Creates a `PENDING` transfer. Body: `customerId`, `recipientId`, `amount`. |
| GET | `/transfers/{id}` | Returns one transfer or `404`. |
| PATCH | `/transfers/{id}/cancel` | Changes a pending transfer to `CANCELLED`. |
| GET | `/customers/{id}/recipients` | Lists the customer's saved recipients without payout account details. |
| POST | `/customers/{id}/recipients` | Saves a recipient with a payout method and validated account details. |
| GET | `/customers/{id}/transfers` | Lists newest first; optional `?status=PENDING` filter. |

The dashboard's **Add recipient** form supports bank transfer, mobile money, and cash pickup. In the Laravel app, payout account details are encrypted at rest with `APP_KEY` and excluded from serialized model/API output. Keep the same application key when reopening an existing local database; changing it prevents Laravel from decrypting previously saved recipient details.

Example request:

```powershell
Invoke-RestMethod -Method Post `
  -Uri http://127.0.0.1:8000/transfers `
  -ContentType 'application/json' `
  -Body '{"customerId":1,"recipientId":1,"amount":"50.00"}'
```

The response contains the amount, fee, total, and status. For `$50.00`, the fee is `$2.00` and the total is `$52.00`.

## Demo walkthrough

With the local server running and sample data loaded, create a transfer, demonstrate validation, then cancel the created transfer:

```powershell
$transfer = Invoke-RestMethod -Method Post -Uri http://127.0.0.1:8000/transfers -ContentType 'application/json' -Body '{"customerId":1,"recipientId":1,"amount":"50.00"}'
$transfer

try {
  Invoke-RestMethod -Method Post -Uri http://127.0.0.1:8000/transfers -ContentType 'application/json' -Body '{"customerId":1,"recipientId":1,"amount":"9.99"}'
} catch {
  $_.ErrorDetails.Message
}

Invoke-RestMethod -Method Patch -Uri "http://127.0.0.1:8000/transfers/$($transfer.id)/cancel"
Invoke-RestMethod -Uri "http://127.0.0.1:8000/transfers/$($transfer.id)"
```

Run the Python query command in the database section to show all three report results.

## Database and reports

`schema.sql` is a standalone SQLite schema with sample rows. The Laravel migration and seeder create the same transfer-service tables and sample data when the API starts. A composite foreign key ensures a transfer's recipient belongs to that transfer's customer. Database constraints enforce the transfer amount, status, and cent-accurate equality between total, amount, and fee.

`queries.sql` contains the three requested reports. To print their results against the locally seeded database using Python's built-in SQLite driver:

```powershell
python -c "import pathlib, sqlite3; db=sqlite3.connect('database/database.sqlite'); sql=pathlib.Path('queries.sql').read_text(); queries=[q for q in sql.split(';') if 'SELECT' in q.upper()]; [print(f'Query {i + 1}: {db.execute(q).fetchall()}') for i, q in enumerate(queries)]"
```

## Run with Docker Compose

On a machine with Docker Compose:

```sh
docker compose up --build
```

Compose starts the API and initializes its SQLite database from the Laravel migration and seeder. SQLite is embedded in the API process rather than running as a separate database server; the database file persists in a named volume. This uses the SQLite fallback allowed by the brief and keeps local and container behavior consistent. Stop with `Ctrl+C`; use `docker compose down -v` only when you want to delete the persisted sample database.

## Assumptions and next steps

- Amounts must have no more than two decimal places and be between USD 10.00 and USD 1,000.00 inclusive.
- The fee is 3% of the amount, rounded half-up to the nearest cent, with a USD 2.00 minimum. Integer cents avoid binary floating-point errors.
- Monthly totals include transfers in every status and rank customers by principal amount sent.
- Cancellation is allowed only while a transfer is `PENDING`; the update checks the status atomically.
- Authentication and actual payment processing are outside this first version. Next, I would add customer authentication and authorization, request idempotency, and a payment-provider integration.

I focused on the API and data integrity because they are central to a transfers service and are the areas I want to demonstrate. The public API in this practical has no authentication because the brief does not require it.

## Continuous integration

GitHub Actions runs the PHPUnit suite, validates the standalone SQLite schema and reports, then builds and smoke-checks the Compose container on every push and pull request.
