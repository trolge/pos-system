<aside class="sidebar">
    <a class="sidebar-title" href="index.php">POS SYSTEM</a>
    <nav class="sidebar-nav" aria-label="Main navigation">
        <a class="sidebar-link<?= $currentPage === 'pos' ? ' active' : '' ?>" href="index.php"<?= $currentPage === 'pos' ? ' aria-current="page"' : '' ?>>
            <span class="sidebar-index">01</span> Point of sale
        </a>
        <a class="sidebar-link<?= $currentPage === 'catalog' ? ' active' : '' ?>" href="catalog.php"<?= $currentPage === 'catalog' ? ' aria-current="page"' : '' ?>>
            <span class="sidebar-index">02</span> Store catalog
        </a>
        <a class="sidebar-link<?= $currentPage === 'history' ? ' active' : '' ?>" href="history.php"<?= $currentPage === 'history' ? ' aria-current="page"' : '' ?>>
            <span class="sidebar-index">03</span> Receipts &amp; history
        </a>
    </nav>
    <div class="sidebar-footer">
        <span class="owner-label">Signed in as <?= pageEscape($_SESSION['username'] ?? '') ?></span>
        <form action="index.php" method="post" class="sidebar-logout">
            <input type="hidden" name="csrf_token" value="<?= pageEscape(csrfToken()) ?>">
            <input type="hidden" name="action" value="logout">
            <button class="button button-light" type="submit">Sign out</button>
        </form>
    </div>
</aside>
