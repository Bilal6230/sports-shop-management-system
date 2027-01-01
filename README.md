# Sports Shop Management System

A POS-first management system for a single sports shop: billing, stock, purchases, sales history, expenses, cash and reports. Built with Laravel 13, Blade, Tailwind CSS 4 and Alpine.js.

## Current stage: making the screens live (Stage B)

The client approved the screens, so each module is now moving from dummy data to the real database, one at a time.

| Phase | Module | Status |
| --- | --- | --- |
| B1 | Login, staff accounts, roles and permissions, activity log, My account | Live |
| B2 | Products with sizes, categories, brands, stock and adjustments, barcode labels | Live |
| B3 | Purchases with bilti (freight), returns to parties, party khata | Live |
| B4 | POS: real products and sizes, saved sales, receipts | Live |
| B5 | Sales history: returns, exchanges, refunds, cancelling a sale | Live |
| B6 | Expenses by category, account balances and transactions, transfers, starting balances | Live |
| B7 | Dashboard and all reports, added up from the real records | Live |
| B8 | Shop settings: shop details and logo, receipts and invoice numbers, sales rules, payment accounts | Live |

### Screens (Stage A)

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
php artisan migrate --seed   # creates the tables, test accounts and sample products
npm run build                # or `npm run dev` while working on the UI
php artisan serve
```

Open http://127.0.0.1:8000. MySQL must be running (start it in Laragon). `migrate` offers to create the `sports_shop` database if it doesn't exist.

The seeder adds test accounts, all with the password `password`: `owner`, `imran` (manager), `ali` and `sana` (cashiers), and `usman` (deactivated). It also adds 25 sample products if there are none yet. It only does this when `APP_ENV=local`.

### Setting up the real shop

Set `APP_ENV=production` and `APP_DEBUG=false` in `.env`, then:

```bash
php artisan migrate --force
php artisan shop:create-owner   # asks for the owner's name, username and password
```

The owner adds everyone else in Staff Management.

## Products and stock

- Prices and the average cost belong to a product. Stock and the barcode belong to each of its sizes (`product_sizes`). A product without sizes has one row with an empty name.
- Change stock only with `ProductSize::moveStock()` or `countStock()`. They lock the row, refuse to go below zero and write a `stock_movements` row, so the stock always matches its history.
- Every size without a barcode gets an EAN-13 number starting with 20, the range kept for use inside a shop. Labels print from Products, on a 50 × 25 mm or 40 × 30 mm roll or on A4.
- The cost typed in on a product is only used until its first purchase. After that it's the weighted average of its purchases.

## Purchases and party khata

- `Purchase::record()` saves a purchase, its stock, the new average cost and the khata together. The average counts the stock of every size, because sizes share one cost.
- Bilti (freight) is split over the lines by their value and is part of the average cost. It's stored apart from the party's prices, so it can always be shown on its own.
- Bilti the shop pays a transporter isn't owed to the party. When the party paid it, it's on their bill and in their khata.
- A party's balance is never stored. It's the old balance, plus bills, minus returns and payments (`Supplier::balance()`). Above zero, the shop owes the party.
- Purchases, returns to parties, party payments and stock adjustments are saved through `FormToken::once()`. Sending the same form again, for example after a lost connection, doesn't save it twice.
- Nothing is deleted: purchases, returns and payments are cancelled. A purchase can only be cancelled while its goods are in stock and nothing in it was bought again, because then the old average cost is still known.

## POS and sales

- `Sale::record()` saves a bill, its payment and the stock of each size together. It checks every price and the stock again, because the screen may be out of date.
- Each line keeps the list price, the agreed price and the average cost of that moment, so the profit of a sale never changes later.
- Nobody bargains below cost (`Product::floorPrice()`). An item whose cost has risen above its price can still be sold at full price.
- The POS gives every bill a token. If the same bill is sent twice, for example after a lost connection, the server answers with the sale it already saved.
- Money received is in `sale_payments`, apart from the sale, so a bill can later be paid in parts (customer udhar khata).
- Prices and stock on an open POS refresh every 5 minutes and after each sale. Products added meanwhile show after a reload.

## Sales history, returns and exchanges

- A bill never changes. `SaleReturn::record()` saves what comes back beside it, with the stock and the money, and `sales.status` follows. Returns always need the original bill.
- In an exchange, the goods given join the sale as `sale_items` with a `sale_return_id`, so they can be returned or swapped later. `Sale::items()` and `payments()` only have the bill's own rows; `allItems()` has everything.
- Goods come back at what was really paid. A bill discount is shared by value, and the refunds of a whole bill add up to exactly its total.
- New goods follow the POS price rules, at the bill's own price list. Another size of the same product may keep the price the customer paid.
- Goods marked as damaged are recorded as returned and then as damaged, so they don't go back on sale. The average cost doesn't change.
- After the return window in Settings (7 days to start with) only the owner can take goods back.
- A sale can be cancelled on the day it was made, with a reason: by whoever made it, or by staff with `sales.cancel`. Not once something was returned.
- Refunds are `sale_payments` below zero. Leave out the payments of cancelled sales when adding up money.
- The lists are searched and paged on the server (`/sales/list`).

## Expenses and cash

- An account's balance is never stored. `CashLedger` reads every rupee straight from sale payments, party payments, bilti, expenses and transfers, so records from before this module count too, and anything cancelled drops out. A new kind of money needs a new part in `CashLedger::query()`.
- Only what each account started with is stored (`cash_accounts.opening_balance`). On Cash Management the owner can type in what's in an account now, and the starting amount follows from it.
- Money counts on the day it moved, which can be earlier than the day it was typed in.
- Nothing is refused because an account is too low, since the money has already moved. The screens warn instead, and show a balance below zero in red.
- A transfer between accounts isn't income or an expense. Transfers and starting balances need `cash.manage`, which only the owner has unless a role is given it.
- Deleting an expense only marks it (`cancelled_at`). Changes and deletions are in the staff activity log.

## Dashboard and reports

- `SalesFigures` works out sales, cost and profit for both, so they always agree. `Reports` has one method for each report, all in the same shape, which one template shows.
- A sale counts on the day of the bill, and a return on the day the goods come back. The totals on Sales History follow the same rule; its list shows what each bill is worth now. Goods given in an exchange count as sales. Cancelled sales don't count.
- Gross sales are at list prices, so discounts also show what was bargained away.
- Gross profit is net sales minus the average cost at the time of each sale. Net profit also takes off expenses and the cost of damaged and lost stock. The two are always shown apart, on the dashboard and in Profit & loss. Stock found or corrected in a count doesn't change the profit, because a first count would look like income.
- The dashboard compares with yesterday, last week or last month up to the same moment, so half a day is never compared with a whole one.
- Units and stock per product add up its sizes. The dashboard's low-stock numbers count each size, like the Inventory page.

## Shop settings

- Read a setting with `setting('shop.name')`. The owner's values are in the `settings` table, one row for each section. Anything never saved comes from `defaults` in `config/shop.php`.
- `ShopSettings::save()` writes everything together and puts what changed in the staff activity log.
- A bill keeps its number and prefix in `sales.number` and `sales.invoice`. The next number is the `next_invoice` row, which each sale locks, and it can only go up. Changing the prefix doesn't touch older bills, and searching finds both.
- The server checks the sales rules on every new bill. A bill sent again after a lost connection still gets its answer, even if a rule changed in between.
- The cashier discount limit only counts for roles without "Bargain down to cost price". Cashiers have that permission to start with, and the screen says so.
- Only sales and exchanges can take stock below zero, and only when the owner allows it. Goods sold that way don't count in the average cost of the next purchase.
- An account that is turned off takes no new payments or refunds at the counter. It stays in Cash Management, Expenses, reports and filters.
- An uploaded logo is stored in `storage/app/private/logo`, so back up that folder together with the database.
- An open POS picks up new rules and accounts by itself within 5 minutes. The receipt's text and paper size show after a reload.

## Staff roles

What each role can do is stored in the database and edited by the owner in Staff Management → Roles. The list of permissions is in `app/Support/Permissions.php`; each one is also a Laravel ability, so use `can:reports.view` on routes and `@can('reports.view')` in views. The owner always has every permission.

## Useful pages

| URL | What it shows |
| --- | --- |
| `/login` | Sign-in screen |
| `/pos` | POS / New Sale, the default screen after login |
| `/settings?section=account` | My account: name, password and devices, for all staff |
| `/dashboard` | Owner dashboard |
| `/design-system` | Every UI component in one place, for design review (not in production) |
| `/preview/403`, `/preview/404`, `/preview/500` | Error pages |

## POS keyboard shortcuts

| Key | Action |
| --- | --- |
| F1 | Open POS from anywhere |
| F2 | Focus search / barcode |
| Enter | Add the scanned barcode or code |
| F4 | Bill discount |
| F8 | Take payment, then complete sale |
| F6 | Show or hide cost and margin |
| F9 | Switch retail / wholesale prices |
| Shift + Delete | Clear the cart |
| Ctrl + K | Command palette: jump to any page or product |

## Project structure

```
app/Support/Permissions.php    Everything a role can be allowed to do
app/View/Components/Icon.php   Inline Lucide icons (<x-icon name="..."/>)
config/shop.php                Sidebar navigation and the default settings
app/Support/ShopSettings.php   What the owner set on the Settings page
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
