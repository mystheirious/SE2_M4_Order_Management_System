<?php
session_start();
if (!isset($_SESSION['user'])) { header('Location: login.php'); exit; }

$user = $_SESSION['user'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8"><title>Products - Sweet Puff</title>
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
      <h3 class="bg-title fw-semibold">Products</h3>
      <div>
        <a href="<?php echo ($user['role'] === 'superadmin') ? 'superadmin_dashboard.php' : 'admin_dashboard.php'; ?>" class="btn btn-secondary">Back</a>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProductModal">Add Product</button>
      </div>
    </div>

    <div class="mt-3">
      <table class="table table-bordered align-middle">
        <thead class="table-light">
        <tr>
          <th>#</th>
          <th>Image</th>
          <th>Name</th>
          <th>Category</th>
          <th>Price</th>
          <th>Added by</th>
          <th>Date Added</th>
          <th>Actions</th>
        </tr>
        </thead>
        <tbody id="productsBody"></tbody>
      </table>
    </div>
  </div>
</div>

<div class="modal fade" id="addProductModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form id="addProductForm" enctype="multipart/form-data">
        <div class="modal-header bg-title">
          <h4 class="modal-title mx-auto fw-semibold">Add Product</h4>
        </div>
        <div class="modal-body">
            <select name="category_id" id="categorySelect" class="form-control mb-2" required>
              <option value="">Select Category</option>
            </select>
            <input name="product_name" class="form-control mb-2" placeholder="Product name" required>
            <input name="price" type="number" step="0.01" class="form-control mb-2" placeholder="Price" required>
            <input name="image" type="file" accept="image/*" class="form-control mb-2">
          </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
          <button class="btn btn-primary" type="submit">Add</button>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="modal fade" id="editProductModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form id="editProductForm" enctype="multipart/form-data">
        <input type="hidden" name="product_id" id="edit_product_id">
        <div class="modal-header bg-title">
          <h4 class="modal-title mx-auto fw-semibold">Edit Product</h4>
        </div>
        <div class="modal-body">
          <select name="category_id" id="edit_categorySelect" class="form-control mb-2" required>
            <option value="">Select Category</option>
          </select>
          <input name="product_name" id="edit_product_name" class="form-control mb-2" placeholder="Product name" required>
          <input name="price" id="edit_price" type="number" step="0.01" class="form-control mb-2" placeholder="Price" required>
          <input name="image" id="edit_image" type="file" accept="image/*" class="form-control mb-2">
          <small class="text-muted">Leave image blank to keep existing one.</small>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
          <button class="btn btn-primary" type="submit">Save Changes</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
async function loadCategories(){
  const res = await fetch('api.php', {
    method:'POST',
    headers:{'Content-Type':'application/json'},
    body: JSON.stringify({ action:'list_categories' })
  });
  const data = await res.json();

  const addSel = document.getElementById('categorySelect');
  const editSel = document.getElementById('edit_categorySelect');
  addSel.innerHTML = '<option value="">Select Category</option>';
  editSel.innerHTML = '<option value="">Select Category</option>';

  if(data.success){
    data.data.forEach(c=>{
      const opt1 = document.createElement('option');
      const opt2 = document.createElement('option');
      opt1.value = opt2.value = c.category_id;
      opt1.textContent = opt2.textContent = c.category_name;
      addSel.appendChild(opt1);
      editSel.appendChild(opt2);
    });
  }
}

async function loadProducts(){
  const res = await fetch('api.php', {
    method:'POST',
    headers:{'Content-Type':'application/json'},
    body: JSON.stringify({ action:'list_products' })
  });
  const data = await res.json();
  const tbody = document.getElementById('productsBody');
  tbody.innerHTML = '';
  if (!data.success) {
    tbody.innerHTML = '<tr><td colspan="7" class="text-center text-danger">Failed to load</td></tr>'; return;
  }
  data.data.forEach((p,i)=>{
    tbody.innerHTML += `<tr>
      <td>${i+1}</td>
      <td>${p.image ? `<img src="${p.image}" class="product-img">` : ''}</td>
      <td>${p.product_name}</td>
      <td>${p.category_name ?? 'Uncategorized'}</td>
      <td>${parseFloat(p.price).toFixed(2)}</td>
      <td>${p.added_by_name ?? 'N/A'}</td>
      <td>${p.date_added}</td>
      <td>
        <button class="btn btn-sm me-1 text-white" style="background-color:#3F8240;"
          onclick="openEdit(${p.product_id}, '${p.product_name}', ${p.price}, ${p.category_id})">Edit</button>
        <button class="btn btn-sm text-white" style="background-color:#BC3042;"
          onclick="deleteProduct(${p.product_id})">Delete</button>
      </td>
    </tr>`;
  });
}

function openEdit(id, name, price, category_id){
  document.getElementById('edit_product_id').value = id;
  document.getElementById('edit_product_name').value = name;
  document.getElementById('edit_price').value = price;

  const sel = document.getElementById('edit_categorySelect');
  sel.value = category_id ?? '';

  new bootstrap.Modal(document.getElementById('editProductModal')).show();
}

document.getElementById('addProductForm').addEventListener('submit', async function(e){
  e.preventDefault();
  const fd = new FormData(this);
  fd.append('action','add_product');
  const res = await fetch('api.php', { method:'POST', body: fd });
  const data = await res.json();
  Swal.fire({ icon: data.success?'success':'error', title: data.success?'Added':'Error', text:data.message, confirmButtonColor:'#8B6341' })
    .then(()=>{ if(data.success){ loadProducts(); this.reset(); bootstrap.Modal.getInstance(document.getElementById('addProductModal')).hide(); } });
});

document.getElementById('editProductForm').addEventListener('submit', async function(e){
  e.preventDefault();
  const fd = new FormData(this);
  fd.append('action','edit_product');
  const res = await fetch('api.php', { method:'POST', body: fd });
  const data = await res.json();
  Swal.fire({ icon: data.success?'success':'error', title: data.success?'Updated':'Error', text:data.message, confirmButtonColor:'#8B6341' })
    .then(()=>{ if(data.success){ loadProducts(); bootstrap.Modal.getInstance(document.getElementById('editProductModal')).hide(); } });
});

async function deleteProduct(id){
  Swal.fire({
    icon:'warning', title:'Delete product?', text:'This action cannot be undone.', showCancelButton:true, confirmButtonText:'Delete', confirmButtonColor:'#8B6341'
  }).then(async (r)=>{
    if(!r.isConfirmed) return;
    const res = await fetch('api.php', {
      method:'POST',
      headers:{'Content-Type':'application/json'},
      body: JSON.stringify({ action:'delete_product', product_id:id })
    });
    const data = await res.json();
    Swal.fire({ icon:data.success?'success':'error', title:data.success?'Deleted':'Error', text:data.message, confirmButtonColor:'#8B6341' })
      .then(()=>{ if(data.success) loadProducts(); });
  });
}

loadCategories();
loadProducts();
</script>
</body>
</html>