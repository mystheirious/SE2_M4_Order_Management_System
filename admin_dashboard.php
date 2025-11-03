<?php
session_start();
if (!isset($_SESSION['user'])) { header('Location: index.php'); exit; }
$user = $_SESSION['user'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8"><title>Cashier Dashboard - Sweet Puff</title>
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
      <h3 class="bg-title fw-semibold">Cashier Dashboard</h3>
      <div>
          <?php if ($user['role'] === 'superadmin'): ?>
            <a href="superadmin_dashboard.php" class="btn btn-secondary me-2">Back</a>
          <?php endif; ?>
        <a href="products.php" class="btn btn-primary me-2">Products</a>
        <a href="orders_history.php" class="btn btn-primary me-2">Reports</a>
        <button id="btnLogout" class="btn btn-danger">Logout</button>
      </div>
    </div>
    <p class="text-muted mb-4">
      Logged in as <strong><?php echo htmlspecialchars($user['username']); ?></strong>
      (<?php echo htmlspecialchars($user['role']); ?>)
    </p>

    <div class="row">
      <div class="col-md-7">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <h5 class="mb-0 color-title fw-semibold">Products</h5>
          <div class="d-flex gap-2 align-items-center">
            <label class="mb-0 me-2 small text-muted">Category:</label>
            <select id="filterCategory" class="form-select form-select-sm category-select">
              <option value="">All Categories</option>
            </select>
          </div>
        </div>

        <div id="productsGrid" class="row g-2"></div>
      </div>

      <div class="col-md-5">
        <h5 class="color-title fw-semibold">Cart</h5>
        <div id="cartList" class="mb-2"></div>
        <div class="d-flex justify-content-between mb-2">
          <strong>Total:</strong> <strong id="cartTotal">₱0.00</strong>
        </div>
        <div class="mb-2">
          <label for="cashGiven" class="form-label fw-semibold">Cash Given:</label>
          <input type="number" id="cashGiven" class="form-control" placeholder="Enter cash amount">
        </div>

        <div class="mb-3">
          <label class="form-label fw-semibold">Change:</label>
          <div id="changeAmount" class="form-control-plaintext">₱0.00</div>
        </div>
        <button id="btnCheckout" class="btn btn-success w-100">Confirm Order</button>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
let products = []; 
let cart = [];
let categories = []; 

async function loadCategories(){
  try {
    const res = await fetch('api.php', {
      method:'POST',
      headers:{'Content-Type':'application/json'},
      body: JSON.stringify({ action:'list_categories' })
    });
    const data = await res.json();
    const sel = document.getElementById('filterCategory');
    sel.innerHTML = '<option value="">All Categories</option>';
    if (data.success && Array.isArray(data.data)) {
      categories = data.data;
      data.data.forEach(c=>{
        const opt = document.createElement('option');
        opt.value = c.category_id;
        opt.textContent = c.category_name;
        sel.appendChild(opt);
      });
    }
  } catch (err) {
    console.error('Failed to load categories', err);
  }
}

async function loadProducts(){
  const res = await fetch('api.php', {
    method:'POST',
    headers:{'Content-Type':'application/json'},
    body: JSON.stringify({ action:'list_products' })
  });
  const data = await res.json();
  const grid = document.getElementById('productsGrid');
  grid.innerHTML = '';
  if (!data.success) { grid.innerHTML = '<div class="text-danger">No products available.</div>'; return; }
  products = data.data || [];
  renderProducts();
}

function renderProducts(){
  const grid = document.getElementById('productsGrid');
  grid.innerHTML = '';
  const selectedCat = document.getElementById('filterCategory').value;
  const filtered = selectedCat ? products.filter(p => String(p.category_id) === String(selectedCat)) : products;

  if (filtered.length === 0) {
    grid.innerHTML = '<div class="text-muted">No products found for selected category.</div>';
    return;
  }

  filtered.forEach(p=>{
    const col = document.createElement('div'); 
    col.className='col-12 col-sm-6 col-md-4';
    const name = (p.product_name ?? '').replace(/'/g, "\\'");
    const price = parseFloat(p.price || 0).toFixed(2);
    const categoryLabel = p.category_name ? `<div class="small text-muted">${p.category_name}</div>` : `<div class="small text-muted">Uncategorized</div>`;
    col.innerHTML = `
      <div class="product-card text-center border p-3 rounded bg-white">
        ${p.image ? `<img src="${p.image}" class="product-img mb-2 d-block mx-auto">` : ''}
        <div class="product-card-title fw-semibold">${name}</div>
        ${categoryLabel}
        <div class="mt-1">₱ ${price}</div>
        <button class="btn btn-sm btn-primary mt-2" onclick="addToCart(${p.product_id})">Add</button>
      </div>`;
    grid.appendChild(col);
  });
}

function addToCart(pid){
  const prod = products.find(p=>p.product_id==pid);
  if (!prod) return;
  const existing = cart.find(c=>c.product_id==pid);
  if (existing) existing.quantity++;
  else cart.push({ product_id: pid, product_name: prod.product_name, price: parseFloat(prod.price), quantity: 1});
  renderCart();
}

function renderCart(){
  const list = document.getElementById('cartList');
  list.innerHTML = '';
  let total = 0;
  cart.forEach((c,i)=>{
    total += c.price * c.quantity;
    const div = document.createElement('div');
    div.className = 'd-flex justify-content-between align-items-center border p-2 mb-1 bg-white rounded';
    div.innerHTML = `<div>
        <strong>${c.product_name}</strong><br>
        <small>₱ ${c.price.toFixed(2)} x ${c.quantity}</small>
      </div>
<div class="d-flex align-items-center">
  <button class="btn btn-sm btn-secondary" onclick="changeQty(${i},-1)">−</button>
  <input type="number" min="1" value="${c.quantity}" 
         class="form-control form-control-sm mx-2 text-center qty-input"
         onchange="updateQty(${i}, this.value)">
  <button class="btn btn-sm btn-secondary me-2" onclick="changeQty(${i},1)">+</button>
  <button class="btn btn-sm btn-danger" onclick="removeItem(${i})">Remove</button>
</div>`;
    list.appendChild(div);
  });
  document.getElementById('cartTotal').innerText = `₱${total.toFixed(2)}`;
}

function changeQty(idx, delta){
  cart[idx].quantity += delta;
  if (cart[idx].quantity <= 0) cart.splice(idx,1);
  renderCart();
}

function updateQty(idx, val) {
  const qty = parseInt(val);
  if (isNaN(qty) || qty <= 0) {
    Swal.fire({ icon: 'error', title: 'Invalid quantity', text: 'Quantity must be at least 1.', confirmButtonColor: '#8B6341' });
    return;
  }
  cart[idx].quantity = qty;
  renderCart();
}

function removeItem(idx){ cart.splice(idx,1); renderCart(); }

document.getElementById('btnCheckout').addEventListener('click', async function(){
  if (cart.length === 0) {
    Swal.fire({
      icon: 'error',
      title: 'Error',
      text: 'Your cart is empty.',
      confirmButtonColor: '#8B6341'
    });
    return;
  }

  let total = 0;
  cart.forEach(c => total += c.price * c.quantity);
  
  const cashInput = document.getElementById('cashGiven');
  const cashGiven = parseFloat(cashInput.value || 0);
  
  if (isNaN(cashGiven) || cashGiven <= 0) {
    Swal.fire({ icon: 'error', title: 'Missing Cash', text: 'Please enter the cash amount.', confirmButtonColor: '#8B6341' });
    return;
  }

  if (cashGiven < total) {
    Swal.fire({ icon: 'error', title: 'Insufficient Cash', text: 'Customer did not pay enough.', confirmButtonColor: '#8B6341' });
    return;
  }

  const change = cashGiven - total;
  document.getElementById('changeAmount').innerText = `₱${change.toFixed(2)}`;

  const items = cart.map(c => ({ product_id: c.product_id, quantity: c.quantity }));
  const res = await fetch('api.php', {
    method:'POST',
    headers:{'Content-Type':'application/json'},
    body: JSON.stringify({ action:'create_order', items })
  });
  const data = await res.json();
  if (data.success) {
    Swal.fire({ 
      icon:'success', 
      title:'Sale complete', 
      html:`<p>Order #${data.order_id}</p>
            <p>Here's your <strong>₱${change.toFixed(2)}</strong> change.</p>
          `,
      confirmButtonColor:'#8B6341' 
    }).then(()=> { 
      cart = []; 
      renderCart(); 
      cashInput.value = '';
      document.getElementById('changeAmount').innerText = '₱0.00';
    });
  } else {
    Swal.fire({ icon:'error', title:'Error', text:data.message, confirmButtonColor:'#8B6341' });
  }
});

document.getElementById('btnLogout').addEventListener('click', async function(){
  const res = await fetch('api.php', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ action:'logout' }) });
  const d = await res.json();
  if (d.success) location.href='index.php';
});

document.getElementById('filterCategory').addEventListener('change', renderProducts);

(async function init(){
  await loadCategories();
  await loadProducts();
})();
</script>
</body>
</html>