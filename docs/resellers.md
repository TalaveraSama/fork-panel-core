# Resellers and credit

## Model

- A reseller is a `User` in the tenant with `ROLE_RESELLER`.
- `users.credit_cents` is the prepaid balance (integer cents).
- `wallet_transactions` is an append-only ledger:
  - `credit` / `debit`
  - `amount_cents`
  - `balance_after`
  - description, timestamp.

## API

| Method | Path | Access |
|---|---|---|
| GET | `/api/v1/resellers` | owner/admin |
| POST | `/api/v1/resellers` | owner/admin |
| GET | `/api/v1/resellers/{id}/wallet` | owner/admin or self |
| POST | `/api/v1/resellers/{id}/credit` | owner/admin |
| POST | `/api/v1/resellers/{id}/debit` | owner/admin |

Debits are atomic at the domain level: insufficient credit returns 422 and no
ledger entry is written.

## Panel

The **Resellers** view (owner/admin only) lists resellers, shows balances and
opens the ledger. Credit/debit prompts are in cents.

## Not implemented yet

- Invoices, tax, plans and automatic charging.
- Reseller-owned lines (line ownership/assignment).
- Reseller API keys and scoped permissions.
- Payouts/refunds workflows.
- Currency conversion; the UI currently displays USD.
