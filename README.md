<div align="center">

# 💳 Laravel bKash

### ⚡ Effortless bKash Tokenized Checkout integration for Laravel

[![Latest Version](https://img.shields.io/packagist/v/delwarhossaindev/laravel-bkash.svg?style=for-the-badge&color=e2136e&logo=packagist&logoColor=white)](https://packagist.org/packages/delwarhossaindev/laravel-bkash)
[![Total Downloads](https://img.shields.io/packagist/dt/delwarhossaindev/laravel-bkash.svg?style=for-the-badge&color=ff4081&logo=packagist&logoColor=white)](https://packagist.org/packages/delwarhossaindev/laravel-bkash)
[![PHP Version](https://img.shields.io/packagist/php-v/delwarhossaindev/laravel-bkash.svg?style=for-the-badge&color=777bb4&logo=php&logoColor=white)](https://php.net)
[![Laravel](https://img.shields.io/badge/Laravel-8.x_→_12.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![License](https://img.shields.io/packagist/l/delwarhossaindev/laravel-bkash.svg?style=for-the-badge&color=brightgreen)](LICENSE)

<p align="center">
  <strong>🚀 Create · ⚡ Execute · 🔍 Query · 💸 Refund · 🔎 Search</strong>
</p>

<p align="center">
  Plug-and-play bKash payment gateway for Laravel — built with ❤️ for Bangladesh.
</p>

</div>

---

## 📑 Table of Contents

- [✨ Features](#-features)
- [📦 Installation](#-installation)
- [⚙️ Configuration](#️-configuration)
- [🚀 Usage](#-usage)
- [📡 Events](#-events)
- [🛠️ API Reference](#️-api-reference)
- [📊 Reading Payment Records](#-reading-payment-records)
- [🎨 Blade Example](#-blade-example)
- [🛤️ Routes](#️-routes)
- [🗄️ Database Schema](#️-database-schema)
- [🧪 Sandbox Testing](#-sandbox-testing)
- [📜 License](#-license)

---

## ✨ Features

| 🎯 | Feature |
|----|---------|
| ⚡ | **Tokenized Checkout** — Full support for bKash's secure checkout flow |
| 🔄 | **Auto Token Caching** — Tokens cached for 55 mins, auto-refreshed |
| 🎬 | **Auto Callback Handling** — Built-in controller handles success/failure/cancel |
| 📡 | **Laravel Events** — `PaymentCompleted`, `PaymentFailed`, `PaymentCancelled` |
| 💾 | **Database Storage** — Every payment auto-saved with full API response |
| 💸 | **Full Refund Support** — Process partial or complete refunds |
| 🔍 | **Query & Search** — Look up transactions anytime |
| 🎨 | **Customizable** — Configure URLs, table name, currency, intent — your choice |
| 🛡️ | **Exception Safe** — Typed `BkashException` with full API response payload |
| 🌐 | **Smart Responses** — Auto JSON for APIs, redirect for web routes |

---

## 📦 Installation

Install via **Composer**:

```bash
composer require delwarhossaindev/laravel-bkash
```

Publish the **config** & **migration** files:

```bash
php artisan vendor:publish --tag=bkash-config
php artisan vendor:publish --tag=bkash-migrations
php artisan migrate
```

> 💡 **Tip:** The package auto-registers its service provider and `Bkash` facade — zero manual setup needed.

---

## ⚙️ Configuration

### 🔐 Environment Variables

Add the following to your `.env` file:

```env
# 🔧 Sandbox vs Production
BKASH_SANDBOX=true

# 🔑 bKash Tokenized Checkout credentials
BKASH_APP_KEY=your_app_key
BKASH_APP_SECRET=your_app_secret
BKASH_USERNAME=your_username
BKASH_PASSWORD=your_password

# 🔁 Callback & redirects
BKASH_CALLBACK_URL=/bkash/callback
BKASH_SUCCESS_URL=/payment/success
BKASH_FAILED_URL=/payment/failed
BKASH_CANCELLED_URL=/payment/cancelled
```

> ⚠️ **Production Note:** Set `BKASH_SANDBOX=false` when going live.

---

## 🚀 Usage

### 🏁 Step 1 — Create Payment & Redirect

```php
use Delwarhossaindev\Bkash\Facades\Bkash;
use Delwarhossaindev\Bkash\Exceptions\BkashException;
use Delwarhossaindev\Bkash\Models\BkashPayment;

class PaymentController extends Controller
{
    public function pay(Request $request)
    {
        try {
            $invoice = 'INV-' . time();

            $response = Bkash::createPayment(
                amount:         '500.00',
                invoiceNumber:  $invoice,
                payerReference: auth()->user()->phone ?? ' ',
            );

            // 💾 Save initial record (optional but recommended)
            BkashPayment::create([
                'payment_id'      => $response['paymentID'],
                'invoice_number'  => $invoice,
                'amount'          => '500.00',
                'status'          => 'Initiated',
                'create_response' => $response,
            ]);

            // 🚀 Redirect to bKash payment page
            return redirect($response['bkashURL']);

        } catch (BkashException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
```

### 🎬 Step 2 — Let the Package Handle the Rest

After the user completes payment, bKash redirects to your `BKASH_CALLBACK_URL`. The package automatically:

| Step | What Happens |
|------|--------------|
| ✅ | Executes the payment |
| 💾 | Saves the result to database |
| 📡 | Fires the appropriate Laravel event |
| 🎯 | Redirects user to your success/failed/cancelled URL |

> 🎉 **Zero boilerplate — it just works.**

---

## 📡 Events

Listen to payment lifecycle events in your `EventServiceProvider`:

```php
use Delwarhossaindev\Bkash\Events\PaymentCompleted;
use Delwarhossaindev\Bkash\Events\PaymentFailed;
use Delwarhossaindev\Bkash\Events\PaymentCancelled;

protected $listen = [
    PaymentCompleted::class  => [HandleBkashSuccess::class],
    PaymentFailed::class     => [HandleBkashFailure::class],
    PaymentCancelled::class  => [HandleBkashCancel::class],
];
```

### 🟢 PaymentCompleted Listener

```php
class HandleBkashSuccess
{
    public function handle(PaymentCompleted $event): void
    {
        $payment  = $event->payment;   // 🎁 BkashPayment model
        $response = $event->response;  // 📦 Full bKash response array

        // ✅ Update your order
        Order::where('invoice_number', $payment->invoice_number)
             ->update(['status' => 'paid']);

        // 📧 Send invoice email
        Mail::to($user)->send(new InvoiceMail($payment));
    }
}
```

### 🔴 PaymentFailed / 🟡 PaymentCancelled Listeners

```php
class HandleBkashFailure
{
    public function handle(PaymentFailed $event): void
    {
        // $event->paymentId  →  bKash paymentID
        // $event->reason     →  Reason for failure
    }
}

class HandleBkashCancel
{
    public function handle(PaymentCancelled $event): void
    {
        // $event->paymentId  →  bKash paymentID
    }
}
```

---

## 🛠️ API Reference

| Method | Description |
|--------|-------------|
| 🆕 `createPayment()` | Initiate a new payment & get redirect URL |
| ⚡ `executePayment()` | Execute a payment after user authorization |
| 🔍 `queryPayment()` | Check the status of any payment |
| 💸 `refund()` | Process a full or partial refund |
| 🔎 `searchTransaction()` | Look up a transaction by trxID |
| 🔄 `refreshToken()` | Manually refresh the cached access token |

```php
// 🔍 Query payment status
$status = Bkash::queryPayment('TR0011xxxxxxxxxxx');

// 💸 Refund (full or partial)
Bkash::refund(
    paymentId: 'TR0011xxxxxxxxxxx',
    trxId:     'ABC1234567',
    amount:    '200.00',
    reason:    'Customer requested refund',
);

// 🔎 Search by trxID
$info = Bkash::searchTransaction('ABC1234567');

// 🔄 Force refresh access token
Bkash::refreshToken();
```

---

## 📊 Reading Payment Records

```php
use Delwarhossaindev\Bkash\Models\BkashPayment;

// 🟢 All completed payments
BkashPayment::completed()->latest()->paginate(20);

// 📄 By invoice number
BkashPayment::forInvoice('INV-12345')->first();

// 🔍 Status check helpers
$payment = BkashPayment::where('trx_id', 'ABC123')->first();

$payment->isCompleted();   // ✅ true/false
$payment->isFailed();      // ❌ true/false
$payment->isCancelled();   // 🚫 true/false
$payment->isRefunded();    // 💸 true/false
```

### 🔗 Polymorphic Relationship

Link payments to **any model** (orders, subscriptions, etc.):

```php
$order->morphMany(BkashPayment::class, 'payable');

// Or attach manually
$payment->payable()->associate($order)->save();
```

---

## 🎨 Blade Example

Show a friendly success message on your success page:

```blade
{{-- 📁 resources/views/payment/success.blade.php --}}
@if(session('bkash'))
    @php $bkash = session('bkash'); @endphp

    <div class="alert alert-success">
        🎉 <strong>Payment Successful!</strong>
        <br>
        Transaction ID: <code>{{ $bkash['trxID'] }}</code>
        <br>
        Amount: <strong>৳ {{ $bkash['amount'] }}</strong>
    </div>
@endif
```

---

## 🛤️ Routes

The package auto-registers this route:

```http
GET  /bkash/callback  →  BkashController@callback
```

> 🔧 Customize the path via `BKASH_CALLBACK_URL` in your `.env`.

---

## 🗄️ Database Schema

| 🏷️ Column          | 📝 Description                            |
|---------------------|--------------------------------------------|
| `payment_id`        | bKash paymentID (unique)                   |
| `trx_id`            | bKash trxID (set after execute)            |
| `invoice_number`    | Your order/invoice reference               |
| `amount`            | Payment amount (decimal 10,2)              |
| `currency`          | Currency code (default: BDT)               |
| `intent`            | `sale` / `authorization`                   |
| `status`            | `Initiated` / `Completed` / `Failed` / `Cancelled` / `Refunded` |
| `payer_reference`   | Optional customer reference                |
| `create_response`   | Full createPayment response (JSON)         |
| `execute_response`  | Full executePayment response (JSON)        |
| `refund_response`   | Refund response if refunded (JSON)         |
| `paid_at`           | Timestamp when payment completed           |
| `payable_id` / `payable_type` | Optional polymorphic relation    |
| `created_at` / `updated_at` | Standard timestamps              |

---

## 🧪 Sandbox Testing

Get sandbox credentials and test merchant accounts from the **[bKash Merchant Portal 🔗](https://developer.bka.sh/)**.

| 🧪 Sandbox URL | https://tokenized.sandbox.bka.sh/ |
|---|---|
| 🌐 Production URL | https://tokenized.pay.bka.sh/ |

> 💡 Test with sandbox numbers like `01619777282` (PIN: `12121`) — refer to bKash docs for the latest credentials.

---

## 🤝 Contributing

Contributions, issues, and feature requests are welcome!

- 🐛 [Report a bug](https://github.com/delwarhossaindev/laravel-bkash/issues)
- 💡 [Suggest a feature](https://github.com/delwarhossaindev/laravel-bkash/issues)
- 🔧 [Submit a pull request](https://github.com/delwarhossaindev/laravel-bkash/pulls)

---

## 📜 License

This package is open-sourced software licensed under the **[MIT License](LICENSE)**.

---

<div align="center">

### Made with ❤️ for the Laravel & Bangladesh community

**[⬆ Back to Top](#-laravel-bkash)**

<sub>Built and maintained by <a href="https://github.com/delwarhossaindev"><b>Delwar Hossain</b></a> 🚀</sub>

</div>
