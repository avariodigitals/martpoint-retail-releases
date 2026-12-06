<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Payment status</title>
  <style>
    body{font-family:system-ui,-apple-system,Segoe UI,sans-serif;background:#f5f7f8;color:#17212b;margin:0;padding:24px}
    main{max-width:560px;margin:8vh auto;background:#fff;border-radius:14px;padding:32px;box-shadow:0 8px 28px #10203012}
    h1{font-size:1.5rem;margin:0 0 12px}p{line-height:1.55;color:#52616d}.order{font-weight:700;color:#17212b}
    a{display:inline-block;margin-top:12px;background:#176b52;color:#fff;text-decoration:none;padding:12px 18px;border-radius:8px}
  </style>
</head>
<body>
<main>
  <h1>Payment status</h1>
  <p><?= htmlspecialchars((string)$message, ENT_QUOTES, 'UTF-8'); ?></p>
  <p class="order">Order <?= htmlspecialchars((string)$order->order_code, ENT_QUOTES, 'UTF-8'); ?></p>
  <a href="<?= htmlspecialchars(mp_storefront_url($settings->store_slug ?? '', 'order_received/' . $order->order_code), ENT_QUOTES, 'UTF-8'); ?>">View order</a>
</main>
</body>
</html>
