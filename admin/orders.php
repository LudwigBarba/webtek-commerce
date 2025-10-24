<?php
require_once 'auth.php';
require_once 'config/dbcon.php';

// Load admin info for header avatar
$admin_id = $_SESSION['admin_user']['id'] ?? 0;
$query = "SELECT * FROM admin WHERE id = ?";
$stmt = mysqli_prepare($con, $query);
mysqli_stmt_bind_param($stmt, "i", $admin_id);
$admin_info = [];
if ($stmt && mysqli_stmt_execute($stmt)) {
  $result = mysqli_stmt_get_result($stmt);
  $admin_info = mysqli_fetch_assoc($result) ?: [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>Orders · Admin</title>
  <link href="vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
  <link href="vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet" type="text/css">
  <link href="css/ruang-admin.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="../IMG2/K.png" rel="icon">
  <style>
    .card { background: #fff; color: #111; }
    .orders-filters .form-control, .orders-filters .form-select { max-width: 220px; }
    .status-badge { font-size: .8rem; }
    .table thead th { background: #f1f3f5; }
    .clickable { cursor: pointer; }
    .orders-toolbar { gap: 8px; flex-wrap: wrap; }
  </style>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
  <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet"/>
  <script>
    // expose for header.php profile
    const admin_info = <?php echo json_encode($admin_info); ?>;
  </script>
  <script>
    // Workaround to make $admin_info visible to included header
    var php_admin_info = <?php echo json_encode($admin_info); ?>;
  </script>
</head>
<body id="page-top">
  <div id="wrapper">
    <?php include 'components/sidebar.php'; ?>
    <div id="content-wrapper" class="d-flex flex-column">
      <?php include 'components/header.php'; ?>

      <div class="container-fluid py-3">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap orders-toolbar">
          <h4 class="mb-0">Orders</h4>
          <div class="d-flex orders-filters align-items-center" style="gap:10px;">
            <input type="text" id="searchInput" class="form-control" placeholder="Search (ID, name, email, phone)">
            <select id="statusFilter" class="form-select">
              <option value="all">All</option>
              <option value="to-ship">To Ship</option>
              <option value="shipped">Shipped</option>
              <option value="delivered">Delivered</option>
              <option value="cancelled">Cancelled</option>
              <option value="refunded">Refunded</option>
            </select>
            <input type="date" id="fromDate" class="form-control" />
            <input type="date" id="toDate" class="form-control" />
            <button id="applyFilters" class="btn btn-dark">Apply</button>
            <!-- TEMP: Dangerous truncate button; remove in production -->
            <button id="truncateOrdersBtn" class="btn btn-outline-danger" title="Temporary: truncate order tables">Truncate Orders</button>
          </div>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-md-2 col-6">
            <div class="card p-3 text-center">
              <div class="small text-muted">To Ship</div>
              <div class="fs-4 fw-bold" id="kpiToShip">0</div>
            </div>
          </div>
          <div class="col-md-2 col-6">
            <div class="card p-3 text-center">
              <div class="small text-muted">Shipped</div>
              <div class="fs-4 fw-bold" id="kpiShipped">0</div>
            </div>
          </div>
          <div class="col-md-2 col-6">
            <div class="card p-3 text-center">
              <div class="small text-muted">Delivered</div>
              <div class="fs-4 fw-bold" id="kpiDelivered">0</div>
            </div>
          </div>
          <div class="col-md-2 col-6">
            <div class="card p-3 text-center">
              <div class="small text-muted">Cancelled</div>
              <div class="fs-4 fw-bold" id="kpiCancelled">0</div>
            </div>
          </div>
          <div class="col-md-2 col-6">
            <div class="card p-3 text-center">
              <div class="small text-muted">Refunded</div>
              <div class="fs-4 fw-bold" id="kpiRefunded">0</div>
            </div>
          </div>
        </div>

        <div class="card">
          <div class="card-body">
            <div class="table-responsive">
              <table class="table table-hover align-middle" id="ordersTable">
                <thead>
                  <tr>
                    <th>ID</th>
                    <th>Date</th>
                    <th>Customer</th>
                    <th>Email</th>
                    <th>Total</th>
                    <th>Payment</th>
                    <th>Shipping</th>
                    <th>Status</th>
                    <th></th>
                  </tr>
                </thead>
                <tbody></tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Detail Modal -->
  <div class="modal fade" id="orderDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Order Details</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div id="orderDetailBody"></div>
        </div>
      </div>
    </div>
  </div>

  <script src="vendor/jquery/jquery.min.js"></script>
  <script src="vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script>
    function formatCurrency(n) {
      const val = Number(n) || 0;
      return '₱' + val.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function statusBadge(status) {
      const s = (status||'').toLowerCase();
      let cls = 'bg-secondary';
      if (['pending','processing','paid'].includes(s)) cls = 'bg-primary';
      else if (s==='shipped') cls = 'bg-info text-dark';
      else if (s==='delivered') cls = 'bg-success';
      else if (s==='cancelled' || s==='refunded') cls = 'bg-danger';
      return `<span class="badge ${cls} status-badge">${status}</span>`;
    }

    async function fetchStats() {
      const res = await fetch('ajax/orders.php?action=stats');
      const data = await res.json();
      if (!data.success) return;
      const c = data.counts || {};
      document.getElementById('kpiToShip').textContent = (c.pending||0)+(c.processing||0)+(c.paid||0);
      document.getElementById('kpiShipped').textContent = c.shipped||0;
      document.getElementById('kpiDelivered').textContent = c.delivered||0;
      document.getElementById('kpiCancelled').textContent = c.cancelled||0;
      document.getElementById('kpiRefunded').textContent = c.refunded||0;
    }

    async function fetchOrders() {
      const q = document.getElementById('searchInput').value.trim();
      const status = document.getElementById('statusFilter').value;
      const df = document.getElementById('fromDate').value;
      const dt = document.getElementById('toDate').value;
      const url = new URL(window.location.origin + window.location.pathname.replace('orders.php','') + 'ajax/orders.php', window.location.href);
      url.searchParams.set('action','list');
      if (q) url.searchParams.set('q', q);
      if (status && status !== 'all') url.searchParams.set('status', status);
      if (df) url.searchParams.set('date_from', df);
      if (dt) url.searchParams.set('date_to', dt);
      const res = await fetch(url.toString());
      return res.json();
    }

    function renderTable(rows) {
      const tbody = document.querySelector('#ordersTable tbody');
      tbody.innerHTML = '';
      (rows||[]).forEach(o => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
          <td class="fw-semibold">#${o.id}</td>
          <td>${new Date(o.created_at).toLocaleString()}</td>
          <td>${(o.first_name||'') + ' ' + (o.last_name||'')}</td>
          <td>${o.email||''}</td>
          <td class="fw-bold">${formatCurrency(o.total)}</td>
          <td>${o.payment_method||''}</td>
          <td>${o.shipping_method||''}</td>
          <td>${statusBadge(o.status)}</td>
          <td class="text-end">
            <button class="btn btn-sm btn-outline-secondary" data-action="view" data-id="${o.id}">View</button>
          </td>
        `;
        tbody.appendChild(tr);
      });

      tbody.querySelectorAll('[data-action="view"]').forEach(btn => {
        btn.addEventListener('click', () => openDetail(btn.getAttribute('data-id')));
      });
    }

    async function openDetail(id) {
      const res = await fetch('ajax/orders.php?action=detail&id='+encodeURIComponent(id));
      const data = await res.json();
      if (!data.success) return;
      const o = data.order, items = data.items||[];
      const addr = [o.street, o.apartment, o.city, o.province, o.postal, o.country].filter(Boolean).join(', ');
      const body = document.getElementById('orderDetailBody');
      let html = '';
      html += `<div class="d-flex justify-content-between mb-3">
        <div>
          <div class="fw-bold">Order #${o.id}</div>
          <div class="text-muted small">${new Date(o.created_at).toLocaleString()}</div>
        </div>
        <div class="text-end">
          ${statusBadge(o.status)}
          <div class="fw-bold fs-5 mt-1">${formatCurrency(o.total)}</div>
        </div>
      </div>`;
      html += `<div class="row g-3">
        <div class="col-md-7">
          <div class="border rounded p-3">
            <div class="fw-semibold mb-2">Items</div>
            ${items.map(it => `
              <div class='d-flex justify-content-between py-2 border-bottom'>
                <div>
                  <div class='fw-semibold'>${it.name}</div>
                  <div class='text-muted small'>Qty: ${it.quantity}${it.variant? ' · '+it.variant: ''}</div>
                </div>
                <div class='text-end'>
                  <div>${formatCurrency(it.unit_price)}</div>
                  <div class='fw-bold'>${formatCurrency(it.total_price)}</div>
                </div>
              </div>
            `).join('')}
          </div>
        </div>
        <div class="col-md-5">
          <div class="border rounded p-3 mb-3">
            <div class="fw-semibold mb-2">Summary</div>
            <div class="d-flex justify-content-between"><span>Subtotal</span><span>${formatCurrency(o.subtotal)}</span></div>
            <div class="d-flex justify-content-between"><span>Tax</span><span>${formatCurrency(o.tax)}</span></div>
            <div class="d-flex justify-content-between"><span>Shipping</span><span>${formatCurrency(o.shipping_fee)}</span></div>
            <hr>
            <div class="d-flex justify-content-between fw-bold"><span>Total</span><span>${formatCurrency(o.total)}</span></div>
          </div>
          <div class="border rounded p-3 mb-3">
            <div class="fw-semibold mb-2">Shipping To</div>
            <div>${o.first_name || ''} ${o.last_name || ''}</div>
            <div class="text-muted small">${addr}</div>
            <div class="text-muted small">${o.email || ''} · ${o.phone || ''}</div>
          </div>
          <div class="border rounded p-3">
            <div class="fw-semibold mb-2">Update Status</div>
            <div class="input-group">
              <select class="form-select" id="statusSelect">
                ${['Pending','Processing','Paid','Shipped','Delivered','Cancelled','Refunded'].map(s => `<option ${String(o.status).toLowerCase()===s.toLowerCase()?'selected':''} value="${s}">${s}</option>`).join('')}
              </select>
              <button class="btn btn-dark" id="updateStatusBtn">Update</button>
            </div>
          </div>
        </div>
      </div>`;
      body.innerHTML = html;
      const modal = new bootstrap.Modal(document.getElementById('orderDetailModal'));
      modal.show();

      document.getElementById('updateStatusBtn').addEventListener('click', async () => {
        const status = document.getElementById('statusSelect').value;
        const confirm = await Swal.fire({title:'Change status?', text:`Set to ${status}?`, icon:'question', showCancelButton:true, confirmButtonColor:'#000'});
        if (!confirm.isConfirmed) return;
        const resp = await fetch('ajax/orders.php?action=update_status', { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:`id=${encodeURIComponent(o.id)}&status=${encodeURIComponent(status)}`});
        const out = await resp.json();
        if (out.success) {
          await Swal.fire({title:'Updated', icon:'success', confirmButtonColor:'#000'});
          modal.hide();
          load();
        } else {
          await Swal.fire({title:'Update failed', text: out.error||'Unable to update', icon:'error', confirmButtonColor:'#000'});
        }
      });
    }

    async function load() {
      const data = await fetchOrders();
      if (!data.success) {
        document.querySelector('#ordersTable tbody').innerHTML = '<tr><td colspan="9" class="text-center text-danger">Failed to load.</td></tr>';
        return;
      }
      renderTable(data.orders||[]);
      fetchStats();
    }

    document.addEventListener('DOMContentLoaded', function() {
      document.getElementById('applyFilters').addEventListener('click', load);
      document.getElementById('searchInput').addEventListener('keydown', e=>{ if(e.key==='Enter') load(); });
      // Temporary truncate handler with double-confirm
      const truncBtn = document.getElementById('truncateOrdersBtn');
      if (truncBtn) {
        truncBtn.addEventListener('click', async () => {
          const step1 = await Swal.fire({
            title: 'Dangerous Operation',
            text: 'This will permanently delete ALL orders and items. Continue?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, continue',
            confirmButtonColor: '#d33'
          });
          if (!step1.isConfirmed) return;

          const step2 = await Swal.fire({
            title: 'Type TRUNCATE to confirm',
            input: 'text',
            inputPlaceholder: 'TRUNCATE',
            inputAttributes: { autocapitalize: 'off' },
            showCancelButton: true,
            preConfirm: (val) => val
          });
          if (!step2.isConfirmed) return;
          const token = String(step2.value || '').trim();
          if (token !== 'TRUNCATE') {
            await Swal.fire({ title: 'Aborted', text: 'Confirmation text mismatch.', icon: 'info' });
            return;
          }

          try {
            const resp = await fetch('ajax/orders.php?action=truncate', {
              method: 'POST',
              headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
              body: 'confirm=' + encodeURIComponent('TRUNCATE')
            });
            const out = await resp.json();
            if (out.success) {
              await Swal.fire({ title: 'Truncated', text: 'Order tables cleared.', icon: 'success' });
              await load();
            } else {
              await Swal.fire({ title: 'Failed', text: out.error || 'Unknown error', icon: 'error' });
            }
          } catch (e) {
            await Swal.fire({ title: 'Failed', text: String(e), icon: 'error' });
          }
        });
      }
      load();
    });
  </script>
</body>
</html>
