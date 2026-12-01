<?php
declare(strict_types=1);

require_once __DIR__ . '/../auth_helpers.php';
$pdo = db();
$currentUser = requireAdmin($pdo);

$sales = [];
$receipt = null;
$receiptItems = [];
$receiptDiscounts = [];
$loadError = '';
$receiptError = '';
try {
    $sales = $pdo->query(
        'SELECT order_id, total_amount, cash_received, change_due, payment_method, status, created_at
         FROM sales ORDER BY id DESC LIMIT 100'
    )->fetchAll();

    $receiptId = $_GET['receipt'] ?? '';
    if (!is_string($receiptId)) {
        $receiptId = '';
        $receiptError = 'Receipt not found.';
    }
    $receiptId = trim($receiptId);
    if ($receiptId !== '') {
        if (strlen($receiptId) > 40) {
            $receiptError = 'Receipt not found.';
        } else {
            $receiptQuery = $pdo->prepare(
                'SELECT id, order_id, subtotal_amount, discount_type, discount_value, discount_amount,
                        total_amount, cash_received, change_due, payment_method, status, created_at
                 FROM sales WHERE order_id = ?'
            );
            $receiptQuery->execute([$receiptId]);
            $receipt = $receiptQuery->fetch() ?: null;
            if ($receipt === null) {
                $receiptError = 'Receipt not found.';
            } else {
                $discountsQuery = $pdo->prepare(
                    'SELECT discount_type, discount_value, discount_amount
                     FROM sale_discounts WHERE sale_id = ? ORDER BY sort_order ASC, id ASC'
                );
                $discountsQuery->execute([(int) $receipt['id']]);
                $receiptDiscounts = $discountsQuery->fetchAll();

                $itemsQuery = $pdo->prepare(
                    'SELECT product_name, sku, unit_price, quantity
                     FROM sale_items WHERE sale_id = ? ORDER BY id ASC'
                );
                $itemsQuery->execute([(int) $receipt['id']]);
                $receiptItems = $itemsQuery->fetchAll();
            }
        }
    }
} catch (Throwable $error) {
    error_log('Unable to load POS receipt history: ' . $error->getMessage());
    $loadError = 'Receipt history could not be loaded. Check the server configuration and logs.';
}

$currentPage = 'history';
