# OpenCredits — Database Reference

**Version:** 1.0.2

## Tables

### xf_oc_currency

| Column | Type | Default | Description |
|---|---|---|---|
| currency_id | int | auto_increment | Primary key |
| title | varchar(100) | | Currency name |
| prefix | varchar(25) | '$' | Display prefix |
| suffix | varchar(25) | '' | Display suffix |
| decimals | tinyint | 2 | Decimal places (0-2) |
| allow_negative | tinyint | 1 | Allow negative balances |
| active | tinyint | 1 | Currency is active |
| is_primary | tinyint | 0 | Primary currency (mirrors to xf_user) |
| visible | tinyint | 1 | Show in wallets |

Indexes: PK(currency_id)

### xf_oc_event

| Column | Type | Default | Description |
|---|---|---|---|
| event_id | int | auto_increment | Primary key |
| currency_id | int | 1 | Currency for awards |
| trigger | varchar(50) | | Earning trigger (thread, post, etc.) |
| amount | decimal(10,2) | 0.00 | Award amount |
| forum_ids | blob | null | JSON array of forum IDs (scoping) |
| usergroup_ids | blob | null | JSON array of user group IDs (scoping) |
| max_per_day | int | 0 | Max awards per day (0 = unlimited) |
| active | tinyint | 1 | Event is active |
| send_alert | tinyint | 1 | Send alert on award |

Indexes: PK(event_id), key(trigger, active)

### xf_oc_transaction

| Column | Type | Default | Description |
|---|---|---|---|
| transaction_id | int | auto_increment | Primary key |
| user_id | int | | Member affected |
| currency_id | int | 1 | Currency |
| amount | decimal(10,2) | | Signed amount |
| trigger | varchar(50) | | Ledger trigger |
| content_type | varchar(25) | '' | Content type |
| content_id | int | 0 | Content ID |
| event_id | int | 0 | Source event |
| note | varchar(255) | '' | Transaction note |
| log_date | int | | Timestamp |

Indexes: PK(transaction_id), key(user_id, currency_id, log_date), key(user_id, trigger, content_id, content_type), key(user_id, trigger, log_date), key(log_date), key(event_id)

### xf_oc_balance

| Column | Type | Default | Description |
|---|---|---|---|
| user_id | int | | Member |
| currency_id | int | 1 | Currency |
| balance | decimal(10,2) | 0.00 | Cached balance |

Indexes: PK(user_id, currency_id), key(currency_id, balance)

### xf_oc_code

| Column | Type | Default | Description |
|---|---|---|---|
| code_id | int | auto_increment | Primary key |
| code | varchar(32) | | Redeem code (unique) |
| currency_id | int | 1 | Currency |
| amount | decimal(10,2) | 0.00 | Grant amount |
| max_uses | int | 1 | Max redemptions (0 = unlimited) |
| uses | int | 0 | Times used |
| expiry_date | int | 0 | Expiry timestamp (0 = never) |
| active | tinyint | 1 | Code is active |

Indexes: PK(code_id), unique(code)

### xf_oc_snapshot

| Column | Type | Default | Description |
|---|---|---|---|
| user_id | int | | Member |
| currency_id | int | 1 | Currency |
| balance | decimal(10,2) | 0.00 | Snapshotted balance |
| log_date | int | 0 | Snapshot timestamp |

Indexes: PK(user_id, currency_id)

### xf_oc_charge

| Column | Type | Default | Description |
|---|---|---|---|
| charge_id | int | auto_increment | Primary key |
| content_type | varchar(25) | | Content type |
| content_id | int | 0 | Content ID |
| user_id | int | | Payer |
| author_user_id | int | 0 | Content author |
| currency_id | int | 1 | Currency |
| amount | decimal(10,2) | 0.00 | Charge amount |
| charge_date | int | 0 | Purchase timestamp |

Indexes: PK(charge_id), unique(content_type, content_id, user_id, currency_id), key(user_id, charge_date), key(author_user_id), key(content_type, content_id, currency_id, amount)

### xf_oc_backfill

| Column | Type | Default | Description |
|---|---|---|---|
| backfill_id | int | auto_increment | Primary key |
| event_id | int | | Source event |
| user_id | int | 0 | Member scope (0 = site-wide) |
| last_user_id | int | 0 | Resume boundary |
| started_date | int | 0 | Start timestamp |
| completed_date | int | 0 | Completion timestamp (0 = running) |

Indexes: PK(backfill_id), unique(event_id, user_id)

### xf_oc_inflation

| Column | Type | Default | Description |
|---|---|---|---|
| currency_id | int | | Currency (primary key) |
| last_run | int | 0 | Last completed pass |
| cursor_user_id | int | 0 | Resume cursor |
| pass_started | int | 0 | Pass start timestamp |
| pass_token | int | 0 | Pass ownership token (0 = idle) |
| pass_rate | decimal(5,2) | 0.00 | Snapshot rate |
| pass_decimals | tinyint | 2 | Snapshot decimals |

Indexes: PK(currency_id)

### xf_oc_faucet

| Column | Type | Default | Description |
|---|---|---|---|
| user_id | int | | Member |
| currency_id | int | 1 | Currency |
| day_start | int | 0 | Day boundary timestamp |
| amount | decimal(10,2) | 0.00 | Today's earnings |

Indexes: PK(user_id, currency_id, day_start), key(day_start)

### xf_oc_daily_claim

| Column | Type | Default | Description |
|---|---|---|---|
| user_id | int | | Member |
| day_start | int | 0 | Day boundary timestamp |

Indexes: PK(user_id, day_start), key(day_start)

### xf_oc_transfer_request

| Column | Type | Default | Description |
|---|---|---|---|
| token_hash | varbinary(64) | | SHA-256 of transfer token (primary key) |
| user_id | int | | Sender |
| recipient_id | int | | Recipient |
| currency_id | int | | Currency |
| amount | decimal(10,2) | | Transfer amount |
| created_date | int | | Receipt creation timestamp |

Indexes: PK(token_hash), key(created_date)

### xf_user.oc_credits

| Column | Type | Default | Description |
|---|---|---|---|
| oc_credits | decimal(10,2) | 0.00 | Primary currency balance mirror |

## Triggers

| Trigger | Description |
|---|---|
| thread | New thread created |
| post | Reply posted |
| reaction_received | Reaction received on content |
| register | User registered |
| daily_login | Daily visit award |
| transfer | Credit transfer (debit/credit) |
| redeem | Code redeemed |
| charge | Premium content purchased |
| demurrage | Balance decay |

## Notes

- All monetary values use DECIMAL(10,2) — no floating-point storage
- Balance changes and ledger rows are always in the same transaction
- User rows are locked in ascending ID order to prevent deadlocks
- The `xf_user.oc_credits` column mirrors the primary currency balance
