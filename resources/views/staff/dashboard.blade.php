<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Antrean Dapur & Kasir - Mie Ayam Pak Raden</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
</head>
<body style="background-color: #f1f5f9;">

    <!-- Top Navigation Bar -->
    <nav class="navbar">
        <div class="navbar-brand">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
            <span>Internal Mie Ayam Pak Raden</span>
        </div>
        <div class="navbar-user">
            <span class="user-name">👤 {{ Auth::user()->name }}</span>
            <a href="{{ route('staff.menu') }}" class="btn-nav-action">Kelola Stok Menu</a>
            <form action="{{ route('staff.logout') }}" method="POST" style="display: inline;">
                @csrf
                <button type="submit" class="btn-logout">Logout</button>
            </form>
        </div>
    </nav>

    <!-- Main Workspace Dashboard -->
    <div class="desktop-container">
        
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 800; letter-spacing: -0.025em; color: var(--text-main);">
                    Antrean Pemesanan Dine-In
                </h1>
                <p style="font-size: 0.85rem; color: var(--text-muted);">
                    Data diperbarui otomatis setiap 5 detik. Klik aksi kartu untuk memperbarui.
                </p>
            </div>
            <div>
                <button onclick="fetchOrders()" class="btn-nav-action" style="background: var(--bg-card); display: flex; align-items: center; gap: 6px;">
                    🔄 Segarkan Manual
                </button>
            </div>
        </div>

        <!-- Kanban Board Layout -->
        <div class="dashboard-grid">
            
            <!-- Lane 1: Pending (Menunggu) -->
            <div class="dashboard-column">
                <div class="column-header pending">
                    <span class="column-title">
                        🟡 Menunggu (Pending)
                    </span>
                    <span class="column-badge" id="badge-pending">0</span>
                </div>
                <div class="order-cards-list" id="list-pending">
                    <!-- Populated dynamically via JS -->
                </div>
            </div>

            <!-- Lane 2: Preparing (Diproses/Dimasak) -->
            <div class="dashboard-column">
                <div class="column-header preparing">
                    <span class="column-title">
                        🔵 Dimasak (Preparing)
                    </span>
                    <span class="column-badge" id="badge-preparing">0</span>
                </div>
                <div class="order-cards-list" id="list-preparing">
                    <!-- Populated dynamically via JS -->
                </div>
            </div>

            <!-- Lane 3: Completed (Selesai Disajikan) -->
            <div class="dashboard-column">
                <div class="column-header completed">
                    <span class="column-title">
                        🟢 Selesai (Completed)
                    </span>
                    <span class="column-badge" id="badge-completed">0</span>
                </div>
                <div class="order-cards-list" id="list-completed">
                    <!-- Populated dynamically via JS -->
                </div>
            </div>

        </div>

    </div>

    <!-- Toast Notifications Container -->
    <div class="toast-container" id="toast-container"></div>

    <script>
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        let fetchErrorShown = false;

        // Show toast notifications
        function showToast(message) {
            const container = document.getElementById('toast-container');
            const toast = document.createElement('div');
            toast.className = 'toast-item';
            toast.innerText = message;
            container.appendChild(toast);
            setTimeout(() => {
                toast.style.opacity = '0';
                toast.style.transform = 'translateY(-10px)';
                setTimeout(() => toast.remove(), 300);
            }, 3000);
        }

        // Fetch all orders from backend JSON API
        function fetchOrders() {
            fetch("{{ route('api.staff.orders') }}", {
                headers: {
                    'Accept': 'application/json'
                }
            })
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP ${response.status}`);
                    }

                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        fetchErrorShown = false;
                        populateLanes(Array.isArray(data.orders) ? data.orders : []);
                    } else {
                        showToast("Gagal memuat daftar pesanan.");
                    }
                })
                .catch(error => {
                    console.error('Error fetching orders:', error);
                    if (!fetchErrorShown) {
                        showToast("Gagal membaca data pesanan.");
                        fetchErrorShown = true;
                    }
                });
        }

        function escapeHtml(value) {
            return String(value ?? '').replace(/[&<>"']/g, (char) => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[char]));
        }

        function getPayment(order) {
            return order.payment || {
                payment_method: 'Belum tercatat',
                paid_at: null,
                is_missing: true
            };
        }

        // Helper to format currency
        function formatPrice(price) {
            return 'Rp ' + parseFloat(price).toLocaleString('id-ID');
        }

        // Helper to render relative time
        function formatRelativeTime(dateStr) {
            const date = new Date(dateStr);
            const now = new Date();
            const diffMs = now - date;
            const diffMins = Math.floor(diffMs / 60000);

            if (diffMins < 1) return 'Baru saja';
            if (diffMins < 60) return `${diffMins} mnt lalu`;
            const diffHours = Math.floor(diffMins / 60);
            return `${diffHours} jam lalu`;
        }

        // Populate Kanban Lanes
        function populateLanes(orders) {
            const listPending = document.getElementById('list-pending');
            const listPreparing = document.getElementById('list-preparing');
            const listCompleted = document.getElementById('list-completed');

            // Save scroll positions to avoid jumping
            const scrollPending = listPending.scrollTop;
            const scrollPreparing = listPreparing.scrollTop;
            const scrollCompleted = listCompleted.scrollTop;

            // Clear lanes
            listPending.innerHTML = '';
            listPreparing.innerHTML = '';
            listCompleted.innerHTML = '';

            let countPending = 0;
            let countPreparing = 0;
            let countCompleted = 0;

            orders.forEach(order => {
                // Build items rows
                let itemsHtml = '';
                (order.items || []).forEach(item => {
                    let modsHtml = '';
                    if (item.order_item_modifiers && item.order_item_modifiers.length > 0) {
                        const modsList = item.order_item_modifiers
                            .filter(oim => oim.modifier)
                            .map(oim => `<span class="mod-name">+ ${escapeHtml(oim.modifier.name)}</span>`)
                            .join(' ');
                        modsHtml = `<div class="order-item-mods-notes">${modsList}</div>`;
                    }

                    let notesHtml = '';
                    if (item.special_notes) {
                        notesHtml = `<div class="order-item-mods-notes"><span class="note-text">Catatan: "${escapeHtml(item.special_notes)}"</span></div>`;
                    }

                    const productName = item.product ? item.product.name : 'Produk tidak ditemukan';

                    itemsHtml += `
                        <div class="order-item-row">
                            <span class="order-item-qty-name">${item.quantity}x ${escapeHtml(productName)}</span>
                            ${modsHtml}
                            ${notesHtml}
                        </div>
                    `;
                });

                // Build payment details
                let paymentBadge = '';
                let paymentActions = '';
                const payment = getPayment(order);
                const isPaid = payment.paid_at;
                
                if (isPaid) {
                    paymentBadge = `<span class="payment-status-badge paid">Lunas</span>`;
                } else {
                    paymentBadge = `<span class="payment-status-badge unpaid">Belum Bayar (${escapeHtml(payment.payment_method)})</span>`;
                    paymentActions = `
                        <button class="btn-order-action success" onclick="confirmPayment(${order.id})">
                            Confirm Bayar
                        </button>
                    `;
                }

                // Build lifecycle actions
                let statusActions = '';
                if (order.status === 'Pending') {
                    statusActions = `
                        <button class="btn-order-action primary" onclick="updateStatus(${order.id}, 'Preparing')">
                            Mulai Masak
                        </button>
                    `;
                } else if (order.status === 'Preparing') {
                    statusActions = `
                        <button class="btn-order-action primary" style="background-color: var(--success);" onclick="updateStatus(${order.id}, 'Completed')">
                            Sajikan
                        </button>
                    `;
                }

                // Build Card HTML
                const tableNumber = order.table ? order.table.table_number : '-';
                const cardHtml = `
                    <div class="order-card" id="order-card-${order.id}">
                        <div class="order-card-header">
                            <div class="order-id-table">
                                <span class="order-id">Order #${order.id}</span>
                                <span class="order-table">Meja ${escapeHtml(tableNumber)}</span>
                            </div>
                            <span class="order-time">${formatRelativeTime(order.created_at)}</span>
                        </div>
                        <div class="customer-details-box">
                            <strong>Pemesan:</strong> ${escapeHtml(order.customer_name)} <br>
                            <strong>No. HP:</strong> ${escapeHtml(order.customer_phone)}
                        </div>
                        <div class="order-items-list">
                            ${itemsHtml}
                        </div>
                        <div class="order-card-footer">
                            <div class="order-price-payment">
                                <span class="order-card-price">${formatPrice(order.total_price)}</span>
                                ${paymentBadge}
                            </div>
                            <div class="order-actions">
                                ${paymentActions}
                                ${statusActions}
                            </div>
                        </div>
                    </div>
                `;

                // Append card to correct lane
                if (order.status === 'Pending') {
                    listPending.innerHTML += cardHtml;
                    countPending++;
                } else if (order.status === 'Preparing') {
                    listPreparing.innerHTML += cardHtml;
                    countPreparing++;
                } else if (order.status === 'Completed') {
                    listCompleted.innerHTML += cardHtml;
                    countCompleted++;
                }
            });

            // Update badge counters
            document.getElementById('badge-pending').innerText = countPending;
            document.getElementById('badge-preparing').innerText = countPreparing;
            document.getElementById('badge-completed').innerText = countCompleted;

            // Restore scroll positions
            listPending.scrollTop = scrollPending;
            listPreparing.scrollTop = scrollPreparing;
            listCompleted.scrollTop = scrollCompleted;
        }

        // Action: Update order status via Fetch API
        function updateStatus(orderId, newStatus) {
            fetch(`/api/staff/orders/${orderId}/status`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ status: newStatus })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast(data.message);
                    fetchOrders(); // Reload instantly
                } else {
                    showToast("Gagal memperbarui status order.");
                }
            })
            .catch(error => {
                console.error('Error updating status:', error);
                showToast("Gagal menghubungi server.");
            });
        }

        // Action: Confirm payment via Fetch API
        function confirmPayment(orderId) {
            if (!confirm(`Konfirmasi pembayaran untuk Order #${orderId}?`)) {
                return;
            }

            fetch(`/api/staff/orders/${orderId}/pay`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast(data.message);
                    fetchOrders(); // Reload instantly
                } else {
                    showToast("Gagal mengonfirmasi pembayaran.");
                }
            })
            .catch(error => {
                console.error('Error confirming payment:', error);
                showToast("Gagal menghubungi server.");
            });
        }

        // Initial fetch on load
        window.addEventListener('DOMContentLoaded', () => {
            fetchOrders();
            // Start the periodic polling every 5 seconds
            setInterval(fetchOrders, 5000);
        });
    </script>
</body>
</html>
