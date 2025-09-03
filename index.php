<?php
// index.php
// Simple single-page app using Bootstrap + Fetch (AJAX) to talk to api.php.
// Ensure your server has write permission to data.json.
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Inventory — PHP Skills Test</title>
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="styles.css" rel="stylesheet">
</head>
<body class="bg-light">
  <div class="container py-5">
    <div class="row">
      <div class="col-12 col-lg-10 mx-auto">
        <div class="card shadow-sm mb-4">
          <div class="card-body">
            <h1 class="h4 mb-3">Inventory Entry</h1>
            <form id="productForm" class="row g-3">
              <div class="col-md-6">
                <label for="product_name" class="form-label">Product name</label>
                <input type="text" class="form-control" id="product_name" name="product_name" required maxlength="200" placeholder="e.g., Wireless Mouse">
              </div>
              <div class="col-md-3">
                <label for="quantity" class="form-label">Quantity in stock</label>
                <input type="number" class="form-control" id="quantity" name="quantity" min="0" step="1" required placeholder="e.g., 25">
              </div>
              <div class="col-md-3">
                <label for="price" class="form-label">Price per item</label>
                <input type="number" class="form-control" id="price" name="price" min="0" step="0.01" required placeholder="e.g., 19.99">
              </div>
              <div class="col-12 d-flex gap-2">
                <button type="submit" class="btn btn-primary">Add Item</button>
                <button type="reset" class="btn btn-outline-secondary">Clear</button>
              </div>
            </form>
          </div>
        </div>

        <div class="card shadow-sm">
          <div class="card-body">
            <div class="d-flex align-items-center justify-content-between">
              <h2 class="h5 mb-0">Submitted Items</h2>
              <div>
                <button id="refreshBtn" class="btn btn-sm btn-outline-secondary">Refresh</button>
              </div>
            </div>
            <div class="table-responsive mt-3">
              <table class="table table-striped align-middle" id="itemsTable">
                <thead class="table-light">
                  <tr>
                    <th>Product name</th>
                    <th class="text-end">Quantity in stock</th>
                    <th class="text-end">Price per item</th>
                    <th>Datetime submitted</th>
                    <th class="text-end">Total value number</th>
                    <th class="text-center">Actions</th>
                  </tr>
                </thead>
                <tbody id="tableBody">
                  <tr><td colspan="6" class="text-center text-muted py-4">No items yet.</td></tr>
                </tbody>
                <tfoot>
                  <tr class="fw-semibold">
                    <td colspan="4" class="text-end">Sum total of all Total Value numbers:</td>
                    <td class="text-end" id="sumTotal">$0.00</td>
                    <td></td>
                  </tr>
                </tfoot>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Edit Modal -->
  <div class="modal fade" id="editModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <form id="editForm">
          <div class="modal-header">
            <h5 class="modal-title">Edit Item</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <input type="hidden" id="edit_id">
            <div class="mb-3">
              <label for="edit_product_name" class="form-label">Product name</label>
              <input type="text" class="form-control" id="edit_product_name" required>
            </div>
            <div class="mb-3">
              <label for="edit_quantity" class="form-label">Quantity in stock</label>
              <input type="number" class="form-control" id="edit_quantity" min="0" step="1" required>
            </div>
            <div class="mb-3">
              <label for="edit_price" class="form-label">Price per item</label>
              <input type="number" class="form-control" id="edit_price" min="0" step="0.01" required>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary">Save changes</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Bootstrap JS and Popper -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    const tableBody = document.getElementById('tableBody');
    const sumTotalEl = document.getElementById('sumTotal');
    const productForm = document.getElementById('productForm');
    const refreshBtn = document.getElementById('refreshBtn');

    const money = (n) => {
      const num = Number(n ?? 0);
      return num.toLocaleString(undefined, { style: 'currency', currency: 'USD' });
    };

    async function api(action, payload = {}) {
      const body = new FormData();
      body.append('action', action);
      for (const [k, v] of Object.entries(payload)) body.append(k, v);
      const res = await fetch('api.php', { method: 'POST', body });
      if (!res.ok) throw new Error('Network error');
      return res.json();
    }

    function renderRows(items) {
      tableBody.innerHTML = '';
      let sum = 0;
      if (!items || items.length === 0) {
        tableBody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">No items yet.</td></tr>';
      } else {
        for (const item of items) {
          sum += Number(item.total);
          const tr = document.createElement('tr');
          tr.innerHTML = `
            <td>${escapeHtml(item.product_name)}</td>
            <td class="text-end">${Number(item.quantity)}</td>
            <td class="text-end">${money(item.price)}</td>
            <td>${new Date(item.datetime).toLocaleString()}</td>
            <td class="text-end">${money(item.total)}</td>
            <td class="text-center">
              <button class="btn btn-sm btn-outline-primary" data-id="${item.id}" data-action="edit">Edit</button>
            </td>
          `;
          tableBody.appendChild(tr);
        }
      }
      sumTotalEl.textContent = money(sum);
    }

    function escapeHtml(str) {
      return String(str)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
    }

    async function load() {
      try {
        const data = await api('list');
        renderRows(data.items);
      } catch (e) {
        console.error(e);
        tableBody.innerHTML = '<tr><td colspan="6" class="text-center text-danger py-4">Failed to load data.</td></tr>';
      }
    }

    productForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const form = e.target;
      const product_name = form.product_name.value.trim();
      const quantity = form.quantity.value;
      const price = form.price.value;
      if (!product_name) { form.product_name.focus(); return; }
      try {
        await api('add', { product_name, quantity, price });
        form.reset();
        await load();
      } catch (e) {
        alert('Failed to add item.');
      }
    });

    refreshBtn.addEventListener('click', load);

    // Handle edit button clicks
    let editModal;
    document.addEventListener('click', (e) => {
      const btn = e.target.closest('button[data-action="edit"]');
      if (!btn) return;
      const id = btn.getAttribute('data-id');
      openEdit(id);
    });

    async function openEdit(id) {
      try {
        const data = await api('list');
        const item = data.items.find(i => i.id === id);
        if (!item) return;
        document.getElementById('edit_id').value = item.id;
        document.getElementById('edit_product_name').value = item.product_name;
        document.getElementById('edit_quantity').value = item.quantity;
        document.getElementById('edit_price').value = item.price;
        editModal = new bootstrap.Modal(document.getElementById('editModal'));
        editModal.show();
      } catch (e) {
        console.error(e);
      }
    }

    document.getElementById('editForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const id = document.getElementById('edit_id').value;
      const product_name = document.getElementById('edit_product_name').value.trim();
      const quantity = document.getElementById('edit_quantity').value;
      const price = document.getElementById('edit_price').value;
      if (!product_name) return;
      try {
        await api('update', { id, product_name, quantity, price });
        if (editModal) editModal.hide();
        await load();
      } catch (e) {
        alert('Failed to update item.');
      }
    });

    // Initial load
    load();
  </script>
</body>
</html>
