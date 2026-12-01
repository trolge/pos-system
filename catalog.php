<?php
declare(strict_types=1);
require __DIR__ . '/config.php';
require __DIR__ . '/page_helpers.php';
require __DIR__ . '/handlers/catalog-handler.php';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5f5f5">
    <title>Store catalog — POS System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="app-shell">
        <?php require __DIR__ . '/sidebar.php'; ?>
        <main class="main-content">
            <header class="page-header">
                <div>
                    <p class="eyebrow">STORE MANAGEMENT</p>
                    <h1>Store catalog</h1>
                    <p class="page-description">Manage products, prices, and stock levels.</p>
                </div>
            </header>
            <?php if ($flash !== null): ?>
                <div class="notice notice-<?= $flash['type'] === 'error' ? 'error' : 'success' ?>" role="status"><?= pageEscape($flash['message']) ?></div>
            <?php endif; ?>
            <section class="catalog-page-grid">
                <section class="panel">
                    <div class="section-heading">
                        <div>
                            <p class="eyebrow">NEW ITEM</p>
                            <h2>Add product</h2>
                        </div>
                    </div>
                    <form id="product-form" class="product-form product-form-single" method="post" action="catalog.php">
                        <input type="hidden" name="csrf_token" value="<?= pageEscape(csrfToken()) ?>">
                        <input type="hidden" name="action" value="add_product">
                        <input type="hidden" name="q" value="<?= pageEscape($search) ?>">
                        <label>Product name<input name="name" maxlength="160" required placeholder="e.g. Bottled water"></label>
                        <label>SKU<input name="sku" maxlength="64" required placeholder="e.g. WTR-600"></label>
                        <label>Price (Rp)<input name="price" type="number" min="1" step="1" required placeholder="5000"></label>
                        <label>Starting stock<input name="stock" type="number" min="0" step="1" value="0" required></label>
                        <button class="button button-dark" type="submit">Add product</button>
                    </form>
                </section>
                <section class="panel">
                    <div class="section-heading">
                        <div>
                            <p class="eyebrow">INVENTORY</p>
                            <h2>Products &amp; stock</h2>
                        </div>
                        <span class="count-pill"><?= count($products) ?> <?= count($products) === 1 ? 'item' : 'items' ?></span>
                    </div>
                    <form class="search-box" method="get" action="catalog.php">
                        <label class="search-label" for="catalog-search">⌕</label>
                        <input id="catalog-search" name="q" type="search" value="<?= pageEscape($search) ?>" placeholder="Search products or SKU" autocomplete="off">
                        <button class="text-button" type="submit">Search</button>
                    </form>
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>Product</th><th>SKU</th><th>Set price</th><th>Set stock</th><th>Restock</th></tr></thead>
                            <tbody>
                                <?php if ($products === []): ?>
                                    <tr><td class="table-empty" colspan="5"><?= $search === '' ? 'No products yet.' : 'No matching products.' ?></td></tr>
                                <?php else: ?>
                                    <?php foreach ($products as $product): ?>
                                        <tr>
                                            <td class="table-product"><?= pageEscape($product['name']) ?></td>
                                            <td class="table-muted"><?= pageEscape($product['sku']) ?></td>
                                            <td>
                                                <form class="price-edit-form" method="post" action="catalog.php">
                                                    <input type="hidden" name="csrf_token" value="<?= pageEscape(csrfToken()) ?>">
                                                    <input type="hidden" name="action" value="set_price">
                                                    <input type="hidden" name="product_id" value="<?= pageEscape($product['id']) ?>">
                                                    <input type="hidden" name="q" value="<?= pageEscape($search) ?>">
                                                    <input name="price" type="number" min="1" max="1000000000" step="1" value="<?= pageEscape($product['price']) ?>" required aria-label="Set price for <?= pageEscape($product['name']) ?>">
                                                    <button class="text-button" type="submit">Save</button>
                                                </form>
                                            </td>
                                            <td>
                                                <form class="stock-edit-form" method="post" action="catalog.php">
                                                    <input type="hidden" name="csrf_token" value="<?= pageEscape(csrfToken()) ?>">
                                                    <input type="hidden" name="action" value="set_stock">
                                                    <input type="hidden" name="product_id" value="<?= pageEscape($product['id']) ?>">
                                                    <input type="hidden" name="q" value="<?= pageEscape($search) ?>">
                                                    <input name="stock" type="number" min="0" max="4294967295" step="1" value="<?= pageEscape($product['stock']) ?>" required aria-label="Set stock for <?= pageEscape($product['name']) ?>">
                                                    <button class="text-button" type="submit">Save</button>
                                                </form>
                                            </td>
                                            <td>
                                                <form class="restock-form" method="post" action="catalog.php">
                                                    <input type="hidden" name="csrf_token" value="<?= pageEscape(csrfToken()) ?>">
                                                    <input type="hidden" name="action" value="restock">
                                                    <input type="hidden" name="product_id" value="<?= pageEscape($product['id']) ?>">
                                                    <input type="hidden" name="q" value="<?= pageEscape($search) ?>">
                                                    <input name="quantity" type="number" min="1" max="1000000" value="1" required aria-label="Restock quantity for <?= pageEscape($product['name']) ?>">
                                                    <button class="text-button" type="submit">Add stock</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </section>
        </main>
    </div>
</body>
</html>
