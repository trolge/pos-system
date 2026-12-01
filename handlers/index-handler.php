<?php
declare(strict_types=1);

function cartLines(PDO $pdo, array $cart, bool $lockStock): array
{
    ksort($cart, SORT_NUMERIC);
    $suffix = $lockStock ? ' FOR UPDATE' : '';
    $query = $pdo->prepare(
        'SELECT id, sku, name, price, stock FROM products WHERE id = ?' . $suffix
    );
    $lines = [];
    foreach ($cart as $productId => $rawQuantity) {
        $id = formInteger($productId, 'Product', 1, 4294967295);
        $quantity = formInteger($rawQuantity, 'Quantity', 1, 10000);
        $query->execute([$id]);
        $product = $query->fetch();
        if (!$product) {
            throw new DomainException('A product in the cart no longer exists.');
        }
        if ((int) $product['stock'] < $quantity) {
            throw new DomainException($product['name'] . ' does not have enough stock.');
        }
        $product['quantity'] = $quantity;
        $lines[] = $product;
    }

    return $lines;
}

function percentageDiscountAmount(int $subtotal, int $percentage): int
{
    $amount = intdiv($subtotal, 100) * $percentage;
    $fraction = ($subtotal % 100) * $percentage;
    $amount += intdiv($fraction, 100);
    if ($fraction % 100 >= 50) {
        $amount++;
    }

    return $amount;
}

function calculateSaleTotals(array $lines, array $discounts): array
{
    $subtotal = 0;
    foreach ($lines as $line) {
        $price = (int) $line['price'];
        $quantity = (int) $line['quantity'];
        if ($price > intdiv(PHP_INT_MAX - $subtotal, $quantity)) {
            throw new DomainException('Sale total is too large.');
        }
        $subtotal += $price * $quantity;
    }

    $totalPercentage = 0;
    $percentageFloorTotal = 0;
    $fixedTotal = 0;
    $breakdown = [];
    $percentageRemainders = [];
    foreach ($discounts as $index => $discount) {
        if (!is_array($discount)
            || !isset($discount['type'], $discount['value'])
            || !is_string($discount['type'])
            || !is_int($discount['value'])
        ) {
            throw new InvalidArgumentException('Enter valid discount details.');
        }
        $type = $discount['type'];
        $value = $discount['value'];
        if (!in_array($type, ['amount', 'percentage'], true) || $value < 0) {
            throw new InvalidArgumentException('Enter valid discount details.');
        }

        if ($type === 'percentage') {
            if ($value > 100 || $totalPercentage > 100 - $value) {
                throw new InvalidArgumentException('Combined percentage discounts cannot exceed 100%.');
            }
            $totalPercentage += $value;
            $fraction = ($subtotal % 100) * $value;
            $amount = intdiv($subtotal, 100) * $value + intdiv($fraction, 100);
            $percentageFloorTotal += $amount;
            $percentageRemainders[] = [
                'index' => $index,
                'remainder' => $fraction % 100,
            ];
            $breakdown[$index] = [
                'type' => $type,
                'value' => $value,
                'discount_amount' => $amount,
            ];
        } else {
            if ($value > $subtotal - $fixedTotal) {
                throw new DomainException('Discounts cannot exceed the sale subtotal.');
            }
            $fixedTotal += $value;
            $breakdown[$index] = [
                'type' => $type,
                'value' => $value,
                'discount_amount' => $value,
            ];
        }
    }

    $percentageTotal = percentageDiscountAmount($subtotal, $totalPercentage);
    $roundingAdjustment = $percentageTotal - $percentageFloorTotal;
    usort($percentageRemainders, static function (array $left, array $right): int {
        return $right['remainder'] <=> $left['remainder']
            ?: $left['index'] <=> $right['index'];
    });
    for ($index = 0; $index < $roundingAdjustment; $index++) {
        $discountIndex = $percentageRemainders[$index]['index'];
        $breakdown[$discountIndex]['discount_amount']++;
    }

    if ($fixedTotal > $subtotal - $percentageTotal) {
        throw new DomainException('Discounts cannot exceed the sale subtotal.');
    }
    ksort($breakdown, SORT_NUMERIC);
    $discountAmount = $percentageTotal + $fixedTotal;
    $recordedDiscounts = array_values(array_filter(
        $breakdown,
        static fn (array $discount): bool => $discount['value'] > 0
    ));
    $summaryType = 'amount';
    $summaryValue = 0;
    if (count($recordedDiscounts) === 1) {
        $summaryType = $recordedDiscounts[0]['type'];
        $summaryValue = $recordedDiscounts[0]['value'];
    } elseif (count($recordedDiscounts) > 1) {
        $summaryType = 'stacked';
    }

    return [
        'subtotal_amount' => $subtotal,
        'discount_type' => $summaryType,
        'discount_value' => $summaryValue,
        'discount_amount' => $discountAmount,
        'total_amount' => $subtotal - $discountAmount,
        'discount_breakdown' => array_values($breakdown),
    ];
}

function normalizeDiscountInputs(mixed $rawDiscounts): array
{
    if (!is_array($rawDiscounts)) {
        throw new InvalidArgumentException('Enter valid discount details.');
    }

    $discounts = [];
    foreach ($rawDiscounts as $rawDiscount) {
        if (!is_array($rawDiscount)) {
            throw new InvalidArgumentException('Enter valid discount details.');
        }
        $type = $rawDiscount['type'] ?? 'amount';
        if (!is_string($type) || !in_array($type, ['amount', 'percentage'], true)) {
            throw new InvalidArgumentException('Choose a valid discount type.');
        }
        $value = $rawDiscount['value'] ?? '0';
        if ($value === '') {
            $value = '0';
        }
        $discounts[] = [
            'type' => $type,
            'value' => formInteger($value, 'Discount value', 0, 9000000000000000),
        ];
    }

    return $discounts;
}

function readDiscountInputs(): array
{
    if (array_key_exists('discounts', $_POST)) {
        return normalizeDiscountInputs($_POST['discounts']);
    }

    if (isset($_POST['discount_type']) || isset($_POST['discount_value'])) {
        return normalizeDiscountInputs([[
            'type' => $_POST['discount_type'] ?? 'amount',
            'value' => $_POST['discount_value'] ?? '0',
        ]]);
    }

    return [];
}

function createCashSale(
    PDO $pdo,
    array $cart,
    int $cashReceived,
    array $discounts
): array
{
    if ($cart === []) {
        throw new DomainException('Add at least one product before completing a sale.');
    }

    $pdo->beginTransaction();
    try {
        $lines = cartLines($pdo, $cart, true);
        $totals = calculateSaleTotals($lines, $discounts);
        $total = $totals['total_amount'];
        if ($cashReceived < $total) {
            throw new DomainException('Cash received must be at least the sale total.');
        }

        $changeDue = $cashReceived - $total;
        $orderId = 'POS-' . strtoupper(bin2hex(random_bytes(8)));
        $insertSale = $pdo->prepare(
            'INSERT INTO sales (
                order_id, subtotal_amount, discount_type, discount_value, discount_amount,
                total_amount, cash_received, change_due, payment_method, status
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $insertSale->execute([
            $orderId,
            $totals['subtotal_amount'],
            $totals['discount_type'],
            $totals['discount_value'],
            $totals['discount_amount'],
            $total,
            $cashReceived,
            $changeDue,
            'cash',
            'paid',
        ]);
        $saleId = (int) $pdo->lastInsertId();

        $insertItem = $pdo->prepare(
            'INSERT INTO sale_items (sale_id, product_id, product_name, sku, unit_price, quantity)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $insertDiscount = $pdo->prepare(
            'INSERT INTO sale_discounts (sale_id, discount_type, discount_value, discount_amount, sort_order)
             VALUES (?, ?, ?, ?, ?)'
        );
        foreach ($totals['discount_breakdown'] as $index => $discount) {
            if ($discount['value'] === 0) {
                continue;
            }
            $insertDiscount->execute([
                $saleId,
                $discount['type'],
                $discount['value'],
                $discount['discount_amount'],
                $index + 1,
            ]);
        }
        $decreaseStock = $pdo->prepare(
            'UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?'
        );
        foreach ($lines as $line) {
            $quantity = (int) $line['quantity'];
            $insertItem->execute([
                $saleId,
                (int) $line['id'],
                $line['name'],
                $line['sku'],
                (int) $line['price'],
                $quantity,
            ]);
            $decreaseStock->execute([$quantity, (int) $line['id'], $quantity]);
            if ($decreaseStock->rowCount() !== 1) {
                throw new DomainException('Stock changed while creating the sale. Please try again.');
            }
        }

        $pdo->commit();
        return [
            'order_id' => $orderId,
            'subtotal_amount' => $totals['subtotal_amount'],
            'discount_amount' => $totals['discount_amount'],
            'total_amount' => $total,
            'change_due' => $changeDue,
        ];
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

$pdo = db();
require_once __DIR__ . '/../auth_helpers.php';
$currentUser = authenticatedUser($pdo);
$isAuthenticated = $currentUser !== null;
$userCount = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    requireFormCsrf();
    $action = $_POST['action'] ?? '';
    if (!is_string($action)) {
        http_response_code(400);
        exit('Invalid form action.');
    }
    if ($action === '' && array_key_exists('remove_discount_index', $_POST)) {
        $action = 'remove_discount_row';
    }

    try {
        if ($action === 'setup') {
            $username = trim((string) ($_POST['username'] ?? ''));
            $email = validatedEmail($_POST['email'] ?? null);
            $password = (string) ($_POST['password'] ?? '');
            if (!preg_match('/^[A-Za-z0-9_-]{3,32}$/', $username)) {
                throw new InvalidArgumentException('Username must be 3–32 letters, numbers, underscores, or hyphens.');
            }
            if (strlen($password) < 12 || strlen($password) > 200) {
                throw new InvalidArgumentException('Choose a password between 12 and 200 characters.');
            }

            $lockName = 'pos_admin_setup_' . substr(hash('sha256', envValue('DB_NAME', 'pos_system')), 0, 32);
            $lockQuery = $pdo->prepare('SELECT GET_LOCK(?, 10)');
            $lockQuery->execute([$lockName]);
            if ((int) $lockQuery->fetchColumn() !== 1) {
                throw new DomainException('The first administrator account could not be created. Please try again.');
            }

            try {
                $pdo->beginTransaction();
                try {
                    if ((int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() !== 0) {
                        throw new DomainException('The first administrator account has already been created.');
                    }
                    $insert = $pdo->prepare(
                        'INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, ?)'
                    );
                    $insert->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT), 'admin']);
                    $userId = (int) $pdo->lastInsertId();
                    $pdo->commit();
                } catch (Throwable $error) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    throw $error;
                }
            } finally {
                $releaseLock = $pdo->prepare('SELECT RELEASE_LOCK(?)');
                $releaseLock->execute([$lockName]);
            }

            $userQuery = $pdo->prepare('SELECT id, username, role FROM users WHERE id = ?');
            $userQuery->execute([$userId]);
            startUserSession($userQuery->fetch());
            pageRedirect('index.php');
        }

        if ($action === 'login') {
            $identifier = trim((string) ($_POST['username'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');
            $query = $pdo->prepare(
                'SELECT id, username, email, role, password_hash
                 FROM users WHERE username = ? OR email = ? LIMIT 1'
            );
            $query->execute([$identifier, $identifier]);
            $user = $query->fetch();
            if (!$user || !password_verify($password, $user['password_hash'])) {
                throw new DomainException('Incorrect username or password.');
            }

            startUserSession($user);
            pageRedirect('index.php');
        }

        if ($action === 'logout') {
            clearUserSession();
            pageRedirect('index.php');
        }

        if (!$isAuthenticated) {
            pageRedirect('index.php');
        }

        $cart = $_SESSION['pos_cart'] ?? [];
        if (!is_array($cart)) {
            $cart = [];
        }

        if ($action === 'add_to_cart') {
            $productId = formInteger($_POST['product_id'] ?? null, 'Product', 1, 4294967295);
            $query = $pdo->prepare('SELECT stock, name FROM products WHERE id = ?');
            $query->execute([$productId]);
            $product = $query->fetch();
            if (!$product) {
                throw new DomainException('Product not found.');
            }
            $quantity = (int) ($cart[$productId] ?? 0) + 1;
            if ($quantity > (int) $product['stock']) {
                throw new DomainException('No more ' . $product['name'] . ' units are available.');
            }
            $cart[$productId] = $quantity;
            $_SESSION['pos_cart'] = $cart;
            unset($_SESSION['cash_received_preview']);
            setPageFlash($product['name'] . ' added to the cart.');
        } elseif ($action === 'update_cart') {
            $productId = formInteger($_POST['product_id'] ?? null, 'Product', 1, 4294967295);
            $quantity = formInteger($_POST['quantity'] ?? null, 'Quantity', 0, 10000);
            if (!array_key_exists($productId, $cart)) {
                throw new DomainException('That product is no longer in the cart.');
            }
            if ($quantity === 0) {
                unset($cart[$productId]);
            } else {
                $query = $pdo->prepare('SELECT stock FROM products WHERE id = ?');
                $query->execute([$productId]);
                $product = $query->fetch();
                if (!$product || $quantity > (int) $product['stock']) {
                    throw new DomainException('The requested quantity is not available in stock.');
                }
                $cart[$productId] = $quantity;
            }
            $_SESSION['pos_cart'] = $cart;
            unset($_SESSION['cash_received_preview']);
        } elseif ($action === 'clear_cart') {
            $_SESSION['pos_cart'] = [];
            unset($_SESSION['cash_received_preview']);
            unset($_SESSION['pos_discounts'], $_SESSION['pos_discount_type'], $_SESSION['pos_discount_value']);
        } elseif ($action === 'remove_discount') {
            unset($_SESSION['pos_discounts'], $_SESSION['pos_discount_type'], $_SESSION['pos_discount_value'], $_SESSION['cash_received_preview']);
            setPageFlash('All discounts removed.');
        } elseif ($action === 'remove_discount_row') {
            $discounts = readDiscountInputs();
            $index = formInteger(
                $_POST['remove_discount_index'] ?? null,
                'Discount',
                0,
                max(0, count($discounts) - 1)
            );
            if (!array_key_exists($index, $discounts)) {
                throw new DomainException('Discount not found.');
            }
            unset($discounts[$index]);
            $_SESSION['pos_discounts'] = array_values($discounts);
            unset($_SESSION['pos_discount_type'], $_SESSION['pos_discount_value'], $_SESSION['cash_received_preview']);
            setPageFlash('Discount removed.');
        } elseif ($action === 'add_discount') {
            if ($cart === []) {
                throw new DomainException('Add a product before adding discounts.');
            }
            $discounts = readDiscountInputs();
            $lines = cartLines($pdo, $cart, false);
            calculateSaleTotals($lines, $discounts);
            $discounts[] = ['type' => 'amount', 'value' => 0];
            $_SESSION['pos_discounts'] = $discounts;
            unset($_SESSION['pos_discount_type'], $_SESSION['pos_discount_value'], $_SESSION['cash_received_preview']);
        } elseif ($action === 'preview_total') {
            if ($cart === []) {
                throw new DomainException('Add at least one product before calculating the total.');
            }
            $discounts = readDiscountInputs();
            $lines = cartLines($pdo, $cart, false);
            calculateSaleTotals($lines, $discounts);
            $_SESSION['pos_discounts'] = $discounts;
            unset($_SESSION['pos_discount_type'], $_SESSION['pos_discount_value']);
            unset($_SESSION['cash_received_preview']);
        } elseif ($action === 'preview_change') {
            if ($cart === []) {
                throw new DomainException('Add at least one product before calculating change.');
            }
            $cashReceived = formInteger($_POST['cash_received'] ?? null, 'Cash received', 0, 9000000000000000);
            $discounts = readDiscountInputs();
            $lines = cartLines($pdo, $cart, false);
            calculateSaleTotals($lines, $discounts);
            $_SESSION['pos_discounts'] = $discounts;
            unset($_SESSION['pos_discount_type'], $_SESSION['pos_discount_value']);
            $_SESSION['cash_received_preview'] = $cashReceived;
        } elseif ($action === 'checkout') {
            if (!$isAuthenticated) {
                pageRedirect('index.php');
            }
            $cashReceived = formInteger($_POST['cash_received'] ?? null, 'Cash received', 0, 9000000000000000);
            $discounts = readDiscountInputs();
            $lines = cartLines($pdo, $cart, false);
            calculateSaleTotals($lines, $discounts);
            $_SESSION['pos_discounts'] = $discounts;
            unset($_SESSION['pos_discount_type'], $_SESSION['pos_discount_value']);
            $_SESSION['cash_received_preview'] = $cashReceived;
            $sale = createCashSale($pdo, $cart, $cashReceived, $discounts);
            $_SESSION['pos_cart'] = [];
            unset($_SESSION['cash_received_preview']);
            unset($_SESSION['pos_discounts'], $_SESSION['pos_discount_type'], $_SESSION['pos_discount_value']);
            setPageFlash(
                'Sale ' . $sale['order_id'] . ' completed. Change due: ' . pageMoney($sale['change_due']) . '.'
            );
        } else {
            throw new InvalidArgumentException('Unknown POS action.');
        }
    } catch (InvalidArgumentException | DomainException $error) {
        setPageFlash($error->getMessage(), 'error');
    } catch (Throwable $error) {
        error_log('POS form failed: ' . $error->getMessage());
        setPageFlash('The request could not be completed. Check the server logs.', 'error');
    }

    $search = $_POST['q'] ?? '';
    pageRedirect('index.php' . (is_string($search) && $search !== '' ? '?q=' . rawurlencode($search) : ''));
}

$setupRequired = $userCount === 0;
$search = $_GET['q'] ?? '';
if (!is_string($search)) {
    $search = '';
}
$products = [];
$cartLinesForPage = [];
$cartWarning = '';
$cashReceivedPreview = $_SESSION['cash_received_preview'] ?? null;

if ($isAuthenticated) {
    $products = $pdo->query(
        'SELECT id, sku, name, price, stock FROM products ORDER BY name ASC'
    )->fetchAll();
    $productsById = [];
    foreach ($products as $product) {
        $productsById[(int) $product['id']] = $product;
    }

    $cart = $_SESSION['pos_cart'] ?? [];
    if (!is_array($cart)) {
        $cart = [];
    }
    foreach ($cart as $productId => $quantity) {
        $id = (int) $productId;
        $product = $productsById[$id] ?? null;
        if (!$product || (int) $product['stock'] < 1) {
            unset($cart[$productId]);
            $cartWarning = 'An unavailable item was removed from your cart.';
            continue;
        }
        $quantity = max(1, min((int) $quantity, (int) $product['stock'], 10000));
        $cart[$productId] = $quantity;
        $product['quantity'] = $quantity;
        $cartLinesForPage[] = $product;
    }
    $_SESSION['pos_cart'] = $cart;
    if ($search !== '') {
        $needle = mb_strtolower($search);
        $products = array_values(array_filter($products, static function (array $product) use ($needle): bool {
            return str_contains(mb_strtolower($product['name'] . ' ' . $product['sku']), $needle);
        }));
    }
}

$storedDiscounts = $_SESSION['pos_discounts'] ?? null;
if ($storedDiscounts === null) {
    $storedDiscounts = isset($_SESSION['pos_discount_type']) || isset($_SESSION['pos_discount_value'])
        ? [[
            'type' => $_SESSION['pos_discount_type'] ?? 'amount',
            'value' => $_SESSION['pos_discount_value'] ?? 0,
        ]]
        : [];
}
unset($_SESSION['pos_discount_type'], $_SESSION['pos_discount_value']);

try {
    $discountInputs = normalizeDiscountInputs($storedDiscounts);
} catch (InvalidArgumentException $error) {
    $discountInputs = [];
    unset($_SESSION['pos_discounts'], $_SESSION['cash_received_preview']);
    setPageFlash('Invalid discounts were cleared.', 'error');
}
$discountDisplayInputs = $discountInputs === []
    ? [['type' => 'amount', 'value' => 0]]
    : $discountInputs;

try {
    $saleTotals = calculateSaleTotals($cartLinesForPage, $discountInputs);
} catch (DomainException $error) {
    if ($error->getMessage() !== 'Discounts cannot exceed the sale subtotal.') {
        throw $error;
    }
    $discountInputs = [];
    $discountDisplayInputs = [['type' => 'amount', 'value' => 0]];
    unset($_SESSION['pos_discounts'], $_SESSION['cash_received_preview']);
    $cashReceivedPreview = null;
    setPageFlash('Discounts were cleared because they exceed the updated subtotal.', 'error');
    $saleTotals = calculateSaleTotals($cartLinesForPage, []);
} catch (InvalidArgumentException $error) {
    $discountInputs = [];
    $discountDisplayInputs = [['type' => 'amount', 'value' => 0]];
    unset($_SESSION['pos_discounts'], $_SESSION['cash_received_preview']);
    $cashReceivedPreview = null;
    setPageFlash('Invalid discounts were cleared.', 'error');
    $saleTotals = calculateSaleTotals($cartLinesForPage, []);
}

$cashPreviewChange = null;
$cashPreviewShortfall = null;
if (is_int($cashReceivedPreview) || is_string($cashReceivedPreview) && ctype_digit($cashReceivedPreview)) {
    $cashReceivedPreview = (int) $cashReceivedPreview;
    $cashPreviewChange = max(0, $cashReceivedPreview - $saleTotals['total_amount']);
    $cashPreviewShortfall = max(0, $saleTotals['total_amount'] - $cashReceivedPreview);
} else {
    $cashReceivedPreview = '';
}
$flash = takePageFlash();
$currentPage = 'pos';
