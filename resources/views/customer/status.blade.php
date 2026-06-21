<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Status Pesanan #{{ $order->id }} - {{ $merchant->name }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>

    <!-- Header Section -->
    <header>
        <div class="header-content">
            <div class="merchant-logo">
                <span class="merchant-name">{{ $merchant->name }}</span>
                <span class="merchant-address">{{ $merchant->address }}</span>
            </div>
            <div class="table-badge">
                Meja {{ $table->table_number }}
            </div>
        </div>
    </header>

    <div class="container">
        <!-- Back to Catalog Link if Completed or Active -->
        <div style="margin-bottom: 16px;">
            <a href="{{ route('customer.menu', [$merchant->app_id, $table->table_number, $mode]) }}" style="font-size: 0.875rem; color: var(--primary); font-weight: 600; display: inline-flex; align-items: center; gap: 4px;">
                &larr; Lihat Menu / Pesan Lagi
            </a>
        </div>

        <!-- Status Card -->
        <div class="status-card">
            @if($order->status === 'Pending')
                <span class="status-badge pending">Menunggu Konfirmasi</span>
                <p style="font-size: 0.95rem; color: var(--text-muted); margin-bottom: 12px;">Pesanan Anda telah dikirim dan sedang menunggu konfirmasi kasir.</p>
            @elseif($order->status === 'Preparing')
                <span class="status-badge preparing">Sedang Diproses</span>
                <p style="font-size: 0.95rem; color: var(--text-muted); margin-bottom: 12px;">Koki kami sedang menyiapkan pesanan lezat Anda di dapur!</p>
            @elseif($order->status === 'Completed')
                <span class="status-badge completed">Selesai Disajikan</span>
                <p style="font-size: 0.95rem; color: var(--text-muted); margin-bottom: 12px;">Pesanan Anda telah disajikan secara lengkap. Selamat menikmati!</p>
            @endif

            <!-- Steps Progress Indicator -->
            <div class="status-steps">
                <!-- Step 1: Pending -->
                <div class="status-step-container" style="flex: 1; display: flex; flex-direction: column; align-items: center;">
                    <div class="status-step {{ $order->status === 'Pending' ? 'active' : 'done' }}">1</div>
                    <span class="status-label">Diterima</span>
                </div>

                <!-- Step 2: Preparing -->
                <div class="status-step-container" style="flex: 1; display: flex; flex-direction: column; align-items: center;">
                    <div class="status-step {{ $order->status === 'Preparing' ? 'active' : ($order->status === 'Completed' ? 'done' : '') }}">2</div>
                    <span class="status-label">Dimasak</span>
                </div>

                <!-- Step 3: Completed -->
                <div class="status-step-container" style="flex: 1; display: flex; flex-direction: column; align-items: center;">
                    <div class="status-step {{ $order->status === 'Completed' ? 'active' : '' }}">3</div>
                    <span class="status-label">Selesai</span>
                </div>
            </div>
        </div>

        <!-- Order Summary Details -->
        <div class="checkout-items" style="background: var(--bg-card); padding: 20px;">
            @php
                $payment = $order->payment;
            @endphp

            <h3 style="font-size: 1rem; font-weight: 700; margin-bottom: 12px; border-bottom: 1px solid var(--border); padding-bottom: 8px;">
                Detail Transaksi
            </h3>
            
            <div class="checkout-row" style="font-size: 0.85rem; padding: 4px 0;">
                <span>ID Pesanan</span>
                <span style="font-weight: 600; color: var(--text-main);">#{{ $order->id }}</span>
            </div>
            <div class="checkout-row" style="font-size: 0.85rem; padding: 4px 0;">
                <span>Waktu Order</span>
                <span style="font-weight: 500; color: var(--text-main);">{{ $order->created_at->format('d M Y, H:i') }}</span>
            </div>
            <div class="checkout-row" style="font-size: 0.85rem; padding: 4px 0;">
                <span>Pemesan</span>
                <span style="font-weight: 600; color: var(--text-main);">{{ $order->customer_name }}</span>
            </div>
            <div class="checkout-row" style="font-size: 0.85rem; padding: 4px 0;">
                <span>Nomor HP</span>
                <span style="font-weight: 500; color: var(--text-main);">{{ $order->customer_phone }}</span>
            </div>
            <div class="checkout-row" style="font-size: 0.85rem; padding: 4px 0;">
                <span>Metode Pembayaran</span>
                <span style="font-weight: 600; color: var(--primary);">{{ $payment?->payment_method ?? 'Belum tercatat' }}</span>
            </div>
            <div class="checkout-row" style="font-size: 0.85rem; padding: 4px 0; margin-bottom: 16px;">
                <span>Status Pembayaran</span>
                @if($payment?->paid_at)
                    <span class="payment-status-badge paid" style="font-size: 0.75rem; padding: 3px 8px;">Lunas</span>
                @else
                    <span class="payment-status-badge unpaid" style="font-size: 0.75rem; padding: 3px 8px;">Menunggu Pembayaran</span>
                @endif
            </div>

            <h3 style="font-size: 1rem; font-weight: 700; margin-bottom: 12px; border-bottom: 1px solid var(--border); padding-bottom: 8px;">
                Rincian Item
            </h3>

            @foreach($order->items as $item)
                <div class="checkout-item" style="padding: 8px 0;">
                    <div class="checkout-item-details">
                        <span class="checkout-item-name" style="font-size: 0.9rem;">
                            {{ $item->product?->name ?? 'Produk tidak ditemukan' }} <strong style="color: var(--primary);">x{{ $item->quantity }}</strong>
                        </span>

                        @php
                            $modifierNames = $item->orderItemModifiers
                                ->filter(fn($oim) => $oim->modifier)
                                ->map(fn($oim) => $oim->modifier->name)
                                ->join(', ');
                        @endphp

                        @if($modifierNames)
                            <span class="checkout-item-mods" style="font-size: 0.75rem;">
                                + {{ $modifierNames }}
                            </span>
                        @endif

                        @if($item->special_notes)
                            <span class="checkout-item-notes" style="font-size: 0.75rem; margin-top: 2px;">
                                Notes: "{{ $item->special_notes }}"
                            </span>
                        @endif
                    </div>
                    <div style="text-align: right;">
                        @php
                            $linePrice = $item->unit_price;
                            foreach($item->orderItemModifiers as $oim) {
                                $linePrice += $oim->price;
                            }
                            $itemTotal = $linePrice * $item->quantity;
                        @endphp
                        <span class="checkout-item-price" style="font-size: 0.9rem;">
                            Rp {{ number_format($itemTotal, 0, ',', '.') }}
                        </span>
                    </div>
                </div>
            @endforeach

            <div class="checkout-row grand-total" style="margin-top: 16px; padding-top: 12px;">
                <span>Total Bayar</span>
                <span class="total-val">Rp {{ number_format($order->total_price, 0, ',', '.') }}</span>
            </div>
        </div>

        <p style="text-align: center; font-size: 0.75rem; color: var(--text-muted); margin-top: 24px;">
            Halaman ini akan diperbarui otomatis setiap 10 detik.
        </p>
    </div>

    <!-- Auto refresh script -->
    <script>
        // Only poll if order is not completed
        const orderStatus = "{{ $order->status }}";
        const isPaid = "{{ $payment?->paid_at ? '1' : '0' }}";

        // If not completed or not paid, refresh page every 10 seconds to sync status
        if (orderStatus !== 'Completed' || isPaid === '0') {
            setTimeout(() => {
                window.location.reload();
            }, 10000);
        }
    </script>
</body>
</html>
