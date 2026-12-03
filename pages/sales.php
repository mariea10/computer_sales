<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';
app_require_roles(['admin', 'manager', 'staff']);

$user = $_SESSION['user'];
$pageTitle = 'Sales';
$pageHeading = 'Sales';
$pageBreadcrumb = 'Transactions';
$pageClass = 'sales-page';
$assetRoot = '../';
$activePage = 'pos';
$extraStyles = ['assets/css/dashboard.css', 'assets/css/sales.css'];
$pageScripts = ['../assets/js/sales.js'];
?>
<?php require __DIR__ . '/../includes/header.php'; ?>
            <div id="form-message" class="sales-logout-message" role="alert" aria-live="polite" hidden></div>

            <section class="sales-content">
                <div class="sales-heading">
                    <div>
                        <p class="eyebrow">TRANSACTIONS</p>
                        <h2>Point of sale</h2>
                        <p class="subheading">Record a sale using current product pricing and available stock.</p>
                    </div>
                </div>

                <div id="sales-message" class="sales-message" role="status" aria-live="polite" hidden></div>
                <div id="checkout-success" class="checkout-success" role="status" aria-live="polite" hidden></div>

                <div class="sales-layout">
                    <section class="sale-card" aria-labelledby="checkout-title" id="checkout-section">
                        <div class="sale-card-heading">
                            <div>
                                <p class="chart-kicker">NEW TRANSACTION</p>
                                <h3 id="checkout-title">Checkout</h3>
                            </div>
                            <span class="transaction-format">PC-YYYY-XXXXXX</span>
                        </div>
                        <form id="checkout-form" class="checkout-form">
                            <label for="sale-product">Product</label>
                            <select id="sale-product" name="product_id" required>
                                <option value="">Loading products...</option>
                            </select>

                            <div class="product-sale-info">
                                <div><span>Current unit price</span><strong id="sale-unit-price">—</strong></div>
                                <div><span>Available stock</span><strong id="sale-stock">—</strong></div>
                            </div>

                            <label for="sale-quantity">Quantity</label>
                            <input id="sale-quantity" name="quantity" type="number" min="1" max="2147483647" step="1" value="1" required>

                            <div class="sale-form-grid">
                                <div>
                                    <label for="sale-payment">Payment method</label>
                                    <select id="sale-payment" name="payment_method_id" required>
                                        <option value="">Loading...</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="sale-branch">Branch</label>
                                    <select id="sale-branch" name="branch_id" required>
                                        <option value="">Loading...</option>
                                    </select>
                                </div>
                            </div>
                            <label for="sale-salesperson">Salesperson</label>
                            <select id="sale-salesperson" name="salesperson_id" required>
                                <option value="">Select a branch first</option>
                            </select>

                            <div class="sale-total">
                                <span>Estimated total</span>
                                <strong id="sale-total">₱0.00</strong>
                            </div>
                            <p class="sale-note">The server verifies the database price and stock before saving. This estimate is not sent as the sale total.</p>
                            <button id="checkout-button" class="checkout-button" type="submit" disabled>Complete sale</button>
                        </form>
                    </section>

                    <section class="history-card" aria-labelledby="history-title" id="sales-history-section">
                        <div class="history-heading">
                            <div>
                                <p class="chart-kicker">RECENT ACTIVITY</p>
                                <h3 id="history-title">Sales history</h3>
                            </div>
                            <span id="history-count" class="history-count">Loading...</span>
                        </div>
                        <div class="history-filters">
                            <label class="history-search" for="history-search">
                                <span aria-hidden="true">⌕</span>
                                <input id="history-search" type="search" maxlength="40" placeholder="Transaction ID..." autocomplete="off">
                            </label>
                            <label><span>From</span><input id="history-from" type="date"></label>
                            <label><span>To</span><input id="history-to" type="date"></label>
                            <button id="clear-history-filters" class="clear-filters" type="button">Clear</button>
                        </div>
                        <div class="sales-table-scroll">
                            <table class="sales-table">
                                <thead>
                                    <tr>
                                        <th scope="col">Date / transaction</th>
                                        <th scope="col">Product</th>
                                        <th scope="col">Qty</th>
                                        <th scope="col">Unit price</th>
                                        <th scope="col">Total</th>
                                        <th scope="col">Payment</th>
                                        <th scope="col">Branch / salesperson</th>
                                        <th scope="col">Receipt</th>
                                    </tr>
                                </thead>
                                <tbody id="sales-table-body">
                                    <tr><td class="sales-table-state" colspan="8">Loading sales history...</td></tr>
                                </tbody>
                            </table>
                        </div>
                        <p class="history-note">Showing up to the 300 most recent matching transactions.</p>
                    </section>
                </div>
                <footer class="dashboard-footer">Sale totals and inventory changes are committed together.</footer>
            </section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
