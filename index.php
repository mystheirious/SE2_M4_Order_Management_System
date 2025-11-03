<?php
session_start();
if (isset($_SESSION['user'])) {
    if ($_SESSION['user']['role'] === 'superadmin') {
        header('Location: superadmin_dashboard.php');
        exit;
    } else {
        header('Location: admin_dashboard.php');
        exit;
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Sweet Puff Login</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <link rel="icon" type="image/svg+xnl" href="uploads/icon.svg">
  <style>
    body { background: #e2cdcb; font-family: 'Poppins', sans-serif; }
    .card { border-radius:12px; box-shadow:0 4px 12px rgba(0,0,0,0.08); border:none; }
    .btn-primary{background:#713F12;border:none}
    .btn-primary:hover{background:#83540F}
    h3 {font-family: 'Times New Roman', Georgia, serif; color:#713F12; font-weight:600;}
  </style>
</head>
<body>
  <div class="container mt-5 col-md-4">
    <div class="card p-4">
      <img src="uploads/icon.svg" alt="Sweet Puff Logo" 
           class="mx-auto mb-3" 
           style="width:100px;height:auto;object-fit:contain;">
      <h3 class="text-center mb-3">Sweet Puff Login</h3>
      <form id="loginForm">
        <div class="mb-2"><label class="form-label">Username</label><input id="username" class="form-control" required></div>
        <div class="mb-2"><label class="form-label">Password</label><input id="password" type="password" class="form-control" required></div>
        <button class="btn btn-primary w-100 mt-2" type="submit">Login</button>
      </form>
    </div>
  </div>

<script>
document.getElementById('loginForm').addEventListener('submit', async function(e){
  e.preventDefault();
  const username = document.getElementById('username').value.trim();
  const password = document.getElementById('password').value;
  if (!username || !password) {
    Swal.fire('Error','Please fill both fields','error');
    return;
  }
  const res = await fetch('api.php', {
    method:'POST',
    headers: {'Content-Type':'application/json'},
    body: JSON.stringify({ action:'login', username, password })
  });
  const data = await res.json();
  if (data.success) {
    Swal.fire({ icon:'success', title:'Logged in', text:data.message, confirmButtonColor:'#8B6341' })
      .then(()=> location.reload());
  } else {
    Swal.fire({ icon:'error', title:'Login failed', text:data.message, confirmButtonColor:'#8B6341' });
  }
});
</script>
</body>
</html>