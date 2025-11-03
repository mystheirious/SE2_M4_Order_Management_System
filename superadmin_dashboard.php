<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'superadmin') {
    header('Location: index.php'); exit;
}

$user = $_SESSION['user'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8"><title>Superadmin - Sweet Puff</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <link rel="icon" type="image/svg+xnl" href="uploads/icon.svg">
  <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container mt-4">
  <div class="card p-4">
    <div class="d-flex justify-content-between align-items-center">
      <h3 class="fw-semibold bg-title">Super Administrator Dashboard</h3>
      <div>
        <button id="btnLogout" class="btn btn-danger">Logout</button>
      </div>
    </div>

    <p class="text-muted">Welcome, <strong><?php echo htmlspecialchars($user['username']); ?></strong>!</p>

    <div class="mt-3">
      <button class="btn btn-primary me-2" data-bs-toggle="modal" data-bs-target="#registerAdminModal">Register Cashier</button>
      <button class="btn btn-primary me-2" data-bs-toggle="modal" data-bs-target="#createCategoryModal">Create Category</button>
      <a href="admin_dashboard.php" class="btn btn-primary me-2">Process Orders</a>
      <a href="products.php" class="btn btn-primary me-2">Manage Products</a>
      <a href="orders_history.php" class="btn btn-primary">View Reports</a>
    </div>

    <hr>

    <h5 class="mt-3">Registered Cashiers</h5>
    <div id="adminsList" class="mt-2"></div>
  </div>
</div>

<div class="modal fade" id="registerAdminModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog"><div class="modal-content">
    <form id="registerAdminForm">
      <div class="modal-header bg-title">
        <h4 class="modal-title mx-auto fw-semibold">Register Cashier</h4>
      </div>
      <div class="modal-body">
        <input id="ra_username" class="form-control mb-2" placeholder="Username" required>
        <input id="ra_password" type="password" class="form-control mb-2" placeholder="Password" required>
        <p class="small text-muted">Password must be at least 8 characters.</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        <button id="btnReg" class="btn btn-primary" type="submit">Register</button>
      </div>
    </form>
  </div></div>
</div>

<div class="modal fade" id="createCategoryModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog"><div class="modal-content">
    <form id="createCategoryForm">
      <div class="modal-header bg-title">
        <h4 class="modal-title mx-auto fw-semibold">Create Category</h4>
      </div>
      <div class="modal-body">
        <input id="cat_name" name="category_name" class="form-control mb-2" placeholder="Category name" required>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        <button class="btn btn-primary" type="submit">Create</button>
      </div>
    </form>
  </div></div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
async function loadAdmins(){
  const res = await fetch('api.php', {
    method:'POST',
    headers:{'Content-Type':'application/json'},
    body: JSON.stringify({ action:'list_admins' })
  });
  const data = await res.json();
  const container = document.getElementById('adminsList');
  container.innerHTML = '';
  if (!data.success) {
    container.innerHTML = '<div class="text-danger">Unable to load admins</div>'; return;
  }
  data.data.forEach(a=>{
    const div = document.createElement('div');
    div.className = 'd-flex justify-content-between align-items-center border p-2 mb-2';
    div.innerHTML = `<div>
        <strong>${a.username}</strong> <small class="text-muted">(${a.status})</small><br>
        <small class="text-muted">Added: ${a.date_added}</small>
      </div>
      <div>
        <button class="btn btn-sm btn-secondary me-2" onclick="toggleSuspend(${a.user_id})">${a.status === 'active' ? 'Suspend' : 'Unsuspend'}</button>
      </div>`;
    container.appendChild(div);
  });
}

async function toggleSuspend(user_id){
  const res = await fetch('api.php', {
    method:'POST',
    headers:{'Content-Type':'application/json'},
    body: JSON.stringify({ action:'toggle_suspend', user_id })
  });
  const data = await res.json();
  if (data.success) {
    Swal.fire({ icon:'success', title:'Done', text:data.message, confirmButtonColor:'#8B6341' });
    loadAdmins();
  } else {
    Swal.fire({ icon:'error', title:'Error', text:data.message, confirmButtonColor:'#8B6341' });
  }
}

document.getElementById('registerAdminForm').addEventListener('submit', async function(e){
  e.preventDefault();
  const username = document.getElementById('ra_username').value.trim();
  const password = document.getElementById('ra_password').value;
  if (!username || !password) { Swal.fire('Error','Fill fields','error'); return; }
  const res = await fetch('api.php', {
    method:'POST',
    headers:{'Content-Type':'application/json'},
    body: JSON.stringify({ action:'register_admin', username, password })
  });
  const data = await res.json();
  if (data.success) {
    Swal.fire({ icon:'success', title:'Registered', text:data.message, confirmButtonColor:'#8B6341' })
      .then(()=> { loadAdmins(); document.getElementById('registerAdminForm').reset(); const modal = bootstrap.Modal.getInstance(document.getElementById('registerAdminModal')); modal.hide(); });
  } else {
    Swal.fire({ icon:'error', title:'Error', text:data.message, confirmButtonColor:'#8B6341' });
  }
});

document.getElementById('createCategoryForm').addEventListener('submit', async function(e){
  e.preventDefault();
  const name = document.getElementById('cat_name').value.trim();
  if(!name){ Swal.fire('Error','Category name required','error'); return; }

  const res = await fetch('api.php', {
    method:'POST',
    headers:{'Content-Type':'application/json'},
    body: JSON.stringify({ action:'create_category', name })
  });
  const data = await res.json();
  Swal.fire({ icon:data.success?'success':'error', title:data.success?'Created':'Error', text:data.message, confirmButtonColor:'#8B6341' })
    .then(()=>{ if(data.success){ this.reset(); bootstrap.Modal.getInstance(document.getElementById('createCategoryModal')).hide(); }});
});

document.getElementById('btnLogout').addEventListener('click', async function(){
  const res = await fetch('api.php', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ action:'logout' }) });
  const d = await res.json();
  if (d.success) location.href='index.php';
});

loadAdmins();
</script>
</body>
</html>