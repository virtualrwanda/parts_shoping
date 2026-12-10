<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## Rwanda storefront

The public landing page is `/`; customer accounts use `/signup` and `/login`.
The cart is `/cart`, checkout is `/checkout`, and private order tracking is `/orders`.
Administrators sign in at `/login` and manage fulfillment at `/admin`.

### Accounts and production

Run `php artisan shop:admin` to create an administrator or replace an existing
administrator password interactively. Replace any old demo admin password before
publishing. New seeds no longer create a known default password. Production seeding
requires ADMIN_PASSWORD; ADMIN_EMAIL selects the admin email. Do not publish demo
seed data. Use HTTPS, APP_ENV=production, APP_DEBUG=false, SESSION_SECURE_COOKIE=true,
and keep .env private. Point the web server document root at public/.
Authentication uses hashed passwords, CSRF validation, session rotation, login
rate limiting, and role checks. Signup cannot choose an administrator role.

### Currency and delivery

Amounts are Rwandan francs (RWF), displayed without decimal places. Existing numeric
catalog prices are preserved, not converted from another currency; review and update
legacy prices before accepting orders. Checkout rounds unit prices to whole francs.
Catalog prices include applicable taxes; no additional tax is calculated. Confirm
pricing with the business before launch. SHOP_SHIPPING_RWF configures the flat delivery
fee and defaults to 0. Service-only orders have no delivery fee.

### pawaPay mobile money

New checkout payments use pawaPay's v2 Deposits API for MTN Rwanda (MTN_MOMO_RWA),
with RWF amounts. Cash on delivery is also available. Private environment settings:

```
PAWAPAY_ENABLED=true
PAWAPAY_BASE_URL=https://api.sandbox.pawapay.io
PAWAPAY_API_TOKEN=<your sandbox API token>
```

For live payments use https://api.pawapay.io and your live merchant token, then run
`php artisan config:clear`. Production refuses the sandbox endpoint. Never put API
tokens or customer PINs into frontend code. Until configured, pawaPay is hidden at
checkout. Test-mode payment forms explicitly identify that no real funds are collected.

The authenticated customer requests payment after placing an order and approves it
on their MTN phone. One deposit UUID is saved before calling pawaPay; duplicate clicks
never send another request. The order page checks status server-to-server. Only a
COMPLETED deposit matching the UUID, amount, RWF currency, phone and provider marks an
order paid. ACCEPTED is not payment confirmation. NOT_FOUND, network errors and
mismatched results remain unpaid. No callback payload or browser input can mark paid.
Status is checked using the order-page button; automatic callbacks are not configured.
Failed or ambiguous requests require merchant reconciliation before another payment.
Refunds remain a merchant operation. Orders with payment references cannot be deleted.

Existing direct MTN orders retain their legacy verification route; new orders use
pawaPay. Legacy MOMO_* settings are only for those pre-existing transactions.
Tests fake provider responses. Live merchant acceptance testing still requires your
pawaPay credentials. Official API documentation:
https://docs.pawapay.io/v2/api-reference/deposits/initiate-deposit
https://docs.pawapay.io/v2/api-reference/deposits/check-deposit-status

### Store products

Every product must have exactly two uploaded images (JPEG, PNG or GIF, up to 2 MB each)
and a nonempty description. The admin create/edit forms validate this on the server.
Editing can keep the existing pair or replace it with two new photos. Old files are
removed only after the replacement product is saved successfully. Products with
incomplete image records or descriptions are hidden from the storefront and cannot
be added to a cart. Correct legacy products in /admin/products before selling them.
Store cards show both images, the full description and In stock / Out of stock /
Available to book status. Inactive products are hidden.

### Run and verify

Run `php artisan migrate` then `php artisan serve`. The storefront uses a public CSS
file and does not require a Vite build. Run `php artisan test` for account, admin,
cart, stock, checkout, tracking and payment verification tests. Tests use an isolated
in-memory SQLite database and do not call the live payment provider.

## Retail and wholesale customer features

This release keeps the business as a single store serving Rwanda retail and
wholesale buyers. It does not introduce external seller accounts or commissions.

- `/products/{id}`: two-image detail pages, descriptions, specifications, related
  products, recently viewed items, ratings and verified-purchase reviews.
- Store filters: name/description/SKU search, categories, RWF price range,
  availability, featured/newest/price/rating sorting.
- `/wishlist`: account-owned saved products; `/compare`: up to four products per
  browser session, including specification comparisons.
- `/account`: saved Rwanda delivery addresses. Checkout verifies address ownership
  and stores a snapshot so later address changes do not alter past orders.
- `/admin/coupons`: create and enable/disable fixed-RWF promotions with minimum
  spend, expiry and a global usage limit. Checkout recalculates the discount under
  a database lock; duplicate submissions consume a code only once. Cancelled orders
  do not automatically restore promotion usage.
- Order detail: buy again at current prices and availability. Cart updates are
  rejected as a whole when a reorder contains an unavailable item.
- `/quotes`: wholesale requests for 10–10,000 units. `/admin/quotes`: staff publish
  unit prices, responses and offer expiry. Customer acceptance validates ownership,
  expiry and stock, creates an order at the quoted price, and deducts stock once.
  Wholesale orders use normal RWF checkout payment methods. Quotes do not reserve
  stock before acceptance and cannot combine with promotional coupons.
- `/support`: private support and delivered-order return requests. `/admin/support`:
  review requests and publish responses. Resolving a ticket does not automatically
  approve a return, restore stock or issue a payment refund.

Existing pawaPay configuration and secure account/admin restrictions still apply.
New features are linked from product pages, the customer account and admin sidebar.
Database migrations are additive; existing products and orders are retained.

### Boundaries for a production retail/wholesale launch

This is a first retail/wholesale feature release. Courier tracking integrations,
automatic email/SMS notifications, password recovery/email verification delivery,
automatic refunds, product variants, warehouse allocation, multilingual content,
and production-scale load testing remain separate work. Related products use the
same category rather than a personalized recommendation engine. Reviews can be
updated by verified buyers but do not yet have a staff moderation queue.
Wholesale offers and support responses are read in the customer's account; no
outbound email or SMS is sent by these workflows. Return policy and refund decisions
must be established by the business before publishing promises about them.

Run `php artisan migrate`, `php artisan test` and `php artisan view:cache` after
updating. The regression suite covers feature rendering, account separation,
price/stock validation, quote acceptance, coupon limits and support privacy.
#   p a r t s _ s h o p i n g  
 