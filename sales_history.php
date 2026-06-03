<?php
include 'config.php';
if(!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

$today = date('Y-m-d');

/* ── Single day filter ── */
$filter_date = isset($_GET['from']) && $_GET['from'] !== '' ? $_GET['from'] : $today;
$hist = $conn->prepare("
    SELECT s.id, s.quantity, s.total, p.name, p.price,
           COALESCE(s.created_at, 'N/A') as created_at
    FROM sales s JOIN products p ON s.product_id = p.id
    WHERE DATE(s.created_at) = :date
    ORDER BY s.id DESC
");
$hist->execute([':date' => $filter_date]);
$sales_history = $hist->fetchAll(PDO::FETCH_ASSOC);
$day_total = array_sum(array_column($sales_history, 'total'));
$day_count = count($sales_history);

/* ── Range filter ── */
$range_from  = isset($_GET['from']) && $_GET['from'] !== '' ? $_GET['from'] : '';
$range_to    = isset($_GET['to'])   && $_GET['to']   !== '' ? $_GET['to']   : '';
$range_total = 0;
$range_count = 0;
$range_days  = 0;

if (!empty($range_from) && !empty($range_to)) {
    $d1 = new DateTime($range_from);
    $d2 = new DateTime($range_to);
    $range_days = $d1->diff($d2)->days + 1;
    $rq = $conn->prepare("SELECT SUM(total) as total, COUNT(*) as cnt FROM sales WHERE DATE(created_at) BETWEEN :f AND :t");
    $rq->execute([':f' => $range_from, ':t' => $range_to]);
    $range_row   = $rq->fetch(PDO::FETCH_ASSOC);
    $range_total = $range_row['total'] ?? 0;
    $range_count = $range_row['cnt']   ?? 0;
}

$has_range = !empty($range_from) && !empty($range_to);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales History — Yunik Burger</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        .range-result-strip {
            display: flex;
            align-items: stretch;
            border: 2px solid var(--primary-border);
            border-radius: var(--radius-md);
            overflow: hidden;
            margin-bottom: 24px;
            box-shadow: var(--shadow-sm);
        }
        .rr-block {
            flex: 1;
            padding: 16px 22px;
            background: white;
            border-right: 1px solid var(--primary-border);
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        .rr-block:last-child { border-right: none; }
        .rr-block.highlight {
            background: linear-gradient(135deg, var(--primary-pale), #ffe8dc);
        }
        .rr-label {
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: .7px;
            color: var(--muted);
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .rr-label i { color: var(--primary); }
        .rr-value {
            font-family: var(--font-display);
            font-size: 26px;
            color: var(--dark);
            line-height: 1.1;
        }
        .rr-value.money { color: var(--primary); }
        .rr-sub { font-size: 12px; color: var(--muted); font-weight: 600; }

        .txn-filter-row {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .txn-filter-label {
            font-size: 12px;
            font-weight: 800;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: .5px;
            white-space: nowrap;
        }
        .range-arrow { color: var(--muted); font-weight: 800; font-size: 14px; }

        .btn-clear-range {
            background: #fee;
            color: var(--danger);
            border: 1.5px solid #fcc;
            border-radius: 8px;
            padding: 6px 12px;
            font-family: var(--font-body);
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: all .2s;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            text-decoration: none;
            white-space: nowrap;
        }
        .btn-clear-range:hover { background: #fdd; color: var(--danger); }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">

    <div class="page-title">
        <i class="fas fa-history" style="color:var(--primary)"></i> Sales History
    </div>

    <!-- ══ Day Summary Strip ══ -->
    <div class="today-strip" style="margin-bottom:24px;">
        <div class="ts-block">
            <div class="ts-label"><i class="fas fa-calendar-check"></i> Viewing Date</div>
            <div class="ts-value"><?= date('F d, Y', strtotime($filter_date)) ?></div>
        </div>
        <div class="ts-divider"></div>
        <div class="ts-block">
            <div class="ts-label">Transactions</div>
            <div class="ts-value"><?= $day_count ?></div>
        </div>
        <div class="ts-divider"></div>
        <div class="ts-block">
            <div class="ts-label">Revenue for the Day</div>
            <div class="ts-value">&#8369;<?= number_format($day_total, 2) ?></div>
        </div>
        <div class="ts-divider"></div>
        <?php if($has_range): ?>
        <!-- Range is active: show date label + range income -->
        <div class="ts-block">
            <div class="ts-label">
                <i class="fas fa-calendar-range"></i>
                <?= date('M d', strtotime($range_from)) ?> — <?= date('M d, Y', strtotime($range_to)) ?>
            </div>
            <div class="ts-value">&#8369;<?= number_format($range_total, 2) ?></div>
        </div>
        <?php else: ?>
        <!-- No range: show zero -->
        <div class="ts-block">
            <div class="ts-label"><i class="fas fa-calendar-range"></i> Range Income</div>
            <div class="ts-value">&#8369;0.00</div>
        </div>
        <?php endif; ?>
    </div>

    <!-- ══ Range Result Strip — only when active ══ -->
    <?php if($has_range): ?>
    <div class="range-result-strip">
        <div class="rr-block">
            <div class="rr-label"><i class="fas fa-calendar-range"></i> Date Range</div>
            <div class="rr-value" style="font-size:17px;margin-top:4px;">
                <?= date('M d, Y', strtotime($range_from)) ?>
                <span style="color:var(--muted);font-size:13px;"> — </span>
                <?= date('M d, Y', strtotime($range_to)) ?>
            </div>
            <div class="rr-sub"><?= $range_days ?> day<?= $range_days !== 1 ? 's' : '' ?></div>
        </div>
        <div class="rr-block highlight">
            <div class="rr-label"><i class="fas fa-peso-sign"></i> Total Income</div>
            <div class="rr-value money">&#8369;<?= number_format($range_total, 2) ?></div>
            <div class="rr-sub">for selected range</div>
        </div>
        <div class="rr-block">
            <div class="rr-label"><i class="fas fa-receipt"></i> Transactions</div>
            <div class="rr-value"><?= $range_count ?></div>
            <div class="rr-sub">total orders</div>
        </div>
        <?php if($range_count > 0): ?>
        <div class="rr-block">
            <div class="rr-label"><i class="fas fa-calculator"></i> Avg / Day</div>
            <div class="rr-value money">&#8369;<?= number_format($range_total / $range_days, 2) ?></div>
            <div class="rr-sub">per day average</div>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- ══ Transactions Table ══ -->
        <div class="table-card">
            <div class="table-card-header">
                <h5><i class="fas fa-receipt"></i> Transactions</h5>

                    <form method="GET" class="txn-filter-row">
            <span class="txn-filter-label">
                <i class="fas fa-calendar" style="color:var(--primary)"></i> Date:
            </span>

            <input type="date" class="date-input" name="from"
                value="<?= htmlspecialchars($range_from) ?>" max="<?= $today ?>">

            <span class="range-arrow">→</span>

            <input type="date" class="date-input" name="to"
                value="<?= htmlspecialchars($range_to) ?>" max="<?= $today ?>">

            <button type="submit" class="btn-primary"
                    style="padding:7px 18px;font-size:13px;box-shadow:none;">
                <i class="fas fa-search"></i> Go
            </button>

            <?php if($has_range): ?>
            <a href="sales_history.php" class="btn-clear-range">
                <i class="fas fa-times"></i> Clear
            </a>
            <?php endif; ?>
        </form>
        </div>

        <div class="table-responsive">
            <table class="yunik-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Product</th>
                        <th>Unit Price</th>
                        <th>Qty</th>
                        <th>Total</th>
                        <th>Time</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($sales_history) > 0): ?>
                        <?php foreach($sales_history as $i => $s): ?>
                        <tr>
                            <td class="text-muted"><?= $i + 1 ?></td>
                            <td><strong><?= htmlspecialchars($s['name']) ?></strong></td>
                            <td>&#8369;<?= number_format($s['price'], 2) ?></td>
                            <td><span class="badge-qty"><?= $s['quantity'] ?> units</span></td>
                            <td class="amount-col">&#8369;<?= number_format($s['total'], 2) ?></td>
                            <td class="date-col">
                                <?= $s['created_at'] !== 'N/A'
                                    ? date('h:i A', strtotime($s['created_at']))
                                    : 'N/A' ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <tr class="total-row">
                            <td colspan="4" class="text-end" style="font-weight:800;">Day Total:</td>
                            <td class="amount-col">&#8369;<?= number_format($day_total, 2) ?></td>
                            <td></td>
                        </tr>
                    <?php else: ?>
                        <tr>
                            <td colspan="6">
                                <div class="empty-state">
                                    <i class="fas fa-receipt"></i>
                                    <p>No transactions on <?= date('F d, Y', strtotime($filter_date)) ?></p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>