<?php
include 'config.php';
if(!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

$role = $_SESSION['role'];
$success_message = '';
$error_message   = '';

/* ADD USER */
if(isset($_POST['add']) && $role == 'owner'){
    $fullname = trim($_POST['fullname']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $urole    = $_POST['role'];

    if(empty($fullname) || empty($username) || empty($password)){
        $error_message = "All fields are required.";
    } else {
        $check = $conn->prepare("SELECT * FROM users WHERE username = :u");
        $check->execute([':u' => $username]);
        if($check->rowCount() > 0){
            $error_message = "Username already exists. Please choose another.";
        } else {
            $ins = $conn->prepare("INSERT INTO users(fullname,username,password,role) VALUES(:f,:u,:p,:r)");
            if($ins->execute([':f'=>$fullname,':u'=>$username,':p'=>md5($password),':r'=>$urole])){
                $success_message = "User added successfully!";
            } else {
                $error_message = "Error adding user.";
            }
        }
    }
}

/* DELETE USER */
if(isset($_POST['delete']) && $role == 'owner'){
    $del_id = intval($_POST['delete_id']);
    if($del_id != $_SESSION['user_id']){
        $del = $conn->prepare("DELETE FROM users WHERE id=:id");
        if($del->execute([':id'=>$del_id])){
            $success_message = "User deleted successfully!";
        }
    } else {
        $error_message = "You cannot delete your own account.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users — Yunik Burger</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php if(!empty($success_message)): ?>
<div class="center-alert-overlay show" id="successAlert">
    <div class="center-alert-box">
        <div class="alert-icon">✅</div>
        <div class="alert-title" style="color:#4caf7d;">Success!</div>
        <div class="alert-msg"><?= htmlspecialchars($success_message) ?></div>
        <button class="btn-ok" onclick="document.getElementById('successAlert').classList.remove('show')">OK</button>
    </div>
</div>
<?php endif; ?>

<?php if(!empty($error_message)): ?>
<div class="center-alert-overlay show" id="errorAlert">
    <div class="center-alert-box">
        <div class="alert-icon">❌</div>
        <div class="alert-title" style="color:#e05c5c;">Error!</div>
        <div class="alert-msg"><?= htmlspecialchars($error_message) ?></div>
        <button class="btn-ok" style="background:#e05c5c;" onclick="document.getElementById('errorAlert').classList.remove('show')">OK</button>
    </div>
</div>
<?php endif; ?>

<!-- Confirm delete dialog -->
<div class="confirm-overlay" id="confirmDialog">
    <div class="confirm-box">
        <div class="confirm-icon">👤</div>
        <div class="confirm-title">Remove User?</div>
        <div class="confirm-msg">
            <strong id="deleteUserName"></strong><br>
            <span>This cannot be undone.</span>
        </div>
        <div class="confirm-buttons">
            <button class="btn-confirm-no"  onclick="closeDeleteConfirm()">Cancel</button>
            <button class="btn-confirm-yes" onclick="submitDelete()">Delete</button>
        </div>
    </div>
</div>
<form method="POST" id="deleteForm" style="display:none;">
    <input type="hidden" name="delete" value="1">
    <input type="hidden" name="delete_id" id="deleteUserId">
</form>

<!-- ── Add User Modal ── -->
<?php if($role == 'owner'): ?>
<div class="modal-overlay" id="addUserModal">
    <div class="modal-box">
        <div class="modal-head">
            <h4><i class="fas fa-user-plus"></i> Add New User</h4>
            <button class="modal-close" onclick="closeAddModal()">✕</button>
        </div>
        <div class="modal-body">
            <form method="POST">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Full Name</label>
                        <input type="text" class="form-control" name="fullname" placeholder="Enter full name" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Username</label>
                        <input type="text" class="form-control" name="username" placeholder="Enter username" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Password</label>
                        <input type="password" class="form-control" name="password" placeholder="Enter password" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Role</label>
                        <select class="form-select" name="role" required>
                            <option value="staff">Staff</option>
                            <option value="owner">Owner</option>
                        </select>
                    </div>
                    <div class="col-12" style="margin-top:8px;">
                        <button type="submit" name="add" class="btn-primary w-100" style="justify-content:center;border-radius:10px;padding:13px;">
                            <i class="fas fa-plus"></i> Add User
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include 'sidebar.php'; ?>

<div class="main-content">

    <div class="users-toolbar">
        <div class="page-title" style="margin-bottom:0;"><i class="fas fa-users" style="color:var(--primary)"></i> Users</div>
        <?php if($role == 'owner'): ?>
        <button class="btn-primary" onclick="openAddModal()">
            <i class="fas fa-user-plus"></i>
            Add New User
        </button>
        <?php endif; ?>
    </div>

    <!-- User cards grid -->
    <div class="user-cards-grid">
        <?php
        $res  = $conn->query("SELECT * FROM users ORDER BY role DESC, fullname");
        $rows = $res->fetchAll(PDO::FETCH_ASSOC);
        foreach($rows as $r):
            $initials = strtoupper(substr($r['fullname'],0,1));
            $is_me    = ($r['id'] == $_SESSION['user_id']);
            $badge    = $r['role'] === 'owner' ? 'badge-owner' : 'badge-staff';
        ?>
        <div class="user-card">
            <div class="user-card-top">
                <div class="user-card-avatar"><?= $initials ?></div>
                <div class="user-card-info">
                    <div class="user-card-name"><?= htmlspecialchars($r['fullname']) ?> <?= $is_me ? '<span style="font-size:11px;color:var(--muted)">(You)</span>' : '' ?></div>
                    <div class="user-card-username">@<?= htmlspecialchars($r['username']) ?></div>
                </div>
            </div>
            <div class="user-card-footer">
                <span class="<?= $badge ?>"><?= ucfirst($r['role']) ?></span>
                <?php if($role === 'owner' && !$is_me): ?>
                <div class="user-card-actions">
                    <button class="btn-danger" onclick="openDeleteConfirm(<?= $r['id'] ?>, '<?= addslashes(htmlspecialchars($r['fullname'])) ?>')">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>

        <?php if(count($rows) === 0): ?>
        <div style="grid-column:1/-1;text-align:center;padding:48px;color:var(--muted);">
            <i class="fas fa-users" style="font-size:40px;opacity:.3;display:block;margin-bottom:12px;"></i>
            No users found.
        </div>
        <?php endif; ?>
    </div>

</div><!-- /main-content -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function openAddModal()  { document.getElementById('addUserModal').classList.add('show'); }
function closeAddModal() { document.getElementById('addUserModal').classList.remove('show'); }
document.getElementById('addUserModal')?.addEventListener('click', function(e){
    if(e.target === this) closeAddModal();
});

let deleteUserId = null;
function openDeleteConfirm(id, name){
    deleteUserId = id;
    document.getElementById('deleteUserName').textContent = name;
    document.getElementById('deleteUserId').value = id;
    document.getElementById('confirmDialog').classList.add('show');
}
function closeDeleteConfirm(){ deleteUserId=null; document.getElementById('confirmDialog').classList.remove('show'); }
function submitDelete(){ if(deleteUserId!==null) document.getElementById('deleteForm').submit(); }
document.getElementById('confirmDialog').addEventListener('click', e => { if(e.target===document.getElementById('confirmDialog')) closeDeleteConfirm(); });
</script>
</body>
</html>