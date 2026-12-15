# Sports Shop Management System

A POS-first management system for a single sports shop: billing, stock, purchases, sales history, expenses, cash and reports. Built with Laravel 13, Blade, Tailwind CSS 4 and Alpine.js.

## Current stage: frontend prototype (Stage A)

The screens are being designed first, on dummy data, so the client can approve the look and flow before the backend is built.

- Dummy data lives in `app/Demo`. Each class returns records with the same fields the real tables will have, so Stage B only swaps the data source.
- Login accepts any username and password.
- Nothing is saved yet. Completing a sale only simulates saving.

| Phase | Screens | Status |
| --- | --- | --- |
| A1 Foundation | Design system, login, layout, command palette, error pages | Done |
| A2 POS and Dashboard | POS with payment and receipt printing, Dashboard | Done |
| A3 Products | Products, categories, brands | Done |
| A4 Inventory | Stock levels, movements, adjustments | Done |
| A5 Purchases and Sales History | Purchases, sales, returns, exchanges | Done |
| A6 Expenses and Cash | Expenses, categories, cash ledger | Done |
| A7 Reports | Sales, profit & loss, stock, purchases, expenses, best and slow sellers | Done |
| A8 Staff and Settings | Staff accounts, roles and permissions, activity log, shop settings | Done |

## Run it locally

Requirements: PHP 8.3+, Composer, Node.js 20+.

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
npm run build      # or `npm run dev` while working on the UI
php artisan serve
```

Open http://127.0.0.1:8000. No database is needed for the prototype.

## Useful pages

| URL | What it shows |
| --- | --- |
| `/login` | Sign-in screen |
| `/pos` | POS / New Sale, the default screen after login |
| `/dashboard` | Owner dashboard |
| `/design-system` | Every UI component in one place, for design review |
| `/preview/403`, `/preview/404`, `/preview/500` | Error pages |

## POS keyboard shortcuts

| Key | Action |
| --- | --- |
| F1 | Open POS from anywhere |
| F2 | Focus search / barcode |
| Enter | Add the scanned barcode or code |
| F4 | Bill discount |
| F8 | Take payment, then complete sale |
| F9 | Switch retail / wholesale prices |
| Shift + Delete | Clear the cart |
| Ctrl + K | Command palette: jump to any page or product |

## Project structure

```
app/Demo/                      Dummy data for Stage A
app/View/Components/Icon.php   Inline Lucide icons (<x-icon name="..."/>)
config/shop.php                Shop details and sidebar navigation
resources/css/app.css          Design tokens and base styles
resources/js/                  Alpine stores, POS logic, charts
resources/views/components/ui  Reusable UI components (button, modal, input, ...)
resources/views/pages          Screens
docs/screenshots               Screenshots attached to each phase's PR
```

## Tests

```bash
php artisan test
```
