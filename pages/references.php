<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';
app_require_roles(['admin']);

$user = $_SESSION['user'];
$referenceEntity = $_GET['entity'] ?? 'categories';
if (!is_string($referenceEntity) || !in_array($referenceEntity, ['categories', 'brands', 'branches', 'salespersons', 'payment_methods'], true)) {
    $referenceEntity = 'categories';
}
$pageTitle = 'Reference Management';
$pageHeading = 'Reference data';
$pageBreadcrumb = 'Management';
$pageClass = 'references-page';
$assetRoot = '../';
$activePage = $referenceEntity;
$extraStyles = ['assets/css/dashboard.css', 'assets/css/references.css'];
$pageScripts = ['../assets/js/references.js'];
?>
<?php require __DIR__ . '/../includes/header.php'; ?>
            <div id="form-message" class="reference-logout-message" role="alert" aria-live="polite" hidden></div>

            <section class="references-content">
                <div class="references-heading">
                    <div>
                        <p class="eyebrow">SYSTEM CONFIGURATION</p>
                        <h2>Reference management</h2>
                        <p class="subheading">Manage the categories and records used across sales and inventory.</p>
                    </div>
                    <button id="add-reference-button" class="add-reference-button" type="button"><span aria-hidden="true">+</span> Add record</button>
                </div>

                <div id="reference-message" class="reference-message" role="status" aria-live="polite" hidden></div>

                <div class="reference-card">
                    <div class="reference-tabs" role="tablist" aria-label="Reference types">
                        <button class="reference-tab<?= $referenceEntity === 'categories' ? ' is-active' : '' ?>" type="button" role="tab" aria-selected="<?= $referenceEntity === 'categories' ? 'true' : 'false' ?>" data-entity="categories">Categories</button>
                        <button class="reference-tab<?= $referenceEntity === 'brands' ? ' is-active' : '' ?>" type="button" role="tab" aria-selected="<?= $referenceEntity === 'brands' ? 'true' : 'false' ?>" data-entity="brands">Brands</button>
                        <button class="reference-tab<?= $referenceEntity === 'branches' ? ' is-active' : '' ?>" type="button" role="tab" aria-selected="<?= $referenceEntity === 'branches' ? 'true' : 'false' ?>" data-entity="branches">Branches</button>
                        <button class="reference-tab<?= $referenceEntity === 'salespersons' ? ' is-active' : '' ?>" type="button" role="tab" aria-selected="<?= $referenceEntity === 'salespersons' ? 'true' : 'false' ?>" data-entity="salespersons">Salespersons</button>
                        <button class="reference-tab<?= $referenceEntity === 'payment_methods' ? ' is-active' : '' ?>" type="button" role="tab" aria-selected="<?= $referenceEntity === 'payment_methods' ? 'true' : 'false' ?>" data-entity="payment_methods">Payment methods</button>
                    </div>

                    <div class="reference-toolbar">
                        <label class="reference-search" for="reference-search">
                            <span aria-hidden="true">⌕</span>
                            <input id="reference-search" type="search" maxlength="100" placeholder="Search records..." autocomplete="off">
                        </label>
                        <p id="record-count" class="record-count" aria-live="polite">Loading records...</p>
                    </div>

                    <div class="reference-table-scroll">
                        <table class="reference-table">
                            <thead><tr id="reference-table-head"></tr></thead>
                            <tbody id="reference-table-body">
                                <tr><td class="reference-state">Loading records...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <footer class="dashboard-footer">Records in use are protected from deletion.</footer>
            </section>
    <dialog id="reference-modal" class="reference-modal" aria-labelledby="modal-title">
        <form id="reference-form" class="reference-form">
            <div class="reference-modal-heading">
                <div><p class="chart-kicker">SYSTEM CONFIGURATION</p><h2 id="modal-title">Add record</h2></div>
                <button id="close-modal-button" class="reference-close" type="button" aria-label="Close dialog">×</button>
            </div>
            <div id="reference-fields" class="reference-fields"></div>
            <p id="modal-error" class="reference-modal-error" role="alert" aria-live="polite" hidden></p>
            <div class="reference-modal-actions">
                <button id="cancel-modal-button" class="reference-cancel" type="button">Cancel</button>
                <button id="save-reference-button" class="add-reference-button" type="submit">Save record</button>
            </div>
        </form>
    </dialog>
<?php require __DIR__ . '/../includes/footer.php'; ?>
