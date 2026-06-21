<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Ketersediaan Menu - Mie Ayam Pak Raden</title>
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
            <a href="{{ route('staff.dashboard') }}" class="btn-nav-action">Kembali ke Dashboard</a>
            <form action="{{ route('staff.logout') }}" method="POST" style="display: inline;">
                @csrf
                <button type="submit" class="btn-logout">Logout</button>
            </form>
        </div>
    </nav>

    <!-- Main Workspace -->
    <div class="desktop-container" style="max-width: 900px;">
        
        <div>
            <h1 style="font-size: 1.5rem; font-weight: 800; letter-spacing: -0.025em; color: var(--text-main);">
                Kelola Stok Menu
            </h1>
            <p style="font-size: 0.85rem; color: var(--text-muted);">
                Matikan menu yang habis agar tidak dapat dipesan oleh pelanggan secara real-time.
            </p>
        </div>

        <table class="availability-table">
            <thead>
                <tr>
                    <th>Nama Menu</th>
                    <th>Kategori</th>
                    <th>Harga Satuan</th>
                    <th>Status Ketersediaan</th>
                </tr>
            </thead>
            <tbody>
                @foreach($products as $product)
                    <tr>
                        <td>
                            <div style="display: flex; align-items: center; gap: 12px;">
                                @if($product->image_url)
                                    <img src="{{ $product->image_url }}" alt="{{ $product->name }}" style="width: 48px; height: 48px; border-radius: var(--radius-sm); object-fit: cover;">
                                @else
                                    <div style="width: 48px; height: 48px; border-radius: var(--radius-sm); background: #e2e8f0; display: flex; align-items: center; justify-content: center; font-size: 0.75rem; font-weight: 700; color: #94a3b8;">Mie</div>
                                @endif
                                <div>
                                    <div style="font-weight: 600; color: var(--text-main);">{{ $product->name }}</div>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);">ID: #{{ $product->id }}</div>
                                </div>
                            </div>
                        </td>
                        <td style="font-weight: 500; color: var(--text-muted);">
                            {{ $product->category->category_name }}
                        </td>
                        <td style="font-weight: 600; color: var(--primary);">
                            Rp {{ number_format($product->price, 0, ',', '.') }}
                        </td>
                        <td>
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <label class="switch">
                                    <input type="checkbox" id="toggle-{{ $product->id }}" 
                                           {{ $product->is_available ? 'checked' : '' }} 
                                           onclick="toggleAvailability({{ $product->id }})">
                                    <span class="slider"></span>
                                </label>
                                <span id="label-{{ $product->id }}" style="font-size: 0.875rem; font-weight: 600; color: {{ $product->is_available ? 'var(--success)' : 'var(--text-muted)' }};">
                                    {{ $product->is_available ? 'Tersedia' : 'Habis' }}
                                </span>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

    </div>

    <!-- Toast Notifications Container -->
    <div class="toast-container" id="toast-container"></div>

    <script>
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        // Show toast notification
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

        // Toggle availability via Fetch API
        function toggleAvailability(productId) {
            const checkbox = document.getElementById(`toggle-${productId}`);
            const label = document.getElementById(`label-${productId}`);

            // Optimistic UI update
            const isChecked = checkbox.checked;
            label.innerText = isChecked ? 'Tersedia' : 'Habis';
            label.style.color = isChecked ? 'var(--success)' : 'var(--text-muted)';

            fetch(`/api/staff/products/${productId}/toggle-availability`, {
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
                } else {
                    // Revert UI on failure
                    checkbox.checked = !isChecked;
                    label.innerText = !isChecked ? 'Tersedia' : 'Habis';
                    label.style.color = !isChecked ? 'var(--success)' : 'var(--text-muted)';
                    showToast("Gagal mengubah status ketersediaan.");
                }
            })
            .catch(error => {
                console.error('Error toggling availability:', error);
                // Revert UI
                checkbox.checked = !isChecked;
                label.innerText = !isChecked ? 'Tersedia' : 'Habis';
                label.style.color = !isChecked ? 'var(--success)' : 'var(--text-muted)';
                showToast("Gagal menghubungi server.");
            });
        }
    </script>
</body>
</html>
