<?php
include 'config.php';
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

$role     = $_SESSION['role'] ?? 'staff';
$is_owner = ($role === 'owner');
$today    = date('Y-m-d');

$success_message = '';
$error_message   = '';

/* ═══ STAFF: multi-item sale ═══ */
if (!$is_owner && isset($_POST['sell'])) {
    $items = $_POST['items'] ?? [];
    $qtys  = $_POST['qtys']  ?? [];
    $recorded = 0; $errors = [];
    foreach ($items as $idx => $pid) {
        $pid = intval($pid); $qty = intval($qtys[$idx] ?? 0);
        if ($pid <= 0 || $qty <= 0) continue;
        $stmt = $conn->prepare("SELECT * FROM products WHERE id=:id");
        $stmt->execute([':id' => $pid]);
        $p = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($p && $p['stock'] >= $qty) {
            $total = $p['price'] * $qty;
            $ins = $conn->prepare("INSERT INTO sales(shift_id,product_id,quantity,total) VALUES(1,:pid,:qty,:total)");
            if ($ins->execute([':pid'=>$pid,':qty'=>$qty,':total'=>$total])) {
                $upd = $conn->prepare("UPDATE products SET stock=stock-:qty WHERE id=:id");
                $upd->execute([':qty'=>$qty,':id'=>$pid]);
                $recorded++;
            }
        } else { $errors[] = ($p['name'] ?? "#$pid") . " (only {$p['stock']} left)"; }
    }
    if ($recorded > 0)    $success_message = "$recorded sale(s) recorded successfully!";
    if (!empty($errors))  $error_message   = "Insufficient stock: " . implode(', ', $errors);
}

/* ═══ OWNER: single-item sale ═══ */
if ($is_owner && isset($_POST['sell'])) {
    $pid = intval($_POST['product_id']);
    $qty = intval($_POST['qty']);
    if ($qty > 0) {
        $stmt = $conn->prepare("SELECT * FROM products WHERE id=:id");
        $stmt->execute([':id' => $pid]);
        $p = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($p && $p['stock'] >= $qty) {
            $total = $p['price'] * $qty;
            $ins = $conn->prepare("INSERT INTO sales(shift_id,product_id,quantity,total) VALUES(1,:pid,:qty,:total)");
            if ($ins->execute([':pid'=>$pid,':qty'=>$qty,':total'=>$total])) {
                $upd = $conn->prepare("UPDATE products SET stock=stock-:qty WHERE id=:id");
                $upd->execute([':qty'=>$qty,':id'=>$pid]);
                $success_message = "Sale recorded successfully!";
            }
        } else { $error_message = "Insufficient stock. Available: " . ($p['stock'] ?? 0); }
    }
}

/* ═══ STATS ═══ */
$prod = $conn->query("SELECT COUNT(*) as total FROM products WHERE category NOT IN ('Ingredients','Packaging')")->fetch();

if ($is_owner) {
    $sales_total = $conn->query("SELECT SUM(total) as total FROM sales")->fetch();
    $sales_count = $conn->query("SELECT COUNT(*) as total FROM sales")->fetch();
    $tq = $conn->prepare("SELECT SUM(total) as total, COUNT(*) as cnt FROM sales WHERE DATE(created_at)=:d");
    $tq->execute([':d' => $today]);
    $today_row = $tq->fetch(PDO::FETCH_ASSOC);
} else {
    $tq = $conn->prepare("SELECT SUM(total) as total, COUNT(*) as cnt FROM sales WHERE DATE(created_at)=:d");
    $tq->execute([':d' => $today]);
    $today_row   = $tq->fetch(PDO::FETCH_ASSOC);
    $sales_total = ['total' => $today_row['total']];
    $sales_count = ['total' => $today_row['cnt']];
}

/* ═══ Menu products for dropdowns ═══ */
$menu_products = $conn->query("
    SELECT * FROM products
    WHERE category IN ('Best Sellers','Buy 1 Take 1','Solo Orders','Beverages','Add-Ons')
    AND stock > 0 ORDER BY category, name
")->fetchAll(PDO::FETCH_ASSOC);

/* ═══ Staff: today's transaction log ═══ */
$transactions = [];
if (!$is_owner) {
    $txn = $conn->prepare("
        SELECT s.quantity, s.total, p.name, s.created_at
        FROM sales s JOIN products p ON s.product_id = p.id
        WHERE DATE(s.created_at) = :d ORDER BY s.id DESC
    ");
    $txn->execute([':d' => $today]);
    $transactions = $txn->fetchAll(PDO::FETCH_ASSOC);
}

/* ═══ Owner: menu price list ═══ */
$menu_cats = ['Best Sellers'=>'🔥','Buy 1 Take 1'=>'🎁','Solo Orders'=>'🍔','Beverages'=>'🥤','Add-Ons'=>'➕'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — Yunik Burger</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include 'sidebar.php'; ?>

<!-- ── Success / Error Alerts ── -->
<?php if (!empty($success_message)): ?>
<div class="center-alert-overlay show" id="successAlert">
    <div class="center-alert-box">
        <div class="alert-icon">✅</div>
        <div class="alert-title" style="color:#4caf7d;">Success!</div>
        <div class="alert-msg"><?= htmlspecialchars($success_message) ?></div>
        <button class="btn-ok" onclick="document.getElementById('successAlert').classList.remove('show')">OK</button>
    </div>
</div>
<?php endif; ?>
<?php if (!empty($error_message)): ?>
<div class="center-alert-overlay show" id="errorAlert">
    <div class="center-alert-box">
        <div class="alert-icon">❌</div>
        <div class="alert-title" style="color:#e05c5c;">Error!</div>
        <div class="alert-msg"><?= htmlspecialchars($error_message) ?></div>
        <button class="btn-ok" style="background:#e05c5c;" onclick="document.getElementById('errorAlert').classList.remove('show')">OK</button>
    </div>
</div>
<?php endif; ?>

<!-- ── Custom Alert Modal (replaces browser alert) ── -->
<div class="modal-overlay" id="customAlertModal" style="z-index:99999;">
    <div class="modal-box" style="max-width:360px;">
        <div class="modal-head" id="customAlertHead">
            <h4 id="customAlertTitle"><i class="fas fa-exclamation-circle"></i> <span id="customAlertTitleText">Notice</span></h4>
            <button class="modal-close" onclick="closeCustomAlert()">✕</button>
        </div>
        <div class="modal-body" style="text-align:center;padding:30px 26px;">
            <div id="customAlertIcon" style="font-size:48px;margin-bottom:14px;">⚠️</div>
            <div id="customAlertMsg" style="font-size:15px;color:var(--muted);font-weight:600;margin-bottom:22px;line-height:1.6;"></div>
            <button class="btn-ok" id="customAlertBtn" onclick="closeCustomAlert()">OK</button>
        </div>
    </div>
</div>

<?php if ($is_owner): ?>
<!-- ═══ OWNER: New Sale Modal ═══ -->
<div class="modal-overlay" id="saleModal">
    <div class="modal-box">
        <div class="modal-head">
            <h4><i class="fas fa-cash-register"></i> New Sale</h4>
            <button class="modal-close" onclick="closeSaleModal()">✕</button>
        </div>
        <div class="modal-body">
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Select Product</label>
                    <select class="form-select" name="product_id" id="modal_product_id" required onchange="modalUpdatePrice()">
                        <option value="">— Choose a product —</option>
                        <?php
                        $cur = '';
                        foreach ($menu_products as $r) {
                            if ($r['category'] !== $cur) {
                                if ($cur !== '') echo '</optgroup>';
                                echo "<optgroup label='{$r['category']}'>";
                                $cur = $r['category'];
                            }
                            echo "<option value='{$r['id']}' data-price='{$r['price']}' data-stock='{$r['stock']}'>{$r['name']}</option>";
                        }
                        if ($cur !== '') echo '</optgroup>';
                        ?>
                    </select>
                </div>
                <div class="detail-row">
                    <div class="detail-pill">
                        <div class="dp-label">Price</div>
                        <div class="dp-value" id="modal-price">₱0.00</div>
                    </div>
                    <div class="detail-pill">
                        <div class="dp-label">Stock Available</div>
                        <div class="dp-value stock" id="modal-stock">0</div>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label">Quantity</label>
                    <input type="number" class="form-control" name="qty" min="1" placeholder="Enter quantity" required>
                </div>
                <button type="submit" name="sell" class="btn-primary w-100" style="justify-content:center;border-radius:10px;padding:13px;">
                    <i class="fas fa-plus-circle"></i> Record Sale
                </button>
            </form>
        </div>
    </div>
</div>

<?php else: ?>
<!-- ═══ STAFF: Add Item Modal ═══ -->
<div class="modal-overlay" id="addItemModal">
    <div class="modal-box">
        <div class="modal-head">
            <h4><i class="fas fa-plus-circle"></i> Add Item</h4>
            <button class="modal-close" onclick="closeAddItem()">✕</button>
        </div>
        <div class="modal-body">
            <div class="mb-3">
                <label class="form-label">Product</label>
                <select class="form-select" id="itemProduct" onchange="updateItemPrice()">
                    <option value="">— Choose a product —</option>
                    <?php
                    $cur = '';
                    foreach ($menu_products as $r) {
                        if ($r['category'] !== $cur) {
                            if ($cur !== '') echo '</optgroup>';
                            echo "<optgroup label='{$r['category']}'>";
                            $cur = $r['category'];
                        }
                        echo "<option value='{$r['id']}' data-price='{$r['price']}' data-stock='{$r['stock']}' data-name='" . htmlspecialchars($r['name']) . "'>{$r['name']}</option>";
                    }
                    if ($cur !== '') echo '</optgroup>';
                    ?>
                </select>
            </div>
            <div class="detail-row">
                <div class="detail-pill">
                    <div class="dp-label">Price</div>
                    <div class="dp-value" id="itemPrice">₱0.00</div>
                </div>
                <div class="detail-pill">
                    <div class="dp-label">Stock</div>
                    <div class="dp-value stock" id="itemStock">0</div>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">Quantity</label>
                <input type="number" class="form-control" id="itemQty" min="1" placeholder="Enter quantity">
            </div>
            <button class="btn-primary w-100" style="justify-content:center;border-radius:10px;padding:13px;" onclick="addItemToCart()">
                <i class="fas fa-cart-plus"></i> Add to Transaction
            </button>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- ── Main Content ── -->
<div class="main-content">

    <div class="page-title">📊 Dashboard</div>

    <!-- ── Stat Cards ── -->
    <div class="stat-cards-row" style="margin-bottom:24px;">
        <div class="stat-card">
            <div class="sc-label"><i class="fas fa-box"></i> <?= $is_owner ? 'Menu Items' : 'Total Products' ?></div>
            <div class="sc-value"><?= $prod['total'] ?></div>
            <div class="sc-icon"><i class="fas fa-cube"></i></div>
        </div>
        <div class="stat-card highlight">
            <div class="sc-label">
                <i class="fas fa-peso-sign"></i>
                <?= $is_owner ? 'Total Sales' : 'Today\'s Sales' ?>
            </div>
            <div class="sc-value">&#8369;<?= number_format($sales_total['total'] ?? 0, 2) ?></div>
            <div class="sc-icon"><i class="fas fa-money-bill-wave"></i></div>
        </div>
        <div class="stat-card">
            <div class="sc-label">
                <i class="fas fa-receipt"></i>
                <?= $is_owner ? 'Transactions' : 'Today\'s Transactions' ?>
            </div>
            <div class="sc-value"><?= $sales_count['total'] ?? 0 ?></div>
            <div class="sc-icon"><i class="fas fa-shopping-bag"></i></div>
        </div>
    </div>

    <?php if ($is_owner): ?>
    <!-- ═══════════════════════════
         OWNER VIEW
    ═══════════════════════════ -->

    <!-- Today strip -->
    <div class="today-strip" style="margin-bottom:24px;">
        <div class="ts-block">
            <div class="ts-label"><i class="fas fa-calendar-check"></i> Today</div>
            <div class="ts-value"><?= date('F d, Y') ?></div>
        </div>
        <div class="ts-divider"></div>
        <div class="ts-block">
            <div class="ts-label">Today's Transactions</div>
            <div class="ts-value"><?= $today_row['cnt'] ?? 0 ?></div>
        </div>
        <div class="ts-divider"></div>
        <div class="ts-block">
            <div class="ts-label">Today's Revenue</div>
            <div class="ts-value">&#8369;<?= number_format($today_row['total'] ?? 0, 2) ?></div>
        </div>
        <?php if (($today_row['cnt'] ?? 0) > 0): ?>
        <div class="ts-divider"></div>
        <div class="ts-block">
            <div class="ts-label">Avg per Transaction</div>
            <div class="ts-value">&#8369;<?= number_format(($today_row['total'] ?? 0) / $today_row['cnt'], 2) ?></div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Menu Price List -->
    <div class="table-card">
        <div class="table-card-header">
            <h5><i class="fas fa-burger"></i> Available Products</h5>
            <button class="btn-primary" onclick="openSaleModal()">
                <i class="fas fa-plus-circle"></i> New Sale
            </button>
        </div>
        <?php foreach ($menu_cats as $cat => $emoji):
            $mq = $conn->prepare("SELECT * FROM products WHERE category=:cat ORDER BY name");
            $mq->execute([':cat' => $cat]);
            $mrows = $mq->fetchAll(PDO::FETCH_ASSOC);
            if (count($mrows) === 0) continue;
        ?>
        <div style="padding:12px 22px 2px;font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.9px;color:var(--muted);">
            <?= $emoji ?> <?= $cat ?>
        </div>
        <div class="table-responsive">
            <table class="yunik-table">
                <thead><tr><th>Product</th><th>Price</th></tr></thead>
                <tbody>
                    <?php foreach ($mrows as $r): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($r['name']) ?></strong></td>
                        <td class="price-col">&#8369;<?= number_format($r['price'], 2) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endforeach; ?>
    </div>

    <?php else: ?>
    <!-- ═══════════════════════════
         STAFF VIEW
    ═══════════════════════════ -->
    <div class="row g-4">

        <!-- Cart Builder -->
        <div class="col-lg-5">
            <div class="table-card h-100">
                <div class="table-card-header">
                    <h5><i class="fas fa-cash-register"></i> New Transaction</h5>
                    <button class="btn-primary" style="padding:7px 16px;font-size:13px;" onclick="openAddItem()">
                        <i class="fas fa-plus"></i> Add Item
                    </button>
                </div>
                <form method="POST" id="saleForm">
                    <div style="padding:16px;">
                        <div id="cartEmpty" style="text-align:center;padding:32px 16px;color:var(--muted);">
                            <i class="fas fa-cart-shopping" style="font-size:36px;opacity:.3;display:block;margin-bottom:10px;"></i>
                            <p style="font-size:14px;font-weight:700;">No items yet.<br>Click <strong>+ Add Item</strong> to start.</p>
                        </div>
                        <div id="cartList" style="display:none;">
                            <table class="yunik-table">
                                <thead><tr><th>Product</th><th style="text-align:center;">Qty</th><th style="text-align:right;">Amount</th><th></th></tr></thead>
                                <tbody id="cartBody"></tbody>
                            </table>
                            <div id="cartInputs"></div>
                            <div style="border-top:2px solid var(--primary-border);margin-top:12px;padding-top:12px;display:flex;justify-content:space-between;align-items:center;">
                                <span style="font-weight:800;color:var(--muted);font-size:13px;text-transform:uppercase;letter-spacing:.6px;">Total</span>
                                <span style="font-family:var(--font-display);font-size:26px;color:var(--primary);" id="cartTotal">₱0.00</span>
                            </div>
                        </div>
                    </div>
                    <div style="padding:0 16px 20px;display:none;" id="saveBtnWrap">
                        <button type="submit" name="sell" class="btn-primary w-100"
                                style="justify-content:center;border-radius:50px;padding:14px;font-size:17px;">
                            <i class="fas fa-floppy-disk"></i> Save Transaction
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Today's Log -->
        <div class="col-lg-7">
            <div class="table-card">
                <div class="table-card-header">
                    <h5><i class="fas fa-receipt"></i> Today's Transactions</h5>
                    <span style="font-size:12px;color:var(--muted);font-weight:700;"><?= date('F d, Y') ?></span>
                </div>
                <div class="table-responsive">
                    <table class="yunik-table">
                        <thead>
                            <tr>
                                <th>Product Name</th>
                                <th style="text-align:center;">Qty</th>
                                <th style="text-align:right;padding-right:22px;">Amount</th>
                                <th>Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($transactions) > 0): ?>
                                <?php foreach ($transactions as $t): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($t['name']) ?></strong></td>
                                    <td style="text-align:center;"><span class="badge-qty"><?= $t['quantity'] ?></span></td>
                                    <td class="amount-col" style="text-align:right;padding-right:22px;">&#8369;<?= number_format($t['total'], 2) ?></td>
                                    <td class="date-col"><?= date('h:i A', strtotime($t['created_at'])) ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <tr class="total-row">
                                    <td colspan="2" style="text-align:right;font-weight:800;">Day Total:</td>
                                    <td class="amount-col" style="text-align:right;padding-right:22px;">
                                        &#8369;<?= number_format(array_sum(array_column($transactions,'total')), 2) ?>
                                    </td>
                                    <td></td>
                                </tr>
                            <?php else: ?>
                                <tr><td colspan="4">
                                    <div class="empty-state">
                                        <i class="fas fa-receipt"></i>
                                        <p>No transactions yet today.</p>
                                    </div>
                                </td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div><!-- /row -->
    <?php endif; ?>

</div><!-- /main-content -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>

/* ── Custom Alert (replaces browser alert) ── */
function showAlert(msg, type) {
    type = type || 'warning';
    var icons   = { warning: '⚠️', error: '❌', stock: '📦' };
    var colors  = { warning: 'var(--primary)', error: 'var(--danger)', stock: 'var(--warning)' };
    var titles  = { warning: 'Notice', error: 'Error', stock: 'Stock Warning' };
    var btnBg   = { warning: 'var(--primary)', error: 'var(--danger)', stock: 'var(--warning)' };

    document.getElementById('customAlertIcon').textContent        = icons[type]  || '⚠️';
    document.getElementById('customAlertMsg').textContent         = msg;
    document.getElementById('customAlertTitleText').textContent   = titles[type] || 'Notice';
    document.getElementById('customAlertHead').style.background   =
        'linear-gradient(135deg,' + (colors[type]||'var(--primary)') + ',' + (colors[type]||'var(--primary)') + 'aa)';
    document.getElementById('customAlertBtn').style.background    = btnBg[type]  || 'var(--primary)';
    document.getElementById('customAlertModal').classList.add('show');
}
function closeCustomAlert() {
    document.getElementById('customAlertModal').classList.remove('show');
}
document.getElementById('customAlertModal').addEventListener('click', function(e){
    if (e.target === this) closeCustomAlert();
});

<?php if ($is_owner): ?>
/* ── Owner Modal ── */
function openSaleModal()  { document.getElementById('saleModal').classList.add('show'); }
function closeSaleModal() { document.getElementById('saleModal').classList.remove('show'); }
document.getElementById('saleModal').addEventListener('click', function(e){ if(e.target===this) closeSaleModal(); });

function modalUpdatePrice() {
    var sel = document.getElementById('modal_product_id');
    var opt = sel.options[sel.selectedIndex];
    document.getElementById('modal-price').textContent = '₱' + (parseFloat(opt.dataset.price) || 0).toFixed(2);
    document.getElementById('modal-stock').textContent = opt.dataset.stock || '0';
}

<?php else: ?>
/* ── Staff Cart ── */
var cart = [];

function openAddItem()  { document.getElementById('addItemModal').classList.add('show'); }
function closeAddItem() {
    document.getElementById('addItemModal').classList.remove('show');
    document.getElementById('itemProduct').value = '';
    document.getElementById('itemQty').value     = '';
    document.getElementById('itemPrice').textContent = '₱0.00';
    document.getElementById('itemStock').textContent = '0';
}
document.getElementById('addItemModal').addEventListener('click', function(e){ if(e.target===this) closeAddItem(); });

function updateItemPrice() {
    var sel = document.getElementById('itemProduct');
    var opt = sel.options[sel.selectedIndex];
    document.getElementById('itemPrice').textContent = '₱' + (parseFloat(opt.dataset.price) || 0).toFixed(2);
    document.getElementById('itemStock').textContent = opt.dataset.stock || '0';
}

function addItemToCart() {
    var sel   = document.getElementById('itemProduct');
    var opt   = sel.options[sel.selectedIndex];
    var qty   = parseInt(document.getElementById('itemQty').value) || 0;
    var stock = parseInt(opt.dataset.stock) || 0;

    if (!opt.value || qty <= 0) {
        showAlert('Select a product and enter a valid quantity.', 'warning');
        return;
    }
    if (qty > stock) {
        showAlert('Not enough stock! Available: ' + stock, 'stock');
        return;
    }

    var existing = null;
    for (var i = 0; i < cart.length; i++) {
        if (cart[i].id == opt.value) { existing = cart[i]; break; }
    }

    if (existing) {
        if (existing.qty + qty > stock) {
            showAlert('Total exceeds available stock (' + stock + ').', 'stock');
            return;
        }
        existing.qty += qty;
    } else {
        cart.push({
            id:    opt.value,
            name:  opt.dataset.name,
            price: parseFloat(opt.dataset.price) || 0,
            qty:   qty,
            stock: stock
        });
    }
    renderCart();
    closeAddItem();
}

function removeFromCart(i) { cart.splice(i, 1); renderCart(); }

function renderCart() {
    var body    = document.getElementById('cartBody');
    var inputs  = document.getElementById('cartInputs');
    var empty   = document.getElementById('cartEmpty');
    var list    = document.getElementById('cartList');
    var saveBtn = document.getElementById('saveBtnWrap');
    var totalEl = document.getElementById('cartTotal');

    if (cart.length === 0) {
        empty.style.display = '';
        list.style.display  = 'none';
        saveBtn.style.display = 'none';
        return;
    }

    empty.style.display   = 'none';
    list.style.display    = '';
    saveBtn.style.display = '';

    var total = 0, rows = '', inps = '';

    for (var i = 0; i < cart.length; i++) {
        var item = cart[i];
        var amt  = item.price * item.qty;
        total   += amt;
        rows += '<tr>'
            + '<td><strong>' + item.name + '</strong></td>'
            + '<td style="text-align:center;"><span class="badge-qty">' + item.qty + '</span></td>'
            + '<td class="amount-col" style="text-align:right;padding-right:8px;">₱' + amt.toFixed(2) + '</td>'
            + '<td><button type="button" onclick="removeFromCart(' + i + ')" '
            + 'style="background:none;border:none;color:var(--danger);font-size:14px;cursor:pointer;padding:2px 6px;">'
            + '<i class="fas fa-times"></i></button></td>'
            + '</tr>';
        inps += '<input type="hidden" name="items[]" value="' + item.id + '">'
              + '<input type="hidden" name="qtys[]"  value="' + item.qty + '">';
    }

    body.innerHTML   = rows;
    inputs.innerHTML = inps;
    totalEl.textContent = '₱' + total.toFixed(2);
}
<?php endif; ?>
</script>
</body>
</html>