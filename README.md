# FlowCheck

Procure-to-pay software for Zambian mining, construction and logistics companies.
Every purchase goes from request to payment — approvals, quotes, purchase orders,
goods receipt and 3-way invoice matching — with local-content (SI 68 of 2025)
reporting built in, and an MCP endpoint so AI assistants can work with the data.

> The product name is set by `APP_NAME` in `.env` and appears everywhere
> (app, PDFs, emails), so a rebrand is a one-line change.

## What works today

| Area | Capability |
|---|---|
| Purchase requests | Create, submit, multi-step approval by amount band and department, budget check and commitment |
| RFQs | Invite suppliers, record quotes, rank with local-content margin of preference, award to a PO |
| Purchase orders | Draft → approve → send, PDF |
| Goods receipt | Partial / full receipts per line with condition, PDF |
| Invoices | Automatic 3-way match (ordered vs received vs invoiced); mismatches held, auto re-match on later deliveries; CFO approval; mark paid |
| Tenders & BOQs | Bill of quantities, bids, 70/30 technical/financial scoring, award to contract |
| Suppliers | PACRA, ZPPA, NCC grade, ownership category, citizen ownership %, core / non-core |
| Reports | Spend, budget, supplier, local-content report with CSV export |
| Pilot waitlist | Public form on the landing page; admins view and export at `/app/waitlist` |
| AI / MCP | `POST /api/mcp`, 11 tools, per-user tokens at **AI assistant** in the sidebar |

## Stack

Laravel 11 · PHP 8.2+ · MySQL 8 / MariaDB 10.6+ · Blade + Tailwind + Alpine.js ·
Chart.js · Sanctum · spatie/laravel-permission · dompdf.

## Run locally

```bash
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate --seed      # creates schema, roles, plans and the demo company
npm install && npm run build
php artisan serve
```

Open http://localhost:8000. Demo company **Mwamba Copper Mining Ltd** (fictional), password `password`:

| Login | Role | Good for showing |
|---|---|---|
| admin@mwambacopper.demo | Org admin | Settings, users, workflows |
| buyer@mwambacopper.demo | Procurement officer | Raise requests, RFQs, POs, GRNs |
| manager@mwambacopper.demo | Procurement manager | Approvals, quote comparison, awards |
| engineer@mwambacopper.demo | Department head (Engineering) | First-step approvals |
| finance@mwambacopper.demo | Finance officer | Invoices, 3-way match |
| cfo@mwambacopper.demo | CFO | Final approvals, payment release |

Reset the demo at any time with `php artisan db:seed --class=DemoDataSeeder`.

## Deploy (Hostinger)

The repository root is served as `public_html`. `index.php` hands requests to
`public/index.php`, and `.htaccess` serves only files inside `public/` and
refuses everything else (`.env`, `vendor/`, `storage/` …).

1. Set these in the Hostinger panel: `APP_KEY`, `DB_DATABASE`, `DB_USERNAME`,
   `DB_PASSWORD`, `WAITLIST_ADMINS`, and the `MAIL_*` values when SMTP is ready.
   `.hostinger.yml` writes them into `.env`.
2. After each deploy, over SSH:

   ```bash
   php artisan migrate --force
   php artisan optimize
   ```
3. First deploy only: `php artisan db:seed --force` (roles, plans and the demo company).
   No queue worker is needed: `QUEUE_CONNECTION=sync`.

`flowcheck_database.sql` is a schema-only export for environments where artisan
cannot run; prefer `php artisan migrate`.

## Site activity and alerts

Put your email in `PLATFORM_ADMINS` in `.env` (comma-separate several). Those
accounts get a **Platform** menu with *Site activity* (visitors per day, where
they come from, recent sign-ins) and *Pilot requests*, and the bell alerts them
to new visitors (once per visitor per day, bots ignored), pilot requests,
account activations and client sign-ins. New visitors, pilot requests and
activations are also emailed to them once the `MAIL_*` settings point at a real
mailbox (switches: `PLATFORM_EMAIL_ALERTS`, `EMAIL_VISITOR_ALERTS`,
`EMAIL_SIGN_IN_ALERTS`). In the bell, *Turn on desktop alerts*
pops up alerts on the computer while the app is open in a tab.

No IP addresses are stored: each visitor is a hash that changes daily.

## Onboard a client

Over SSH:

```bash
php artisan client:create "Kafue Forge & Engineering Ltd" admin@kafueforge.co.zm --name="Mary Banda" --industry=mining
```

Without SSH, in phpMyAdmin (SQL tab): edit the values at the top of
`database/sql/new_client.sql`, paste it and click Go. To add a user to an
existing company, use `database/sql/add_user.sql` (or have the company's admin
use Settings → Users → Invite User).

Both print an activation link. Send it to the person by email or WhatsApp;
they open it, choose a password and are signed in. Each link works once.

## Connect an AI assistant (MCP)

Each user creates a token under **AI assistant** (read-only, or read and approve).
Or from the command line:

```bash
php artisan mcp:token manager@mwambacopper.demo --write
```

Then, for example in Claude Code:

```bash
claude mcp add --transport http flowcheck https://flowcheck.site/api/mcp --header "Authorization: Bearer <token>"
```

Tools: `get_dashboard_summary`, `list_my_pending_approvals`, `list_purchase_requests`,
`get_purchase_request`, `approve_purchase_request`, `reject_purchase_request`,
`get_purchase_order_status`, `list_invoices_on_hold`, `get_spend_summary`,
`get_local_content_report`, `search_vendors`. All are scoped to the user's
organisation and role; approvals run through the normal workflow and are audited.

## Roadmap

Supplier portal (suppliers submit quotes and invoices themselves) · mobile GRN
capture with photos · ZRA Smart Invoice validation · accounting exports
(Sage / QuickBooks / Pastel) · OAuth for MCP so assistants such as claude.ai
can connect without pasting a token.
