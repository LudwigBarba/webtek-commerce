<?php
session_start();
require_once 'admin/config/dbcon.php';

if (!isset($_SESSION['user_id'])) {
        header('Location: homepage.php');
        exit();
}

?><!DOCTYPE html>
<html lang="en">
<head>
        <meta charset="utf-8">
        <title>My Orders</title>
        <meta content="width=device-width, initial-scale=1.0" name="viewport">
        <link rel="shortcut icon" href="IMG2/navicon.jpg" type="image/x-icon">

        <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&family=Oswald:wght@600&display=swap" rel="stylesheet">
        <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
        <link href="lib/animate/animate.min.css" rel="stylesheet">
        <link href="lib/owlcarousel/assets/owl.carousel.min.css" rel="stylesheet">
        <link href="css/bootstrap.min.css" rel="stylesheet">
        <link href="css/style.css" rel="stylesheet">
        <link href="css/feedback.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
        <style>
                body { background-color: #f5f7fb; }
                .orders-hero { background: linear-gradient(135deg, #111827, #1f2937); color: #fff; border-radius: 18px; padding: 24px; }
                .orders-container { max-width: 1100px; margin: 24px auto; }
                .order-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 14px; padding: 18px; transition: box-shadow .2s ease, transform .2s ease; }
                .order-card:hover { box-shadow: 0 16px 36px rgba(0,0,0,.08); transform: translateY(-1px); }
                .order-header { display:flex; align-items:center; justify-content:space-between; }
                .order-meta { color:#6b7280; }
                .order-items { margin-top: 10px; }
                .order-item-row { display:flex; justify-content:space-between; gap:12px; padding:8px 0; border-top: 1px dashed #eee; }
                .order-item-row:first-child { border-top: 0; }
                .empty-state { text-align:center; padding:60px 20px; background:#fff; border-radius:14px; border:1px solid #e5e7eb; }
                .empty-state i { font-size:64px; color:#dc3545; margin-bottom:12px; }
                .status-badge { font-size:.85rem; }
                .filter-bar { display:flex; gap:10px; flex-wrap:wrap; }
                .orders-tabs .nav-link { border-radius: 999px; padding: 6px 14px; font-size: .9rem; color:#fff !important; }
                .orders-tabs { gap: 6px; }
                .orders-tabs .nav-link.active { color:#fff !important; }
        /* Remove any underline indicator added by global styles */
        .orders-tabs .nav-link::after,
        .orders-tabs .nav-link.active::after { content: none !important; display: none !important; }
        </style>
</head>
<body>
<?php include 'components/header.php'; ?>

<div class="container orders-container">
        <div class="orders-hero mb-4 d-flex align-items-center justify-content-between">
                <div>
                        <h2 class="mb-1" style="font-family: 'Oswald', sans-serif; letter-spacing: 1px;">My Orders</h2>
                        <div class="small text-light opacity-75">Track, view details, and manage your purchases.</div>
                </div>
                <div class="filter-bar">
            <ul class="nav nav-pills orders-tabs" id="statusTabs">
                <li class="nav-item"><button type="button" class="nav-link" data-status="to-ship">To Ship</button></li>
                                <li class="nav-item"><button type="button" class="nav-link" data-status="shipped">Shipped</button></li>
                                <li class="nav-item"><button type="button" class="nav-link" data-status="delivered">Delivered</button></li>
                                <li class="nav-item"><button type="button" class="nav-link" data-status="cancelled">Cancelled</button></li>
                                <li class="nav-item"><button type="button" class="nav-link" data-status="refunded">Refunded</button></li>
                        </ul>
                </div>
        </div>

        <div id="ordersList" class="d-grid gap-3"></div>

        <div id="emptyOrders" class="empty-state d-none">
                <i class="bi bi-receipt"></i>
                <h4>No orders yet</h4>
                <p class="text-muted">Looks like you haven't placed any orders. Start shopping now.</p>
                <a href="SHOP.php" class="btn btn-danger">Go to Shop</a>
        </div>
</div>

<!-- Order Detail Modal -->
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

<?php include 'components/footer.php'; ?>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Fallback if SweetAlert2 failed to load
    if (typeof Swal === 'undefined') {
        window.Swal = {
            fire: async function(opts) {
                const ok = window.confirm((opts && opts.title) ? opts.title : 'Are you sure?');
                return { isConfirmed: ok };
            },
            showLoading: function() {}
        };
    }
    const ordersList = document.getElementById('ordersList');
    const emptyOrders = document.getElementById('emptyOrders');
    const statusTabs = document.getElementById('statusTabs');
    const placed = new URLSearchParams(window.location.search).get('placed');
    let currentStatus = (new URLSearchParams(window.location.search).get('status') || 'to-ship').toLowerCase();

    async function fetchOrders() {
        const res = await fetch('ajax/orders.php?action=list');
        const data = await res.json();
        if (!data.success) {
            ordersList.innerHTML = '<div class="alert alert-danger">Failed to load orders.</div>';
            return [];
        }
        return data.orders || [];
    }

    function formatCurrency(n) {
        const val = Number(n) || 0;
        return '₱' + val.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function statusClass(status) {
        const s = (status||'').toLowerCase();
        // Presentation: treat pending/processing/paid as a single pre-shipping state
        if (s==='pending' || s==='processing' || s==='paid') return 'bg-primary';
        if (s==='shipped') return 'bg-info text-dark';
        if (s==='delivered') return 'bg-success';
        if (s==='cancelled' || s==='refunded') return 'bg-danger';
        return 'bg-secondary';
    }

    function displayStatus(status) {
        const s = (status||'').toLowerCase();
        if (s==='pending' || s==='processing' || s==='paid') return 'To Ship';
        if (s==='shipped') return 'Shipped';
        if (s==='delivered') return 'Delivered';
        if (s==='cancelled') return 'Cancelled';
        if (s==='refunded') return 'Refunded';
        return status || 'To Ship';
    }

        async function openOrder(id) {
        const res = await fetch('ajax/orders.php?action=detail&id='+encodeURIComponent(id));
        const data = await res.json();
        if (!data.success) return;
        const o = data.order, items = data.items||[];
        const body = document.getElementById('orderDetailBody');
        const addr = [o.street, o.apartment, o.city, o.province, o.postal, o.country].filter(Boolean).join(', ');
        let html = '';
        html += `<div class="d-flex justify-content-between mb-3">
                             <div>
                                 <div class="fw-bold">Order #${o.id}</div>
                                 <div class="text-muted small">${new Date(o.created_at).toLocaleString()}</div>
                             </div>
                             <div class="text-end">
                                 <span class="badge ${statusClass(o.status)} status-badge">${displayStatus(o.status)}</span>
                                 <div class="fw-bold fs-5 mt-1">${formatCurrency(o.total)}</div>
                             </div>
                         </div>`;
        const canCancel = ['pending','processing','paid'].includes((o.status||'').toLowerCase());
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
                                 <div class="border rounded p-3">
                                     <div class="fw-semibold mb-2">Summary</div>
                                     <div class="d-flex justify-content-between"><span>Subtotal</span><span>${formatCurrency(o.subtotal)}</span></div>
                                     <div class="d-flex justify-content-between"><span>Tax</span><span>${formatCurrency(o.tax)}</span></div>
                                     <div class="d-flex justify-content-between"><span>Shipping</span><span>${formatCurrency(o.shipping_fee)}</span></div>
                                     <hr>
                                     <div class="d-flex justify-content-between fw-bold"><span>Total</span><span>${formatCurrency(o.total)}</span></div>
                                                 </div>
                                 <div class="border rounded p-3 mt-3">
                                     <div class="fw-semibold mb-2">Shipping To</div>
                                     <div>${o.first_name || ''} ${o.last_name || ''}</div>
                                     <div class="text-muted small">${addr}</div>
                                     <div class="text-muted small">${o.email || ''} · ${o.phone || ''}</div>
                                 </div>
                                                 ${canCancel ? `<div class="d-grid mt-3">
                                                         <button class="btn btn-outline-danger" id="cancelOrderBtn" data-id="${o.id}"><i class="bi bi-x-circle me-1"></i>Cancel Order</button>
                                                 </div>` : ''}
                             </div>
                         </div>`;
        body.innerHTML = html;
        const modal = new bootstrap.Modal(document.getElementById('orderDetailModal'));
        modal.show();

                        // Hook cancel button
                        const cancelBtn = document.getElementById('cancelOrderBtn');
                            if (cancelBtn) {
                                cancelBtn.addEventListener('click', async () => {
                                    const result = await Swal.fire({
                                        title: 'Cancel this order?',
                                        text: 'This action cannot be undone.',
                                        icon: 'warning',
                                        showCancelButton: true,
                                        confirmButtonText: 'Yes, cancel',
                                        confirmButtonColor: '#6B0000',
                                        cancelButtonColor: '#7F7F7F'
                                    });
                                    if (!result.isConfirmed) return;

                                    const oid = cancelBtn.getAttribute('data-id');
                                    // Show a non-blocking loading modal (do NOT await)
                                    Swal.fire({ title: 'Cancelling...', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); } });
                                    try {
                                        const res = await fetch('ajax/orders.php?action=cancel', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: 'id='+encodeURIComponent(oid) });
                                        const data = await res.json();
                                        if (data.success) {
                                            // Close loading state before next modal
                                            Swal.close();
                                            const orders = await fetchOrders();
                                            render(orders);
                                            modal.hide();
                                            await Swal.fire({ title: 'Order cancelled', icon: 'success', confirmButtonColor: '#6B0000' });
                                        } else {
                                            Swal.close();
                                            await Swal.fire({ title: 'Unable to cancel this order', icon: 'error', confirmButtonColor: '#6B0000' });
                                        }
                                    } catch (e) {
                                        Swal.close();
                                        await Swal.fire({ title: 'Unexpected error', text: 'Please try again later.', icon: 'error', confirmButtonColor: '#6B0000' });
                                    }
                                });
                            }
    }

    function render(orders) {
        function matches(o) {
            const s = (o.status||'').toLowerCase();
            if (currentStatus === 'to-ship') return ['pending','processing','paid'].includes(s);
            return s === currentStatus;
        }
        const list = (orders||[]).filter(matches);
        ordersList.innerHTML = '';
        if (!list.length) {
            emptyOrders.classList.remove('d-none');
            return;
        } else {
            emptyOrders.classList.add('d-none');
        }
            list.forEach(o => {
            const card = document.createElement('div');
            card.className = 'order-card';
                const canCancel = ['pending','processing','paid'].includes((o.status||'').toLowerCase());
                card.innerHTML = `
                <div class='order-header'>
                    <div>
                        <div class='fw-bold'>Order #${o.id}</div>
                        <div class='order-meta small'>${new Date(o.created_at).toLocaleString()} · ${o.payment_method || ''} · ${o.shipping_method || ''}</div>
                    </div>
                    <div class='text-end'>
                        <span class='badge ${statusClass(o.status)} status-badge'>${displayStatus(o.status)}</span>
                        <div class='fw-bold fs-5 mt-1'>${formatCurrency(o.total)}</div>
                    </div>
                </div>
                <div class='d-flex justify-content-end mt-2'>
                        <button class='btn btn-sm btn-outline-secondary me-2' data-order-id='${o.id}' data-action='view'>View Details</button>
                        ${canCancel ? `<button class='btn btn-sm btn-outline-danger' data-order-id='${o.id}' data-action='cancel'><i class="bi bi-x-circle me-1"></i>Cancel</button>` : ''}
                    <a class='btn btn-sm btn-danger' href='SHOP.php'>Buy Again</a>
                </div>
            `;
            ordersList.appendChild(card);
            card.querySelector('[data-action="view"]').addEventListener('click', () => openOrder(o.id));
                const cancelBtn = card.querySelector('[data-action="cancel"]');
                        if (cancelBtn) {
                            cancelBtn.addEventListener('click', async () => {
                                const result = await Swal.fire({
                                    title: 'Cancel this order?',
                                    text: 'This action cannot be undone.',
                                    icon: 'warning',
                                    showCancelButton: true,
                                    confirmButtonText: 'Yes, cancel',
                                    confirmButtonColor: '#6B0000',
                                    cancelButtonColor: '#7F7F7F'
                                });
                                if (!result.isConfirmed) return;
                                const oid = cancelBtn.getAttribute('data-order-id');
                                // Show a non-blocking loading modal (do NOT await)
                                Swal.fire({ title: 'Cancelling...', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); } });
                                try {
                                    const res = await fetch('ajax/orders.php?action=cancel', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: 'id='+encodeURIComponent(oid) });
                                    const data = await res.json();
                                    if (data.success) {
                                        // Close loading state before next modal
                                        Swal.close();
                                        const orders = await fetchOrders();
                                        render(orders);
                                        await Swal.fire({ title: 'Order cancelled', icon: 'success', confirmButtonColor: '#6B0000' });
                                    } else {
                                        Swal.close();
                                        await Swal.fire({ title: 'Unable to cancel this order', icon: 'error', confirmButtonColor: '#6B0000' });
                                    }
                                } catch (e) {
                                    Swal.close();
                                    await Swal.fire({ title: 'Unexpected error', text: 'Please try again later.', icon: 'error', confirmButtonColor: '#6B0000' });
                                }
                            });
                        }
        });
    }

    // Tabs interactions
    function setActiveTab() {
        // update active class on tabs
        const buttons = statusTabs.querySelectorAll('[data-status]');
        buttons.forEach(btn => btn.classList.toggle('active', btn.getAttribute('data-status') === currentStatus));
    }

    statusTabs.addEventListener('click', async (e) => {
        const btn = e.target.closest('[data-status]');
        if (!btn) return;
        const newStatus = btn.getAttribute('data-status');
        if (!newStatus) return;
        currentStatus = newStatus;
        setActiveTab();
        // update URL (no reload)
        const url = new URL(window.location.href);
    if (currentStatus) url.searchParams.set('status', currentStatus); else url.searchParams.delete('status');
        window.history.replaceState({}, '', url);
        const orders = await fetchOrders();
        render(orders);
    });

    (async function init() {
        const orders = await fetchOrders();
        // Initialize active tab from URL or default
    if (!['to-ship','shipped','delivered','cancelled','refunded'].includes(currentStatus)) currentStatus = 'to-ship';
        setActiveTab();
        render(orders);
        if (placed) {
            // optional toast or highlight could be added here
        }
    })();
});
</script>
</body>
</html>
