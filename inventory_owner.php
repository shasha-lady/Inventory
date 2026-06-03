<?php
include 'config.php';
if(!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

/* ── Role guard: staff cannot access owner inventory ── */
if(($_SESSION['role'] ?? 'staff') !== 'owner') {
    header("Location: inventory_staff.php");
    exit();
}

$success_message = '';
$error_message   = '';

/* ADD PRODUCT */
if(isset($_POST['add'])){
    $name  = trim($_POST['name']);
    $cat   = trim($_POST['category']);
    $price = floatval($_POST['price']);
    $stock = intval($_POST['stock']);

    if(empty($name) || empty($cat) || $stock < 0){
        $error_message = "Please fill all required fields with valid values.";
    } else {
        $ins = $conn->prepare("INSERT INTO products(name,category,price,stock) VALUES(:name,:cat,:price,:stock)");
        if($ins->execute([':name'=>$name,':cat'=>$cat,':price'=>$price,':stock'=>$stock])){
            $success_message = "Product added successfully!";
        } else {
            $error_message = "Error adding product.";
        }
    }
}

/* DELETE PRODUCT */
if(isset($_POST['delete'])){
    $del_id = intval($_POST['delete_id']);
    $del = $conn->prepare("DELETE FROM products WHERE id=:id");
    if($del->execute([':id'=>$del_id])){
        $success_message = "Product deleted successfully!";
    } else {
        $error_message = "Error deleting product.";
    }
}

/* EDIT PRODUCT */
if(isset($_POST['edit'])){
    $eid   = intval($_POST['edit_id']);
    $name  = trim($_POST['name']);
    $cat   = trim($_POST['category']);
    $price = floatval($_POST['price']);
    $stock = intval($_POST['stock']);

    if(empty($name) || empty($cat)){
        $error_message = "Name and category are required.";
    } else {
        $upd = $conn->prepare("UPDATE products SET name=:name,category=:cat,price=:price,stock=:stock WHERE id=:id");
        if($upd->execute([':name'=>$name,':cat'=>$cat,':price'=>$price,':stock'=>$stock,':id'=>$eid])){
            $success_message = "Product updated successfully!";
        } else {
            $error_message = "Error updating product.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Inventory — Yunik Burger</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include 'sidebar.php'; ?>

<!-- ── Add Success Popup ── -->
<?php if(isset($_POST['add']) && !empty($success_message)): ?>
<div class="center-alert-overlay show" id="successAlert">
    <div class="center-alert-box">
        <div class="alert-icon">✅</div>
        <div class="alert-title" style="color:#4caf7d;">Product Added!</div>
        <div class="alert-msg"><?= htmlspecialchars($success_message) ?></div>
        <button class="btn-ok" onclick="document.getElementById('successAlert').classList.remove('show')">OK</button>
    </div>
</div>
<?php endif; ?>

<!-- ── Edit Success Popup ── -->
<?php if(isset($_POST['edit']) && !empty($success_message)): ?>
<div class="center-alert-overlay show" id="successAlert">
    <div class="center-alert-box">
        <div class="alert-icon">✏️</div>
        <div class="alert-title" style="color:#4caf7d;">Product Updated!</div>
        <div class="alert-msg"><?= htmlspecialchars($success_message) ?></div>
        <button class="btn-ok" onclick="document.getElementById('successAlert').classList.remove('show')">OK</button>
    </div>
</div>
<?php endif; ?>

<!-- ── Delete Success Popup ── -->
<?php if(isset($_POST['delete']) && !empty($success_message)): ?>
<div class="center-alert-overlay show" id="deleteAlert">
    <div class="center-alert-box">
        <div class="alert-icon">🗑️</div>
        <div class="alert-title" style="color:#e05c5c;">Product Deleted!</div>
        <div class="alert-msg"><?= htmlspecialchars($success_message) ?></div>
        <button class="btn-ok" style="background:#e05c5c;" onclick="document.getElementById('deleteAlert').classList.remove('show')">OK</button>
    </div>
</div>
<?php endif; ?>

<!-- ── Error Popup ── -->
<?php if(!empty($error_message)): ?>
<div class="center-alert-overlay show" id="errorAlert">
    <div class="center-alert-box">
        <div class="alert-icon">❌</div>
        <div class="alert-title" style="color:#e05c5c;">Error</div>
        <div class="alert-msg"><?= htmlspecialchars($error_message) ?></div>
        <button class="btn-ok" style="background:#e05c5c;" onclick="document.getElementById('errorAlert').classList.remove('show')">OK</button>
    </div>
</div>
<?php endif; ?>

<!-- ── Confirm Delete Dialog ── -->
<div class="confirm-overlay" id="confirmDialog">
    <div class="confirm-box">
        <div class="confirm-icon">🗑️</div>
        <div class="confirm-title">Delete Product?</div>
        <div class="confirm-msg">
            <strong id="deleteProductName"></strong><br>
            <span>This action cannot be undone.</span>
        </div>
        <div class="confirm-buttons">
            <button class="btn-confirm-no"  onclick="closeDeleteConfirm()">Cancel</button>
            <button class="btn-confirm-yes" onclick="submitDelete()">Delete</button>
        </div>
    </div>
</div>

<!-- Hidden delete form -->
<form method="POST" id="deleteForm" style="display:none;">
    <input type="hidden" name="delete" value="1">
    <input type="hidden" name="delete_id" id="deleteProductId">
</form>

<!-- ── Add Product Modal ── -->
<div class="modal-overlay" id="addProductModal">
    <div class="modal-box">
        <div class="modal-head">
            <h4><i class="fas fa-plus"></i> Add New Product</h4>
            <button class="modal-close" onclick="closeAddModal()">✕</button>
        </div>
        <div class="modal-body">
            <form method="POST" id="addProductForm">
                <div class="mb-3">
                    <label class="form-label">Product Name</label>
                    <input type="text" class="form-control" name="name" placeholder="e.g. Burger w/ Bacon" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Category</label>
                    <select class="form-select" name="category" required>
                        <option value="">— Select category —</option>
                        <option value="Ingredients">🧂 Ingredients</option>
                        <option value="Packaging">📦 Packaging</option>
                    </select>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label">Price (₱)</label>
                        <input type="number" class="form-control" name="price" placeholder="0.00" step="0.01" min="0" value="0">
                    </div>
                    <div class="col-6">
                        <label class="form-label">Initial Stock</label>
                        <input type="number" class="form-control" name="stock" placeholder="0" min="0" required>
                    </div>
                </div>
                <button type="submit" name="add" class="btn-primary w-100" style="justify-content:center;border-radius:10px;padding:13px;">
                    <i class="fas fa-plus"></i> Add Product
                </button>
            </form>
        </div>
    </div>
</div>

<!-- ── Edit Product Modal ── -->
<div class="modal-overlay" id="editProductModal">
    <div class="modal-box">
        <div class="modal-head" style="background:linear-gradient(135deg,#2c3e50,#3d5166);">
            <h4><i class="fas fa-pen"></i> Edit Product</h4>
            <button class="modal-close" onclick="closeEditModal()">✕</button>
        </div>
        <div class="modal-body">
            <form method="POST" id="editProductForm">
                <input type="hidden" name="edit_id" id="editProductId">
                <div class="mb-3">
                    <label class="form-label">Product Name</label>
                    <input type="text" class="form-control" name="name" id="editName" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Category</label>
                    <select class="form-select" name="category" id="editCategory" required>
                        <option value="Ingredients">🧂 Ingredients</option>
                        <option value="Packaging">📦 Packaging</option>
                    </select>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label">Price (₱)</label>
                        <input type="number" class="form-control" name="price" id="editPrice" step="0.01" min="0">
                    </div>
                    <div class="col-6">
                        <label class="form-label">Stock</label>
                        <input type="number" class="form-control" name="stock" id="editStock" min="0">
                    </div>
                </div>
                <button type="submit" name="edit" class="btn-dark w-100" style="justify-content:center;border-radius:10px;padding:13px;">
                    <i class="fas fa-save"></i> Save Changes
                </button>
            </form>
        </div>
    </div>
</div>

<!-- ── Main Content ── -->
<div class="main-content">

    <div class="page-header">
        <div class="page-title"><i class="fas fa-boxes" style="color:var(--primary)"></i> Manage Inventory</div>
        <button class="btn-primary" onclick="openAddModal()">
            <i class="fas fa-plus"></i> Add Product
        </button>
    </div>

    <!-- Category filter tabs -->
    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:22px;" id="catTabs">
        <button class="cat-tab active" onclick="filterCat('all',this)">All</button>
        <button class="cat-tab" onclick="filterCat('Ingredients',this)">🧂 Ingredients</button>
        <button class="cat-tab" onclick="filterCat('Packaging',this)">📦 Packaging</button>
    </div>

    <style>
        .cat-tab {
            background: white; border: 2px solid var(--primary-border);
            border-radius: 50px; padding: 7px 16px;
            font-family: var(--font-body); font-size: 13px; font-weight: 700;
            color: var(--muted); cursor: pointer; transition: all .2s;
        }
        .cat-tab:hover, .cat-tab.active {
            background: var(--primary); border-color: var(--primary); color: white;
        }
    </style>

    <div class="table-card">
        <div class="table-card-header">
            <h5><i class="fas fa-list"></i> Product List</h5>
            <span style="font-size:13px;color:var(--muted);font-weight:700;" id="rowCount"></span>
        </div>
        <div class="table-responsive">
            <table class="yunik-table" id="productTable">
                <thead>
                    <tr>
                        <th>Product Name</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th style="text-align:center;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $res = $conn->query("SELECT * FROM products WHERE category IN ('Ingredients','Packaging') ORDER BY category, name");
                    $rows = $res->fetchAll(PDO::FETCH_ASSOC);
                    if(count($rows) > 0){
                        foreach($rows as $r){
                            $badge = $r['stock'] > 20 ? 'badge-stock-ok' : 'badge-stock-low';
                            $cat_escaped = htmlspecialchars($r['category']);
                            echo "<tr data-cat='{$cat_escaped}'>";
                            echo "<td><strong>" . htmlspecialchars($r['name']) . "</strong></td>";
                            echo "<td><span style='font-size:13px;color:var(--muted);font-weight:600;'>{$cat_escaped}</span></td>";
                            echo "<td class='price-col'>&#8369;" . number_format($r['price'],2) . "</td>";
                            echo "<td><span class='{$badge}'>{$r['stock']} units</span></td>";
                            $rid        = $r['id'];
                            $rprice     = $r['price'];
                            $rstock     = $r['stock'];
                            $rname_js   = addslashes($r['name']);
                            echo "<td style='text-align:center;'>
                                <div style='display:flex;gap:6px;justify-content:center;'>
                                    <button type='button' class='btn-outline' style='padding:5px 12px;font-size:12px;border-radius:8px;'
                                        onclick='openEditModal({$rid},\"{$rname_js}\",\"{$cat_escaped}\",{$rprice},{$rstock})'>
                                        <i class='fas fa-pen'></i> Edit
                                    </button>
                                    <button type='button' class='btn-danger'
                                        onclick='openDeleteConfirm({$rid},\"{$rname_js}\")'>
                                        <i class='fas fa-trash'></i> Delete
                                    </button>
                                </div>
                            </td>";
                            echo "</tr>";
                        }
                    } else {
                        echo "<tr><td colspan='5' class='text-center text-muted py-5'>No products found.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>

</div><!-- /main-content -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
/* ── Modals ── */
function openAddModal()  { document.getElementById('addProductModal').classList.add('show'); }
function closeAddModal() { document.getElementById('addProductModal').classList.remove('show'); }
document.getElementById('addProductModal').addEventListener('click', e => { if(e.target===document.getElementById('addProductModal')) closeAddModal(); });

function openEditModal(id, name, cat, price, stock){
    document.getElementById('editProductId').value  = id;
    document.getElementById('editName').value       = name;
    document.getElementById('editCategory').value   = cat;
    document.getElementById('editPrice').value      = price;
    document.getElementById('editStock').value      = stock;
    document.getElementById('editProductModal').classList.add('show');
}
function closeEditModal() { document.getElementById('editProductModal').classList.remove('show'); }
document.getElementById('editProductModal').addEventListener('click', e => { if(e.target===document.getElementById('editProductModal')) closeEditModal(); });

/* ── Delete ── */
let deleteProductId = null;
function openDeleteConfirm(id, name){
    deleteProductId = id;
    document.getElementById('deleteProductName').textContent = name;
    document.getElementById('deleteProductId').value = id;
    document.getElementById('confirmDialog').classList.add('show');
}
function closeDeleteConfirm(){ deleteProductId=null; document.getElementById('confirmDialog').classList.remove('show'); }
function submitDelete(){ if(deleteProductId!==null) document.getElementById('deleteForm').submit(); }
document.getElementById('confirmDialog').addEventListener('click', e => { if(e.target===document.getElementById('confirmDialog')) closeDeleteConfirm(); });

/* ── Category filter ── */
function filterCat(cat, btn){
    document.querySelectorAll('.cat-tab').forEach(b=>b.classList.remove('active'));
    btn.classList.add('active');
    const rows = document.querySelectorAll('#productTable tbody tr');
    let visible = 0;
    rows.forEach(row => {
        if(cat === 'all' || row.dataset.cat === cat){
            row.style.display = ''; visible++;
        } else {
            row.style.display = 'none';
        }
    });
    document.getElementById('rowCount').textContent = visible + ' item' + (visible !== 1 ? 's' : '');
}

// Init count
filterCat('all', document.querySelector('.cat-tab.active'));
</script>
</body>
</html>