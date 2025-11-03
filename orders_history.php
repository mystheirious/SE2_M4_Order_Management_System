<?php
session_start();
if (!isset($_SESSION['user'])) { header('Location: index.php'); exit; }

$user = $_SESSION['user'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8"><title>Transactions - Sweet Puff</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <link rel="icon" type="image/svg+xnl" href="uploads/icon.svg">
  <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container mt-4">
  <div class="card p-4">
    <div class="d-flex justify-content-between align-items-center no-print">
      <h3 class="bg-title fw-semibold">Transaction History</h3>
      <div>
        <a href="<?php echo ($user['role'] === 'superadmin') ? 'superadmin_dashboard.php' : 'admin_dashboard.php'; ?>" class="btn btn-secondary">Back</a>
      </div>
    </div>

    <div class="no-print mt-3">
      <form id="filterForm" class="row g-2 align-items-end">
        <div class="col-md-3"><label>Start</label><input type="date" id="date_start" class="form-control"></div>
        <div class="col-md-3"><label>End</label><input type="date" id="date_end" class="form-control"></div>
        <div class="col-md-3"><button class="btn btn-secondary text-white" id="btnFilter" type="button">Filter</button></div>
        <div class="col-md-3 text-end">
          <button id="btnPrint" class="btn btn-primary">Print PDF</button>
        </div>
      </form>
    </div>

    <div id="reportArea" class="mt-3">
    </div>
  </div>
</div>

<script>
async function loadOrders(start='', end=''){
  const res = await fetch('api.php', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ action:'list_orders', date_start:start, date_end:end }) });
  const data = await res.json();
  const area = document.getElementById('reportArea');
  area.innerHTML = `
    <header class="print-header">
      <h2>Sweet Puff</h2>
      <p>Transaction Report</p>
      <p>${new Date().toLocaleDateString()}</p>
    </header>
  `;
  if (!data.success) { area.innerHTML = '<div class="text-danger">Failed to load</div>'; return; }

  let html = `<table class="table table-bordered">
    <thead class="table-light"><tr><th>Order ID</th><th>Date</th><th>Received By</th><th>Items</th><th>Amount</th></tr></thead><tbody>`;
  let total = 0;
  data.data.forEach(o => {
    const itemsHtml = o.items.map(it=>`${it.product_name} x ${it.quantity} (₱${parseFloat(it.subtotal).toFixed(2)})`).join('<br>');
    html += `<tr>
      <td>${o.order_id}</td>
      <td>${o.order_date}</td>
      <td>${o.received_by_name ?? 'N/A'}</td>
      <td>${itemsHtml}</td>
      <td>₱ ${parseFloat(o.total_amount).toFixed(2)}</td>
    </tr>`;
    total += parseFloat(o.total_amount);
  });
  html += `</tbody>
    <tfoot><tr><th colspan="4" class="text-end">Total</th><th>₱ ${total.toFixed(2)}</th></tr></tfoot></table>`;
  area.innerHTML = html;
}

document.getElementById('btnFilter').addEventListener('click', function(){
  const s = document.getElementById('date_start').value;
  const e = document.getElementById('date_end').value;
  loadOrders(s,e);
});

document.getElementById('btnPrint').addEventListener('click', function(e){
  e.preventDefault();
  window.print();
});

loadOrders();
</script>
</body>
</html>