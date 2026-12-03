<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';
app_require_roles(['admin', 'manager']);

$user = $_SESSION['user'];
$pageTitle = 'Products';
$pageHeading = 'Products';
$pageBreadcrumb = 'Inventory';
$pageClass = 'products-page';
$assetRoot = '../';
$activePage = 'products';
$extraStyles = ['assets/css/dashboard.css', 'assets/css/products.css'];
$pageScripts = ['../assets/js/products.js'];
?>
<?php require __DIR__ . '/../includes/header.php'; ?>
            <div id="form-message" class="logout-message" role="alert" aria-live="polite" hidden></div>

            <section class="products-content">
                <div class="products-heading">
                    <div>
                        <p class="eyebrow">INVENTORY</p>
                        <h2>Product catalogue</h2>
                        <p class="subheading">Manage products, stock levels, categories and brands.</p>
                    </div>
                    <button id="add-product-button" class="add-product-button" type="button"><span aria-hidden="true">+</span> Add product</button>
                </div>

                <div id="product-message" class="product-message" role="status" aria-live="polite" hidden></div>

                <div id="inventory-summary" class="inventory-summary">
                    <div><span class="summary-label">Products shown</span><strong id="product-count">—</strong></div>
                    <div class="low-stock-summary"><span class="low-stock-indicator" aria-hidden="true">!</span><span><strong id="low-stock-count">—</strong> low-stock items</span></div>
                </div>

                <section class="product-panel" aria-label="Product list">
                    <div class="product-toolbar">
                        <label class="search-field" for="product-search">
                            <span aria-hidden="true">⌕</span>
                            <input id="product-search" type="search" maxlength="100" placeholder="Search products..." autocomplete="off">
                        </label>
                        <div class="product-filters">
                            <label class="filter-label" for="category-filter">
                                <span class="visually-hidden">Filter by category</span>
                                <select id="category-filter"><option value="">All categories</option></select>
                            </label>
                            <label class="filter-label" for="brand-filter">
                                <span class="visually-hidden">Filter by brand</span>
                                <select id="brand-filter"><option value="">All brands</option></select>
                            </label>
                        </div>
                    </div>

                    <div class="table-scroll">
                        <table class="product-table">
                            <thead>
                                <tr>
                                    <th scope="col">ID</th>
                                    <th scope="col">Product</th>
                                    <th scope="col">Category</th>
                                    <th scope="col">Brand</th>
                                    <th scope="col">Unit price</th>
                                    <th scope="col">Stock quantity</th>
                                    <th scope="col">Status</th>
                                    <th scope="col"><span class="visually-hidden">Actions</span></th>
                                </tr>
                            </thead>
                            <tbody id="product-table-body">
                                <tr><td class="table-state" colspan="8">Loading products...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </section>
                <footer class="dashboard-footer">Product and stock figures are loaded from your database.</footer>
            </section>
    <dialog id="product-modal" class="product-modal" aria-labelledby="modal-title">
        <form id="product-form" class="product-form">
            <div class="modal-heading">
                <div>
                    <p class="chart-kicker">PRODUCT CATALOGUE</p>
                    <h2 id="modal-title">Add product</h2>
                </div>
                <button id="close-modal-button" class="modal-close" type="button" aria-label="Close dialog">×</button>
            </div>

            <label for="product-name">Product name</label>
            <input id="product-name" name="product_name" type="text" maxlength="180" required>

            <div class="form-grid">
                <div>
                    <label for="product-category">Category</label>
                    <select id="product-category" name="category_id" required><option value="">Select category</option></select>
                </div>
                <div>
                    <label for="product-brand">Brand</label>
                    <select id="product-brand" name="brand_id" required><option value="">Select brand</option></select>
                </div>
                <div>
                    <label for="unit-price">Unit price (PHP)</label>
                    <input id="unit-price" name="unit_price" type="number" min="0" max="9999999999.99" step="0.01" inputmode="decimal" required>
                </div>
                <div>
                    <label for="stock-quantity">Stock quantity</label>
                    <input id="stock-quantity" name="stock_quantity" type="number" min="0" max="2147483647" step="1" required>
                </div>
                <div>
                    <label for="reorder-level">Low-stock alert at</label>
                    <input id="reorder-level" name="reorder_level" type="number" min="0" max="2147483647" step="1" required>
                </div>
                <div>
                    <label for="product-status">Status</label>
                    <select id="product-status" name="is_active" required>
                        <option value="1">Active</option>
                        <option value="0">Inactive</option>
                    </select>
                </div>
            </div>

            <p id="modal-error" class="modal-error" role="alert" aria-live="polite" hidden></p>
            <div class="modal-actions">
                <button id="cancel-modal-button" class="modal-cancel" type="button">Cancel</button>
                <button id="save-product-button" class="add-product-button" type="submit">Save product</button>
            </div>
        </form>
    </dialog>
<?php require __DIR__ . '/../includes/footer.php'; ?>
