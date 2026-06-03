<?php
include 'config.php';
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

$role = $_SESSION['role'] ?? 'staff';

if ($role === 'owner') {
    header("Location: inventory_owner.php");
    exit();
}

$success_message = '';
$error_message   = '';

/* ── Save inventory count ── */
if (isset($_POST['save_count'])) {
    $counts  = $_POST['counts'] ?? [];
    $saved   = 0;

    foreach ($counts as $product_id => $qty) {
        $product_id = intval($product_id);
        $qty        = intval($qty);
        if ($qty < 0) continue;

        $ins = $conn->prepare("
            INSERT INTO closing_counts(shift_id, product_id, quantity)
            VALUES(1, :pid, :qty)
        ");
        if ($ins->execute([':pid' => $product_id, ':qty' => $qty])) {
            $saved++;
        }
    }

    if ($saved > 0) {
        $success_message = "Inventory count saved successfully!";
    } else {
        $error_message = "Nothing was saved. Please try again.";
    }
}

/* ── Get all inventory items ── */
$inv_products = $conn->query("
    SELECT * FROM products
    WHERE category IN ('Ingredients','Packaging')
    ORDER BY category, name
")->fetchAll(PDO::FETCH_ASSOC);

/* ── Get all available dates for the date picker ── */
$available_dates = $conn->query("
    SELECT DISTINCT DATE(created_at) as count_date
    FROM closing_counts
    ORDER BY count_date DESC
")->fetchAll(PDO::FETCH_ASSOC);

/* ── Get last shift counts (default: latest) ── */
$last_counts = $conn->query("
    SELECT cc.product_id, cc.quantity, cc.created_at, p.name
    FROM closing_counts cc
    JOIN products p ON cc.product_id = p.id
    WHERE cc.id IN (
        SELECT MAX(id) FROM closing_counts GROUP BY product_id
    )
    ORDER BY p.name
")->fetchAll(PDO::FETCH_ASSOC);

$last_shift_date = count($last_counts) > 0 ? $last_counts[0]['created_at'] : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory — Yunik Burger</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        .inv-card {
            background: white;
            border: 2px solid var(--primary-border);
            border-radius: var(--radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
        }
        .inv-card-header {
            padding: 18px 26px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 2px solid var(--primary-border);
            background: var(--primary-pale);
        }
        .inv-card-header h4 {
            font-family: var(--font-display);
            font-size: 26px;
            color: var(--dark);
            margin: 0;
        }
        .btn-last-count {
            background: var(--primary);
            color: white;
            border: 2.5px solid var(--dark);
            border-radius: 14px;
            padding: 9px 20px;
            font-family: var(--font-body);
            font-size: 13px;
            font-weight: 800;
            cursor: pointer;
            transition: all .2s;
            display: flex;
            align-items: center;
            gap: 7px;
            box-shadow: 3px 3px 0 var(--dark);
        }
        .btn-last-count:hover {
            transform: translate(-2px, -2px);
            box-shadow: 5px 5px 0 var(--dark);
        }
        .btn-last-count:active {
            transform: translate(1px, 1px);
            box-shadow: 1px 1px 0 var(--dark);
        }
        .count-table { width: 100%; border-collapse: collapse; }
        .count-table thead th {
            background: #fdf0ea;
            font-size: 11px; font-weight: 800;
            text-transform: uppercase; letter-spacing: .8px;
            color: var(--muted); padding: 13px 26px;
            border-bottom: 2px solid var(--primary-border);
        }
        .count-table tbody td {
            padding: 11px 26px;
            border-bottom: 1px solid #f5ede8;
            font-size: 14px; vertical-align: middle;
        }
        .count-table tbody tr:last-child td { border-bottom: none; }
        .count-table tbody tr:hover td { background: #fff8f4; }
        .count-input {
            width: 100px;
            border: 2px solid var(--primary-border);
            border-radius: 10px;
            padding: 7px 12px;
            font-family: var(--font-body);
            font-size: 14px;
            font-weight: 700;
            text-align: center;
            color: var(--dark);
            background: var(--primary-pale);
            transition: border-color .2s, box-shadow .2s;
        }
        .count-input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(240,123,84,.15);
            outline: none;
            background: white;
        }
        .cat-divider td {
            background: linear-gradient(90deg, var(--primary-pale), white);
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--primary);
            padding: 8px 26px;
            border-bottom: 1px solid var(--primary-border);
        }
        .save-strip {
            padding: 20px 26px;
            border-top: 2px solid var(--primary-border);
            display: flex;
            justify-content: center;
            background: var(--primary-pale);
        }
        .btn-save-count {
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 50px;
            padding: 14px 60px;
            font-family: var(--font-body);
            font-size: 17px;
            font-weight: 800;
            cursor: pointer;
            transition: all .25s;
            display: flex;
            align-items: center;
            gap: 9px;
            box-shadow: 0 6px 20px rgba(240,123,84,.35);
        }
        .btn-save-count:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 10px 28px rgba(240,123,84,.45);
        }

        /* ── Last Shift Popup — BIGGER ── */
        .last-shift-overlay {
            display: none;
            position: fixed; inset: 0;
            background: rgba(30,20,15,.5);
            z-index: 9000;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(3px);
        }
        .last-shift-overlay.show { display: flex; }

        .last-shift-popup {
            background: white;
            border-radius: var(--radius-lg);
            width: 92vw;
            max-width: 900px;
            height: 82vh;
            display: flex;
            flex-direction: column;
            box-shadow: var(--shadow-lg);
            border: 2px solid var(--primary-border);
            animation: popIn .3s cubic-bezier(.34,1.56,.64,1);
            overflow: hidden;
        }

        /* Header */
        .ls-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 18px 26px;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            flex-shrink: 0;
            flex-wrap: wrap;
            gap: 12px;
        }
        .ls-head-left h5 {
            font-family: var(--font-display);
            font-size: 22px;
            color: white;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 9px;
        }
        .ls-head-left small {
            color: rgba(255,255,255,.8);
            font-size: 12px;
            font-weight: 600;
            margin-top: 3px;
            display: block;
        }
        .ls-head-right {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .ls-close {
            background: rgba(255,255,255,.25);
            border: none; color: white;
            border-radius: 50%;
            width: 36px; height: 36px;
            font-size: 18px; cursor: pointer;
            display: flex; align-items: center; justify-content: center;
            transition: background .2s;
            flex-shrink: 0;
        }
        .ls-close:hover { background: rgba(255,255,255,.45); }

        /* Date filter bar */
        .ls-date-bar {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 26px;
            border-bottom: 2px solid var(--primary-border);
            background: var(--primary-pale);
            flex-shrink: 0;
            flex-wrap: wrap;
        }
        .ls-date-bar label {
            font-size: 13px;
            font-weight: 800;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: .5px;
            white-space: nowrap;
        }
        .ls-date-select {
            border: 2px solid var(--primary-border);
            border-radius: 10px;
            padding: 8px 14px;
            font-family: var(--font-body);
            font-size: 14px;
            font-weight: 600;
            color: var(--dark);
            background: white;
            cursor: pointer;
            outline: none;
            transition: border-color .2s;
            flex: 1;
            min-width: 180px;
        }
        .ls-date-select:focus { border-color: var(--primary); }

        .btn-load-date {
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 10px;
            padding: 9px 22px;
            font-family: var(--font-body);
            font-size: 13px;
            font-weight: 800;
            cursor: pointer;
            transition: background .2s, transform .2s;
            display: flex;
            align-items: center;
            gap: 7px;
            white-space: nowrap;
        }
        .btn-load-date:hover {
            background: var(--primary-dark);
            transform: translateY(-1px);
        }

        /* Stats bar */
        .ls-stats-bar {
            display: flex;
            gap: 16px;
            padding: 12px 26px;
            border-bottom: 1px solid var(--primary-border);
            background: white;
            flex-shrink: 0;
        }
        .ls-stat {
            background: var(--primary-pale);
            border: 1.5px solid var(--primary-border);
            border-radius: 10px;
            padding: 8px 18px;
            font-size: 13px;
            font-weight: 700;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 7px;
        }
        .ls-stat span { color: var(--primary); font-weight: 800; }

        /* Body / grid */
        .ls-body {
            overflow-y: auto;
            flex: 1;
            padding: 18px 20px;
        }
        .ls-cols {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
        }
        .ls-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 11px 16px;
            border-radius: 12px;
            background: var(--primary-pale);
            border-left: 4px solid var(--primary);
            transition: transform .15s, box-shadow .15s;
        }
        .ls-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(240,123,84,.15);
        }
        .ls-item-name {
            font-size: 13px;
            font-weight: 700;
            color: var(--dark);
            line-height: 1.3;
        }
        .ls-item-qty {
            background: var(--primary);
            color: white;
            border-radius: 20px;
            padding: 3px 13px;
            font-size: 13px;
            font-weight: 800;
            flex-shrink: 0;
            margin-left: 8px;
        }
        .ls-empty {
            text-align: center;
            padding: 60px;
            color: var(--muted);
        }
        .ls-empty i { font-size: 48px; opacity: .3; display: block; margin-bottom: 14px; }
        .ls-empty p { font-weight: 700; font-size: 15px; }

        /* Loading state */
        .ls-loading {
            text-align: center;
            padding: 60px;
            color: var(--muted);
        }
        .ls-loading i { font-size: 36px; color: var(--primary); display: block; margin-bottom: 12px; }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<!-- ── Success Alert ── -->
<?php if (!empty($success_message)): ?>
<div class="center-alert-overlay show" id="successAlert">
    <div class="center-alert-box">
        <div class="alert-icon">✅</div>
        <div class="alert-title" style="color:#4caf7d;">Saved!</div>
        <div class="alert-msg"><?= htmlspecialchars($success_message) ?></div>
        <button class="btn-ok" onclick="document.getElementById('successAlert').classList.remove('show')">OK</button>
    </div>
</div>
<?php endif; ?>

<!-- ── Error Alert ── -->
<?php if (!empty($error_message)): ?>
<div class="center-alert-overlay show" id="errorAlert">
    <div class="center-alert-box">
        <div class="alert-icon">❌</div>
        <div class="alert-title" style="color:#e05c5c;">Error</div>
        <div class="alert-msg"><?= htmlspecialchars($error_message) ?></div>
        <button class="btn-ok" style="background:#e05c5c;" onclick="document.getElementById('errorAlert').classList.remove('show')">OK</button>
    </div>
</div>
<?php endif; ?>

<!-- ── Last Shift Count Popup ── -->
<div class="last-shift-overlay" id="lastShiftOverlay">
    <div class="last-shift-popup">

        <!-- Header -->
        <div class="ls-head">
            <div class="ls-head-left">
                <h5><i class="fas fa-history"></i> Shift Inventory Counts</h5>
                <small id="lsShiftDate">
                    <?php if ($last_shift_date): ?>
                        <?= date('F d, Y — h:i A', strtotime($last_shift_date)) ?>
                    <?php else: ?>
                        No previous data found
                    <?php endif; ?>
                </small>
            </div>
            <div class="ls-head-right">
                <button class="ls-close" onclick="closeLastShift()">✕</button>
            </div>
        </div>

        <!-- Date Filter Bar -->
        <div class="ls-date-bar">
            <label><i class="fas fa-calendar-days"></i> View by Date:</label>
            <select class="ls-date-select" id="lsDateSelect">
                <option value="">— Latest Count —</option>
                <?php foreach ($available_dates as $d): ?>
                    <option value="<?= $d['count_date'] ?>">
                        <?= date('F d, Y', strtotime($d['count_date'])) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button class="btn-load-date" onclick="loadDateCount()">
                <i class="fas fa-search"></i> View
            </button>
        </div>

        <!-- Stats Bar -->
        <div class="ls-stats-bar" id="lsStatsBar">
            <div class="ls-stat">
                <i class="fas fa-boxes-stacked" style="color:var(--primary);"></i>
                Items Recorded: <span id="lsItemCount">
                    <?= count($last_counts) ?>
                </span>
            </div>
            <div class="ls-stat">
                <i class="fas fa-calculator" style="color:var(--primary);"></i>
                Total Units: <span id="lsTotalUnits">
                    <?= array_sum(array_column($last_counts, 'quantity')) ?>
                </span>
            </div>
        </div>

        <!-- Body -->
        <div class="ls-body" id="lsBody">
            <?php if (count($last_counts) > 0): ?>
            <div class="ls-cols" id="lsGrid">
                <?php foreach ($last_counts as $lc): ?>
                <div class="ls-item">
                    <span class="ls-item-name"><?= htmlspecialchars($lc['name']) ?></span>
                    <span class="ls-item-qty"><?= $lc['quantity'] ?></span>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="ls-empty">
                <i class="fas fa-inbox"></i>
                <p>No previous shift counts recorded yet.</p>
            </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<!-- ── Main Content ── -->
<div class="main-content">

    <div class="page-title">
        <i class="fas fa-boxes-stacked" style="color:var(--primary)"></i>
        Manage Inventory
    </div>

    <form method="POST" id="countForm">
        <div class="inv-card">

            <!-- Header -->
            <div class="inv-card-header">
                <h4><i class="fas fa-clipboard-list" style="color:var(--primary);font-size:22px;"></i> Record Inventory</h4>
                <button type="button" class="btn-last-count" onclick="openLastShift()">
                    <i class="fas fa-history"></i> Last Shift Count
                </button>
            </div>

            <!-- Count Table -->
            <div class="table-responsive">
                <table class="count-table">
                    <thead>
                        <tr>
                            <th>Product Name</th>
                            <th style="text-align:right;padding-right:26px;">Count</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $cur_cat = '';
                        foreach ($inv_products as $p):
                            if ($p['category'] !== $cur_cat):
                                $cur_cat = $p['category'];
                        ?>
                        <tr class="cat-divider">
                            <td colspan="2">
                                <?= $cur_cat === 'Ingredients' ? '🧂' : '📦' ?>
                                <?= htmlspecialchars($cur_cat) ?>
                            </td>
                        </tr>
                        <?php endif; ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($p['name']) ?></strong></td>
                            <td style="text-align:right;padding-right:26px;">
                                <input
                                    type="number"
                                    class="count-input"
                                    name="counts[<?= $p['id'] ?>]"
                                    value="0"
                                    min="0"
                                    placeholder="0"
                                >
                            </td>
                        </tr>
                        <?php endforeach; ?>

                        <?php if (count($inv_products) === 0): ?>
                        <tr>
                            <td colspan="2" style="text-align:center;padding:40px;color:var(--muted);">
                                No inventory items found.
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Save Button -->
            <div class="save-strip">
                <button type="submit" name="save_count" class="btn-save-count">
                    <i class="fas fa-floppy-disk"></i> Save
                </button>
            </div>

        </div>
    </form>

</div><!-- /main-content -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function openLastShift() {
    document.getElementById('lastShiftOverlay').classList.add('show');
}
function closeLastShift() {
    document.getElementById('lastShiftOverlay').classList.remove('show');
}
document.getElementById('lastShiftOverlay').addEventListener('click', function(e) {
    if (e.target === this) closeLastShift();
});

function loadDateCount() {
    var date   = document.getElementById('lsDateSelect').value;
    var body   = document.getElementById('lsBody');
    var dateEl = document.getElementById('lsShiftDate');

    /* Show loading */
    body.innerHTML = '<div class="ls-loading"><i class="fas fa-spinner fa-spin"></i><p style="font-weight:700;">Loading...</p></div>';

    var url = date
        ? 'get_shift_counts.php?date=' + encodeURIComponent(date)
        : 'get_shift_counts.php';

    fetch(url)
        .then(function(r){ return r.json(); })
        .then(function(data) {
            /* Update date label */
            if (data.date_label) {
                dateEl.textContent = data.date_label;
            }

            /* Update stats */
            document.getElementById('lsItemCount').textContent  = data.item_count  || 0;
            document.getElementById('lsTotalUnits').textContent = data.total_units || 0;

            /* Render grid */
            if (!data.items || data.items.length === 0) {
                body.innerHTML = '<div class="ls-empty"><i class="fas fa-inbox"></i><p>No counts recorded for this date.</p></div>';
                return;
            }

            var html = '<div class="ls-cols">';
            data.items.forEach(function(item) {
                html += '<div class="ls-item">'
                      + '<span class="ls-item-name">' + item.name + '</span>'
                      + '<span class="ls-item-qty">'  + item.quantity + '</span>'
                      + '</div>';
            });
            html += '</div>';
            body.innerHTML = html;
        })
        .catch(function() {
            body.innerHTML = '<div class="ls-empty"><i class="fas fa-triangle-exclamation"></i><p>Failed to load data. Please try again.</p></div>';
        });
}
</script>
</body>
</html>