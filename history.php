<?php
declare(strict_types=1);
require __DIR__ . '/config.php';
require __DIR__ . '/page_helpers.php';
require __DIR__ . '/handlers/history-handler.php';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5f5f5">
    <title>Receipts &amp; history — POS System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div id="page-view" class="app-shell">
        <?php require __DIR__ . '/sidebar.php'; ?>
        <main class="main-content">
            <header class="page-header">
                <div>
                    <p class="eyebrow">SALES RECORDS</p>
                    <h1>Receipts &amp; history</h1>
                    <p class="page-description">Review recent transactions and open itemized receipts.</p>
                </div>
                <a class="button button-light" href="history.php">Refresh</a>
            </header>
            <?php if ($loadError !== ''): ?>
                <div class="notice notice-error" role="alert"><?= pageEscape($loadError) ?></div>
            <?php endif; ?>
            <?php if ($receiptError !== ''): ?>
                <div class="notice notice-error" role="alert"><?= pageEscape($receiptError) ?></div>
            <?php endif; ?>
            <?php if ($receipt !== null): ?>
                <section id="receipt-detail" class="panel receipt-detail">
                    <div class="section-heading">
                        <div>
                            <p class="eyebrow">CUSTOMER RECEIPT</p>
                            <h2><?= pageEscape($receipt['order_id']) ?></h2>
                        </div>
                        <a class="button button-light no-print" href="history.php">Back to history</a>
                    </div>
                    <p class="receipt-date"><?= pageEscape(date('d M Y H:i', strtotime($receipt['created_at']))) ?></p>
                    <div class="table-wrap">
                        <table class="receipt-table">
                            <thead><tr><th>Item</th><th>Qty</th><th>Price</th><th>Amount</th></tr></thead>
                            <tbody>
                                <?php foreach ($receiptItems as $item): ?>
                                    <?php $lineTotal = (int) $item['unit_price'] * (int) $item['quantity']; ?>
                                    <tr>
                                        <td><?= pageEscape($item['product_name']) ?> (<?= pageEscape($item['sku']) ?>)</td>
                                        <td><?= pageEscape($item['quantity']) ?></td>
                                        <td><?= pageEscape(pageMoney($item['unit_price'])) ?></td>
                                        <td><?= pageEscape(pageMoney($lineTotal)) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <dl class="receipt-totals">
                        <div><dt>Subtotal</dt><dd><?= pageEscape(pageMoney($receipt['subtotal_amount'])) ?></dd></div>
                        <?php if ((int) $receipt['discount_amount'] > 0): ?>
                            <?php if ($receiptDiscounts === []): ?>
                                <div><dt>Discount</dt><dd>-<?= pageEscape(pageMoney($receipt['discount_amount'])) ?></dd></div>
                            <?php else: ?>
                                <?php foreach ($receiptDiscounts as $discount): ?>
                                    <?php $discountLabel = $discount['discount_type'] === 'percentage' ? 'Discount (' . $discount['discount_value'] . '%)' : 'Discount (Rp)'; ?>
                                    <div><dt><?= pageEscape($discountLabel) ?></dt><dd>-<?= pageEscape(pageMoney($discount['discount_amount'])) ?></dd></div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        <?php endif; ?>
                        <div><dt>Total</dt><dd><?= pageEscape(pageMoney($receipt['total_amount'])) ?></dd></div>
                        <?php if ($receipt['payment_method'] === 'cash'): ?>
                            <div><dt>Cash received</dt><dd><?= pageEscape(pageMoney($receipt['cash_received'])) ?></dd></div>
                            <div><dt>Change</dt><dd><?= pageEscape(pageMoney($receipt['change_due'])) ?></dd></div>
                        <?php else: ?>
                            <div><dt>Payment</dt><dd>Legacy online payment</dd></div>
                        <?php endif; ?>
                    </dl>
                    <p class="receipt-thanks">Thank you for shopping with us.</p>
                    <p class="receipt-print-help">Use your browser’s print command to print this receipt.</p>
                </section>
            <?php endif; ?>
            <section class="panel">
                <div class="section-heading">
                    <div>
                        <p class="eyebrow">LATEST 100</p>
                        <h2>Sales history</h2>
                    </div>
                    <span class="count-pill"><?= count($sales) ?> <?= count($sales) === 1 ? 'receipt' : 'receipts' ?></span>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Date</th><th>Receipt</th><th>Payment</th><th>Total</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                            <?php if ($sales === []): ?>
                                <tr><td class="table-empty" colspan="6">No sales have been recorded yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($sales as $sale): ?>
                                    <?php $statusClass = preg_replace('/[^a-z0-9_-]/', '', strtolower((string) $sale['status'])); ?>
                                    <tr>
                                        <td><?= pageEscape(date('d M Y H:i', strtotime($sale['created_at']))) ?></td>
                                        <td class="table-product"><?= pageEscape($sale['order_id']) ?></td>
                                        <td><?= $sale['payment_method'] === 'cash' ? 'Cash' : 'Legacy online' ?></td>
                                        <td><?= pageEscape(pageMoney($sale['total_amount'])) ?></td>
                                        <td><span class="status status-<?= pageEscape($statusClass) ?>"><?= pageEscape($sale['status']) ?></span></td>
                                        <td><a class="text-button" href="history.php?receipt=<?= rawurlencode((string) $sale['order_id']) ?>">View receipt</a></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>
</body>
</html>
