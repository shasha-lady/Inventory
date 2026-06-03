<?php
$current = basename($_SERVER['PHP_SELF']);
$role    = $_SESSION['role'] ?? 'staff';
$is_owner = ($role === 'owner');
?>

<div class="sidebar" id="sidebar">

    <!-- Toggle -->
    <button class="sidebar-toggle" onclick="toggleSidebar()" aria-label="Toggle sidebar">
        <i class="fas fa-bars"></i>
    </button>

    <!-- Logo -->
    <a href="dashboard.php" class="sidebar-logo">
        <span class="logo-emoji">🍔</span>
        <span class="logo-text">Yunik<span>Burger</span></span>
    </a>

    <div class="sidebar-divider"></div>

    <!-- Nav links -->
    <nav class="sidebar-menu">

        <a href="dashboard.php"
           class="sidebar-link <?= $current === 'dashboard.php' ? 'active' : '' ?>">
            <i class="fas fa-gauge-high"></i>
            <span class="link-label">Dashboard</span>
            <span class="tip">Dashboard</span>
        </a>

        <a href="inventory.php"
           class="sidebar-link <?= in_array($current, ['inventory.php','inventory_owner.php','inventory_staff.php']) ? 'active' : '' ?>">
            <i class="fas fa-boxes-stacked"></i>
            <span class="link-label">Inventory</span>
            <span class="tip">Inventory</span>
        </a>

        <?php if ($is_owner): ?>

        <a href="sales_history.php"
           class="sidebar-link <?= $current === 'sales_history.php' ? 'active' : '' ?>">
            <i class="fas fa-chart-line"></i>
            <span class="link-label">Sales History</span>
            <span class="tip">Sales History</span>
        </a>

        <a href="users.php"
           class="sidebar-link <?= $current === 'users.php' ? 'active' : '' ?>">
            <i class="fas fa-users"></i>
            <span class="link-label">Users</span>
            <span class="tip">Users</span>
        </a>

        <?php endif; ?>

    </nav>

    <!-- Bottom: user info + logout -->
    <div class="sidebar-bottom">
        <div class="user-row">
            <div class="user-avatar">
                <?= strtoupper(substr($_SESSION['fullname'] ?? 'U', 0, 1)) ?>
            </div>
            <div class="user-info-text">
                <div class="user-name"><?= htmlspecialchars($_SESSION['fullname'] ?? '') ?></div>
                <div class="user-role"><?= ucfirst($role) ?></div>
            </div>
        </div>

        <a href="logout.php" class="logout-link">
            <i class="fas fa-right-from-bracket"></i>
            <span class="link-label">Logout</span>
            <span class="tip">Logout</span>
        </a>
    </div>

</div>

<script>
function toggleSidebar() {
    const s = document.getElementById('sidebar');
    const m = document.querySelector('.main-content');
    s.classList.toggle('expanded');
    if (m) m.classList.toggle('pushed');
}
</script>