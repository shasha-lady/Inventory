<?php
include 'config.php';
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

/* ── Smart router — sends each role to the right inventory page ── */
if (($_SESSION['role'] ?? 'staff') === 'owner') {
    header("Location: inventory_owner.php");
} else {
    header("Location: inventory_staff.php");
}
exit();