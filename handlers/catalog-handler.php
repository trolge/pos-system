<?php
declare(strict_types=1);

$pdo = db();
require_once __DIR__ . '/../auth_helpers.php';
$currentUser = requireAdmin($pdo);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    requireFormCsrf();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'add_product') {
            $name = trim((string) ($_POST['name'] ?? ''));
            $sku = strtoupper(trim((string) ($_POST['sku'] ?? '')));
            if ($name === '' || mb_strlen($name) > 160) {
                throw new InvalidArgumentException('Product name is required and must be 160 characters or fewer.');
            }
            if (!preg_match('/^[A-Z0-9._-]{1,64}$/', $sku)) {
                throw new InvalidArgumentException('SKU may contain only letters, numbers, dots, underscores, and hyphens.');
            }
            $price = formInteger($_POST['price'] ?? null, 'Price', 1, 1000000000);
            $stock = formInteger($_POST['stock'] ?? null, 'Stock', 0, 4294967295);
            $insert = $pdo->prepare(
                'INSERT INTO products (sku, name, price, stock) VALUES (?, ?, ?, ?)'
            );
            $insert->execute([$sku, $name, $price, $stock]);
            setPageFlash('Product added to your inventory.');
        } elseif ($action === 'set_stock') {
            $productId = formInteger($_POST['product_id'] ?? null, 'Product', 1, 4294967295);
            $stock = formInteger($_POST['stock'] ?? null, 'Stock', 0, 4294967295);
            $update = $pdo->prepare('UPDATE products SET stock = ? WHERE id = ?');
            $update->execute([$stock, $productId]);
            if ($update->rowCount() !== 1) {
                $exists = $pdo->prepare('SELECT id FROM products WHERE id = ?');
                $exists->execute([$productId]);
                if (!$exists->fetchColumn()) {
                    throw new DomainException('Product not found.');
                }
            }
            setPageFlash('Stock set to ' . $stock . '.');
        } elseif ($action === 'set_price') {
            $productId = formInteger($_POST['product_id'] ?? null, 'Product', 1, 4294967295);
            $price = formInteger($_POST['price'] ?? null, 'Price', 1, 1000000000);
            $update = $pdo->prepare('UPDATE products SET price = ? WHERE id = ?');
            $update->execute([$price, $productId]);
            if ($update->rowCount() !== 1) {
                $exists = $pdo->prepare('SELECT id FROM products WHERE id = ?');
                $exists->execute([$productId]);
                if (!$exists->fetchColumn()) {
                    throw new DomainException('Product not found.');
                }
            }
            setPageFlash('Price set to ' . pageMoney($price) . '.');
        } elseif ($action === 'restock') {
            $productId = formInteger($_POST['product_id'] ?? null, 'Product', 1, 4294967295);
            $quantity = formInteger($_POST['quantity'] ?? null, 'Restock quantity', 1, 1000000);
            $update = $pdo->prepare(
                'UPDATE products SET stock = stock + ?
                 WHERE id = ? AND stock <= 4294967295 - ?'
            );
            $update->execute([$quantity, $productId, $quantity]);
            if ($update->rowCount() !== 1) {
                throw new DomainException('Product was not found or the resulting stock is too large.');
            }
            setPageFlash('Product stock updated.');
        } else {
            throw new InvalidArgumentException('Unknown catalog action.');
        }
    } catch (InvalidArgumentException | DomainException $error) {
        setPageFlash($error->getMessage(), 'error');
    } catch (PDOException $error) {
        if (($error->errorInfo[0] ?? '') === '23000') {
            setPageFlash('That SKU is already in use. Choose a unique SKU.', 'error');
        } else {
            error_log('Catalog form failed: ' . $error->getMessage());
            setPageFlash('The product could not be saved. Check the server logs.', 'error');
        }
    } catch (Throwable $error) {
        error_log('Catalog form failed: ' . $error->getMessage());
        setPageFlash('The catalog request could not be completed. Check the server logs.', 'error');
    }

    $search = $_POST['q'] ?? '';
    pageRedirect('catalog.php' . (is_string($search) && $search !== '' ? '?q=' . rawurlencode($search) : ''));
}

$search = $_GET['q'] ?? '';
if (!is_string($search)) {
    $search = '';
}
$products = $pdo->query(
    'SELECT id, sku, name, price, stock FROM products ORDER BY name ASC'
)->fetchAll();
if ($search !== '') {
    $needle = mb_strtolower($search);
    $products = array_values(array_filter($products, static function (array $product) use ($needle): bool {
        return str_contains(mb_strtolower($product['name'] . ' ' . $product['sku']), $needle);
    }));
}
$flash = takePageFlash();
$currentPage = 'catalog';
