<?php
declare(strict_types=1);
require __DIR__ . '/config.php';
require __DIR__ . '/page_helpers.php';
require __DIR__ . '/handlers/index-handler.php';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5f5f5">
    <title>POS System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<?php if (!$isAuthenticated): ?>
    <main class="page-shell">
        <section class="auth-card">
            <p class="eyebrow">POS SYSTEM</p>
            <h1><?= $setupRequired ? 'Set up your store' : 'Welcome back' ?></h1>
            <p class="muted"><?= $setupRequired ? 'Create the first administrator account to get started.' : 'Sign in to continue to the point of sale.' ?></p>
            <?php if ($flash !== null): ?>
                <div class="notice notice-<?= $flash['type'] === 'error' ? 'error' : 'success' ?>" role="status"><?= pageEscape($flash['message']) ?></div>
            <?php endif; ?>
            <form class="stack-form" method="post" action="index.php">
                <input type="hidden" name="csrf_token" value="<?= pageEscape(csrfToken()) ?>">
                <input type="hidden" name="action" value="<?= $setupRequired ? 'setup' : 'login' ?>">
                <label><?= $setupRequired ? 'Username' : 'Username or email' ?>
                    <input name="username" autocomplete="username" minlength="3" maxlength="254" required>
                </label>
                <?php if ($setupRequired): ?>
                    <label>Email
                        <input name="email" type="email" autocomplete="email" maxlength="254" required>
                    </label>
                <?php endif; ?>
                <label>Password
                    <input name="password" type="password" autocomplete="<?= $setupRequired ? 'new-password' : 'current-password' ?>" minlength="<?= $setupRequired ? '12' : '1' ?>" required>
                </label>
                <button class="button button-primary" type="submit"><?= $setupRequired ? 'Create administrator' : 'Sign in' ?></button>
            </form>
            <?php if (!$setupRequired): ?>
                <div class="auth-links">
                    <a class="button button-light" href="register.php">Create account</a>
                    <a class="text-button" href="forgot-password.php">Forgot password?</a>
                </div>
            <?php endif; ?>
        </section>
    </main>
<?php else: ?>
    <div class="app-shell">
        <?php require __DIR__ . '/sidebar.php'; ?>
        <main class="main-content">
            <header class="page-header">
                <div>
                    <p class="eyebrow">POS SYSTEM</p>
                    <h1>Point of sale</h1>
                    <p class="page-description">Build a cart and complete a cash transaction.</p>
                </div>
            </header>
            <?php if ($flash !== null): ?>
                <div class="notice notice-<?= $flash['type'] === 'error' ? 'error' : 'success' ?>" role="status"><?= pageEscape($flash['message']) ?></div>
            <?php endif; ?>
            <?php if ($cartWarning !== ''): ?>
                <div class="notice notice-error" role="status"><?= pageEscape($cartWarning) ?></div>
            <?php endif; ?>
            <section class="workspace-grid">
                <section class="panel catalog-panel">
                    <div class="section-heading">
                        <div>
                            <p class="eyebrow">CHECKOUT</p>
                            <h2>Products</h2>
                        </div>
                        <span class="count-pill"><?= count($products) ?> <?= count($products) === 1 ? 'item' : 'items' ?></span>
                    </div>
                    <form class="search-box" method="get" action="index.php">
                        <label class="search-label" for="product-search">⌕</label>
                        <input id="product-search" name="q" type="search" value="<?= pageEscape($search) ?>" placeholder="Search products or SKU" autocomplete="off">
                        <button class="text-button" type="submit">Search</button>
                    </form>
                    <div class="catalog-list">
                        <?php if ($products === []): ?>
                            <p class="empty-state"><?= $search === '' ? 'Add products in Store catalog to start a sale.' : 'No matching products.' ?></p>
                        <?php else: ?>
                            <?php foreach ($products as $product): ?>
                                <form class="product-row" method="post" action="index.php">
                                    <input type="hidden" name="csrf_token" value="<?= pageEscape(csrfToken()) ?>">
                                    <input type="hidden" name="action" value="add_to_cart">
                                    <input type="hidden" name="product_id" value="<?= pageEscape($product['id']) ?>">
                                    <input type="hidden" name="q" value="<?= pageEscape($search) ?>">
                                    <span class="product-details">
                                        <strong><?= pageEscape($product['name']) ?></strong>
                                        <span class="product-meta"><?= pageEscape($product['sku']) ?> · <?= pageEscape($product['stock']) ?> in stock</span>
                                    </span>
                                    <button class="product-add" type="submit"<?= (int) $product['stock'] < 1 ? ' disabled' : '' ?>>
                                        <?= pageEscape(pageMoney($product['price'])) ?>
                                    </button>
                                </form>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </section>
                <section class="panel cart-panel">
                    <div class="section-heading">
                        <div>
                            <p class="eyebrow">CURRENT SALE</p>
                            <h2>Your cart</h2>
                        </div>
                        <form method="post" action="index.php">
                            <input type="hidden" name="csrf_token" value="<?= pageEscape(csrfToken()) ?>">
                            <input type="hidden" name="action" value="clear_cart">
                            <input type="hidden" name="q" value="<?= pageEscape($search) ?>">
                            <button class="text-button" type="submit"<?= $cartLinesForPage === [] ? ' disabled' : '' ?>>Clear</button>
                        </form>
                    </div>
                    <div class="cart-items">
                        <?php if ($cartLinesForPage === []): ?>
                            <p class="empty-state cart-empty">Your cart is empty. Add a product to get started.</p>
                        <?php else: ?>
                            <?php foreach ($cartLinesForPage as $line): ?>
                                <div class="cart-row">
                                    <div class="cart-product">
                                        <strong><?= pageEscape($line['name']) ?></strong>
                                        <span class="product-meta"><?= pageEscape(pageMoney($line['price'])) ?> each</span>
                                    </div>
                                    <form class="cart-edit" method="post" action="index.php">
                                        <input type="hidden" name="csrf_token" value="<?= pageEscape(csrfToken()) ?>">
                                        <input type="hidden" name="action" value="update_cart">
                                        <input type="hidden" name="product_id" value="<?= pageEscape($line['id']) ?>">
                                        <input type="hidden" name="q" value="<?= pageEscape($search) ?>">
                                        <input name="quantity" type="number" min="0" max="<?= pageEscape($line['stock']) ?>" value="<?= pageEscape($line['quantity']) ?>" required aria-label="Quantity of <?= pageEscape($line['name']) ?>">
                                        <button class="text-button" type="submit">Update</button>
                                    </form>
                                    <strong><?= pageEscape(pageMoney((int) $line['price'] * (int) $line['quantity'])) ?></strong>
                                </div>
                            <?php endforeach; ?>
                            <p class="cart-hint">Set a quantity to 0 and update to remove an item.</p>
                        <?php endif; ?>
                    </div>
                    <div class="cart-summary">
                        <div><span>Subtotal</span><strong><?= pageEscape(pageMoney($saleTotals['subtotal_amount'])) ?></strong></div>
                        <?php foreach ($saleTotals['discount_breakdown'] as $discount): ?>
                            <?php if ($discount['discount_amount'] > 0): ?>
                                <div>
                                    <span>Discount<?= $discount['type'] === 'percentage' ? ' (' . pageEscape($discount['value']) . '%)' : ' (Rp)' ?></span>
                                    <strong>-<?= pageEscape(pageMoney($discount['discount_amount'])) ?></strong>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                        <div><span>Total due</span><strong><?= pageEscape(pageMoney($saleTotals['total_amount'])) ?></strong></div>
                        <p>Prices include any applicable taxes.</p>
                    </div>
                    <form class="cash-form" method="post" action="index.php">
                        <input type="hidden" name="csrf_token" value="<?= pageEscape(csrfToken()) ?>">
                        <input type="hidden" name="q" value="<?= pageEscape($search) ?>">
                        <div class="discount-list">
                            <?php foreach ($discountDisplayInputs as $index => $discount): ?>
                                <div class="discount-entry">
                                    <label class="payment-label" for="discount-type-<?= $index ?>">Discount type
                                        <select id="discount-type-<?= $index ?>" name="discounts[<?= $index ?>][type]">
                                            <option value="amount"<?= $discount['type'] === 'amount' ? ' selected' : '' ?>>Fixed amount (Rp)</option>
                                            <option value="percentage"<?= $discount['type'] === 'percentage' ? ' selected' : '' ?>>Percentage (%)</option>
                                        </select>
                                    </label>
                                    <label class="payment-label" for="discount-value-<?= $index ?>">Discount value
                                        <input id="discount-value-<?= $index ?>" name="discounts[<?= $index ?>][value]" type="number" min="0" max="9000000000000000" step="1" value="<?= pageEscape($discount['value']) ?>" required>
                                    </label>
                                    <button class="text-button" type="submit" name="remove_discount_index" value="<?= $index ?>" formnovalidate>Remove</button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <p class="cart-hint">Percentage discounts apply to the original subtotal; combined percentages cannot exceed 100%. Fixed discounts are subtracted afterward.</p>
                        <div class="cash-actions">
                            <button class="button button-light" type="submit" name="action" value="add_discount" formnovalidate<?= $cartLinesForPage === [] ? ' disabled' : '' ?>>Add discount</button>
                            <button class="button button-light" type="submit" name="action" value="preview_total" formnovalidate<?= $cartLinesForPage === [] ? ' disabled' : '' ?>>Calculate total</button>
                            <button class="button button-light" type="submit" name="action" value="remove_discount" formnovalidate<?= $saleTotals['discount_amount'] === 0 ? ' disabled' : '' ?>>Remove all</button>
                        </div>
                        <label class="payment-label" for="cash-received">Cash received (Rp)
                            <input id="cash-received" name="cash_received" type="number" min="0" max="9000000000000000" step="1" value="<?= pageEscape($cashReceivedPreview) ?>" placeholder="Enter amount received" required>
                        </label>
                        <div class="change-summary">
                            <span>Change due</span>
                            <?php if ($cashPreviewChange === null): ?>
                                <strong>Calculate after entering cash</strong>
                            <?php elseif ($cashPreviewShortfall > 0): ?>
                                <strong>Not enough cash</strong>
                                <small class="cash-short">Short <?= pageEscape(pageMoney($cashPreviewShortfall)) ?></small>
                            <?php else: ?>
                                <strong><?= pageEscape(pageMoney($cashPreviewChange)) ?></strong>
                            <?php endif; ?>
                        </div>
                        <div class="cash-actions">
                            <button class="button button-light" type="submit" name="action" value="preview_change"<?= $cartLinesForPage === [] ? ' disabled' : '' ?>>Calculate change</button>
                            <button class="button button-primary" type="submit" name="action" value="checkout"<?= $cartLinesForPage === [] ? ' disabled' : '' ?>>Complete cash sale</button>
                        </div>
                    </form>
                </section>
            </section>
            <footer class="footer-note">Discount, cash received, and change are recorded with every sale.</footer>
        </main>
    </div>
<?php endif; ?>
</body>
</html>
