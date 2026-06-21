<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu Digital - {{ $merchant->name }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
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
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3h18v18H3z"/><path d="M21 9H3"/><path d="M21 15H3"/><path d="M12 3v18"/></svg>
                Meja {{ $table->table_number }}
            </div>
        </div>
    </header>

    <!-- Horizontal Category Filter -->
    <div class="category-tabs">
        <button class="category-tab active" onclick="filterCategory('all', this)">Semua</button>
        @foreach($categories as $category)
            <button class="category-tab" onclick="filterCategory('cat-{{ $category->id }}', this)">
                {{ $category->category_name }}
            </button>
        @endforeach
    </div>

    <!-- Product Catalog List -->
    <div class="container">
        @foreach($categories as $category)
            <div class="category-section" id="cat-{{ $category->id }}">
                <h2 class="section-title">{{ $category->category_name }}</h2>
                <div class="products-grid">
                    @foreach($category->products as $product)
                        <div class="product-card" data-category="cat-{{ $category->id }}">
                            @if(!$product->is_available)
                                <div class="out-of-stock-overlay">
                                    <span class="out-of-stock-badge">Habis</span>
                                </div>
                            @endif

                            <div class="product-image-container">
                                @if($product->image_url)
                                    <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="product-image">
                                @else
                                    <div style="width: 100%; height: 100%; background: #e2e8f0; display: flex; align-items: center; justify-content: center; color: #94a3b8; font-weight: 700;">Mie</div>
                                @endif
                                @if($product->is_recommended)
                                    <div class="recommended-badge">👍 Favorit</div>
                                @endif
                            </div>

                            <div class="product-info">
                                <div>
                                    <h3 class="product-name">{{ $product->name }}</h3>
                                    <p class="product-desc">{{ $product->description }}</p>
                                </div>
                                <div class="product-price-action">
                                    <span class="product-price">Rp {{ number_format($product->price, 0, ',', '.') }}</span>
                                    
                                    @if($product->is_available)
                                        <!-- Add / Qty Control Container -->
                                        <div id="product-action-{{ $product->id }}">
                                            <button class="btn-add" onclick='handleProductAdd({{ $product->id }}, @json($product->name), {{ $product->price }}, @json($category->category_name))'>
                                                Tambah
                                            </button>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>

    <!-- Floating Cart Footer -->
    <div class="floating-cart" id="floating-cart">
        <div class="cart-inner">
            <div class="cart-summary">
                <span class="cart-count" id="cart-count-label">0 Item</span>
                <span class="cart-total" id="cart-total-label">Rp 0</span>
            </div>
            <button class="btn-checkout" onclick="openCheckoutModal()">
                Pesan Sekarang
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
            </button>
        </div>
    </div>

    <!-- Modifiers Modal -->
    <div class="modal" id="modifier-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title" id="modifier-modal-title">Pilih Tambahan</h3>
                <button class="btn-close" onclick="closeModal('modifier-modal')">&times;</button>
            </div>
            <div id="modifier-modal-body">
                <!-- Modifiers choices generated dynamically -->
            </div>
            <div style="margin-top: 20px; display: flex; justify-content: flex-end;">
                <button class="btn-checkout" id="btn-save-modifiers" style="width: 100%; justify-content: center;">
                    Tambahkan ke Keranjang
                </button>
            </div>
        </div>
    </div>

    <!-- Checkout Modal -->
    <div class="modal" id="checkout-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Detail Pesanan Anda</h3>
                <button class="btn-close" onclick="closeModal('checkout-modal')">&times;</button>
            </div>
            
            <!-- Items List -->
            <div class="checkout-items" id="checkout-items-list">
                <!-- Populated dynamically -->
            </div>

            <!-- Pricing Summary -->
            <div class="checkout-totals">
                <div class="checkout-row">
                    <span>Subtotal</span>
                    <span id="checkout-subtotal">Rp 0</span>
                </div>
                <div class="checkout-row">
                    <span>Pajak & Layanan (0%)</span>
                    <span>Rp 0</span>
                </div>
                <div class="checkout-row grand-total">
                    <span>Total Keseluruhan</span>
                    <span id="checkout-grand-total" class="total-val">Rp 0</span>
                </div>
            </div>

            <!-- Customer Identity Form -->
            <form id="checkout-form" onsubmit="submitOrder(event)">
                <div class="form-group">
                    <label class="form-label" for="customer_name">Nama Lengkap *</label>
                    <input type="text" class="form-control" id="customer_name" required placeholder="Masukkan nama Anda">
                </div>
                <div class="form-group">
                    <label class="form-label" for="customer_phone">Nomor HP / WhatsApp *</label>
                    <input type="tel" class="form-control" id="customer_phone" required placeholder="Contoh: 08123456789">
                </div>

                <div class="form-group">
                    <label class="form-label">Metode Pembayaran *</label>
                    <div class="payment-methods">
                        <div class="payment-method-btn active" id="pay-cash" onclick="selectPaymentMethod('Cash')">
                            Tunai (di Kasir)
                        </div>
                        <div class="payment-method-btn" id="pay-qris" onclick="selectPaymentMethod('QRIS Manual')">
                            QRIS Manual
                        </div>
                    </div>
                </div>

                <div class="form-group" style="display: flex; gap: 8px; align-items: flex-start; margin-top: 20px;">
                    <input type="checkbox" id="terms_agree" required style="margin-top: 4px; accent-color: var(--primary);">
                    <label for="terms_agree" style="font-size: 0.8rem; color: var(--text-muted);">
                        Saya setuju dengan pesanan dine-in ini dan bersedia melakukan pembayaran di meja atau kasir.
                    </label>
                </div>

                <button type="submit" class="btn-checkout" style="width: 100%; justify-content: center; margin-top: 16px;" id="btn-submit-order">
                    Kirim & Tempatkan Pesanan
                </button>
            </form>
        </div>
    </div>

    <!-- Toast Notifications Container -->
    <div class="toast-container" id="toast-container"></div>

    <!-- JavaScript logic -->
    <script>
        // Cart state object
        let cart = [];
        let activeModifiersProduct = null;
        let selectedPayment = 'Cash';

        // Load cart from LocalStorage on load
        window.addEventListener('DOMContentLoaded', () => {
            // Clean cart if table or merchant changed to prevent cross-contamination
            const currentTableId = "{{ $table->id }}";
            const storedTableId = localStorage.getItem('cart_table_id');
            if (storedTableId !== currentTableId) {
                localStorage.removeItem('cart');
                localStorage.setItem('cart_table_id', currentTableId);
            }

            const storedCart = localStorage.getItem('cart');
            if (storedCart) {
                try {
                    cart = JSON.parse(storedCart);
                } catch(e) {
                    cart = [];
                }
            }
            updateCartUI();
        });

        // Save cart to LocalStorage
        function saveCart() {
            localStorage.setItem('cart', JSON.stringify(cart));
            updateCartUI();
        }

        // Category filtering (visual scrolling/toggle)
        function filterCategory(catId, btn) {
            // Update active button status
            document.querySelectorAll('.category-tab').forEach(t => t.classList.remove('active'));
            btn.classList.add('active');

            // Toggle visibility of sections
            document.querySelectorAll('.category-section').forEach(section => {
                if (catId === 'all' || section.id === catId) {
                    section.style.display = 'block';
                } else {
                    section.style.display = 'none';
                }
            });
        }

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

        function escapeHtml(value) {
            return String(value ?? '').replace(/[&<>"']/g, (char) => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[char]));
        }

        // Handle when a product "Add" button is clicked
        function handleProductAdd(productId, productName, productPrice, categoryName) {
            // If the category is Mie Ayam, open modifiers modal
            if (categoryName.toLowerCase().includes('mie') || categoryName.toLowerCase().includes('noodle')) {
                openModifiersModal(productId, productName, productPrice);
            } else {
                // For other categories, add directly to cart
                addToCartDirect(productId, productName, productPrice);
            }
        }

        // Helper to check if an item with exact product and modifiers is already in cart
        function findCartItemIndex(productId, modifierIds) {
            return cart.findIndex(item => {
                if (item.product_id !== productId) return false;
                if (item.modifiers.length !== modifierIds.length) return false;
                // Sort both to compare content
                const m1 = [...item.modifiers].sort();
                const m2 = [...modifierIds].sort();
                return m1.every((val, index) => val === m2[index]);
            });
        }

        // Add to cart directly (without modifiers)
        function addToCartDirect(productId, productName, productPrice) {
            const existingIndex = findCartItemIndex(productId, []);
            if (existingIndex > -1) {
                cart[existingIndex].quantity += 1;
            } else {
                cart.push({
                    product_id: productId,
                    name: productName,
                    price: parseFloat(productPrice),
                    quantity: 1,
                    modifiers: [],
                    modifier_details: [],
                    special_notes: ''
                });
            }
            showToast(`${productName} ditambahkan ke keranjang`);
            saveCart();
        }

        // Open modifiers modal
        const allModifiers = @json($modifiers);
        
        function openModifiersModal(productId, productName, productPrice) {
            activeModifiersProduct = { id: productId, name: productName, price: productPrice };
            const modal = document.getElementById('modifier-modal');
            const title = document.getElementById('modifier-modal-title');
            const body = document.getElementById('modifier-modal-body');

            title.innerText = `Kustomisasi ${productName}`;
            
            // Build dynamic list of modifiers checkboxes
            if (allModifiers.length === 0) {
                body.innerHTML = '<p style="color: var(--text-muted); font-size: 0.9rem;">Tidak ada modifier tambahan.</p>';
            } else {
                let html = '<div class="modifiers-list">';
                allModifiers.forEach(mod => {
                    html += `
                        <div class="modifier-option" onclick="toggleCheckbox('mod-check-${mod.id}')">
                            <div class="modifier-checkbox">
                                <input type="checkbox" id="mod-check-${mod.id}" value="${mod.id}" data-name="${escapeHtml(mod.name)}" data-price="${mod.price}" onclick="event.stopPropagation()">
                                <span>${escapeHtml(mod.name)}</span>
                            </div>
                            <span class="modifier-price">+Rp ${formatNumber(mod.price)}</span>
                        </div>
                    `;
                });
                html += '</div>';
                body.innerHTML = html;
            }

            // Bind save handler
            document.getElementById('btn-save-modifiers').onclick = () => saveModifiersSelection();
            
            modal.style.display = 'flex';
        }

        function toggleCheckbox(id) {
            const checkbox = document.getElementById(id);
            if (checkbox) {
                checkbox.checked = !checkbox.checked;
            }
        }

        // Save selection from modifiers modal
        function saveModifiersSelection() {
            if (!activeModifiersProduct) return;

            const selectedModIds = [];
            const selectedModDetails = [];
            let modifiersPrice = 0;

            document.querySelectorAll('#modifier-modal-body input[type="checkbox"]:checked').forEach(cb => {
                const id = parseInt(cb.value);
                const name = cb.getAttribute('data-name');
                const price = parseFloat(cb.getAttribute('data-price'));
                selectedModIds.push(id);
                selectedModDetails.push({ id, name, price });
                modifiersPrice += price;
            });

            const prodId = activeModifiersProduct.id;
            const existingIndex = findCartItemIndex(prodId, selectedModIds);

            if (existingIndex > -1) {
                cart[existingIndex].quantity += 1;
            } else {
                cart.push({
                    product_id: prodId,
                    name: activeModifiersProduct.name,
                    price: parseFloat(activeModifiersProduct.price),
                    quantity: 1,
                    modifiers: selectedModIds,
                    modifier_details: selectedModDetails,
                    special_notes: ''
                });
            }

            showToast(`${activeModifiersProduct.name} ditambahkan ke keranjang`);
            closeModal('modifier-modal');
            saveCart();
            activeModifiersProduct = null;
        }

        // Close modal helper
        function closeModal(id) {
            document.getElementById(id).style.display = 'none';
        }

        // Open specific modal helper
        function openCheckoutModal() {
            if (cart.length === 0) return;

            const modal = document.getElementById('checkout-modal');
            const itemsList = document.getElementById('checkout-items-list');
            
            let html = '';
            let subtotal = 0;

            cart.forEach((item, index) => {
                // Calculate item price including modifiers
                let singleItemTotal = item.price;
                let modsText = '';
                if (item.modifier_details && item.modifier_details.length > 0) {
                    modsText = item.modifier_details.map(m => {
                        singleItemTotal += m.price;
                        return escapeHtml(m.name);
                    }).join(', ');
                }

                const lineTotal = singleItemTotal * item.quantity;
                subtotal += lineTotal;
                const safeNotes = escapeHtml(item.special_notes || '');

                html += `
                    <div class="checkout-item">
                        <div class="checkout-item-details" style="width: 70%;">
                            <span class="checkout-item-name">${escapeHtml(item.name)} (${item.quantity}x)</span>
                            ${modsText ? `<span class="checkout-item-mods">+ ${modsText}</span>` : ''}
                            <div style="margin-top: 6px;">
                                <input type="text" class="form-control" placeholder="Catatan khusus (misal: Tanpa daun bawang)" 
                                       value="${safeNotes}" 
                                       style="padding: 4px 8px; font-size: 0.75rem;" 
                                       onchange="updateItemNotes(${index}, this.value)">
                            </div>
                        </div>
                        <div style="text-align: right; width: 30%;">
                            <span class="checkout-item-price">Rp ${formatNumber(lineTotal)}</span>
                            <div style="margin-top: 6px; display: flex; justify-content: flex-end; gap: 8px;">
                                <button type="button" class="btn-qty" onclick="changeQtyInCheckout(${index}, -1)" style="width: 24px; height: 24px; border: 1px solid var(--border); border-radius: 4px;">-</button>
                                <button type="button" class="btn-qty" onclick="changeQtyInCheckout(${index}, 1)" style="width: 24px; height: 24px; border: 1px solid var(--border); border-radius: 4px;">+</button>
                            </div>
                        </div>
                    </div>
                `;
            });

            itemsList.innerHTML = html;
            document.getElementById('checkout-subtotal').innerText = `Rp ${formatNumber(subtotal)}`;
            document.getElementById('checkout-grand-total').innerText = `Rp ${formatNumber(subtotal)}`;

            modal.style.display = 'flex';
        }

        // Change quantity directly in the checkout modal
        function changeQtyInCheckout(index, change) {
            cart[index].quantity += change;
            if (cart[index].quantity <= 0) {
                cart.splice(index, 1);
            }
            saveCart();
            if (cart.length === 0) {
                closeModal('checkout-modal');
            } else {
                openCheckoutModal(); // Refresh modal
            }
        }

        // Update item notes in cart
        function updateItemNotes(index, notes) {
            cart[index].special_notes = notes;
            localStorage.setItem('cart', JSON.stringify(cart));
        }

        // Select Payment Method (toggle visual status)
        function selectPaymentMethod(method) {
            selectedPayment = method;
            document.getElementById('pay-cash').classList.toggle('active', method === 'Cash');
            document.getElementById('pay-qris').classList.toggle('active', method === 'QRIS Manual');
        }

        // Format number helper
        function formatNumber(num) {
            return parseFloat(num).toLocaleString('id-ID');
        }

        // Update all UI components relating to the cart
        function updateCartUI() {
            let totalQty = 0;
            let grandTotal = 0;

            cart.forEach(item => {
                totalQty += item.quantity;
                let itemCost = item.price;
                if (item.modifier_details) {
                    item.modifier_details.forEach(m => itemCost += m.price);
                }
                grandTotal += (itemCost * item.quantity);
            });

            // Update floating cart display
            const cartBar = document.getElementById('floating-cart');
            if (totalQty > 0) {
                cartBar.style.display = 'block';
                document.getElementById('cart-count-label').innerText = `${totalQty} Item`;
                document.getElementById('cart-total-label').innerText = `Rp ${formatNumber(grandTotal)}`;
            } else {
                cartBar.style.display = 'none';
            }

            // Update item counts on individual product cards
            // First reset all quantity badges or actions
            @foreach($categories as $category)
                @foreach($category->products as $product)
                    (function() {
                        const actionContainer = document.getElementById("product-action-{{ $product->id }}");
                        if (!actionContainer) return;
                        
                        // Find this product's aggregate qty in cart
                        let prodQty = 0;
                        cart.forEach(item => {
                            if (item.product_id === {{ $product->id }}) {
                                prodQty += item.quantity;
                            }
                        });

                        if (prodQty > 0) {
                            actionContainer.innerHTML = `
                                <div class="qty-control">
                                    <button class="btn-qty" onclick='changeProductQty({{ $product->id }}, -1, @json($product->name), {{ $product->price }}, @json($category->category_name))'>-</button>
                                    <span class="qty-val">${prodQty}</span>
                                    <button class="btn-qty" onclick='changeProductQty({{ $product->id }}, 1, @json($product->name), {{ $product->price }}, @json($category->category_name))'>+</button>
                                </div>
                            `;
                        } else {
                            actionContainer.innerHTML = `
                                <button class="btn-add" onclick='handleProductAdd({{ $product->id }}, @json($product->name), {{ $product->price }}, @json($category->category_name))'>
                                    Tambah
                                </button>
                            `;
                        }
                    })();
                @endforeach
            @endforeach
        }

        // Change quantity of a product from main list (takes into account item with no modifiers)
        function changeProductQty(productId, change, name, price, categoryName) {
            // Find item without modifiers
            const idx = findCartItemIndex(productId, []);
            if (idx > -1) {
                cart[idx].quantity += change;
                if (cart[idx].quantity <= 0) {
                    cart.splice(idx, 1);
                }
            } else if (change > 0) {
                // If it doesn't exist, we call handleProductAdd to allow modifiers choosing or direct adding
                handleProductAdd(productId, name, price, categoryName);
                return;
            }
            saveCart();
        }

        // Submit checkout form via Fetch API
        function submitOrder(e) {
            e.preventDefault();

            if (cart.length === 0) {
                showToast("Keranjang belanja Anda kosong.");
                return;
            }

            const nameInput = document.getElementById('customer_name').value.trim();
            const phoneInput = document.getElementById('customer_phone').value.trim();
            
            if (!nameInput || !phoneInput) {
                showToast("Mohon lengkapi nama dan nomor HP.");
                return;
            }

            // Disable submit button during processing
            const submitBtn = document.getElementById('btn-submit-order');
            submitBtn.disabled = true;
            submitBtn.innerText = 'Mengirim Pesanan...';

            const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            
            // Prepare payload
            const payload = {
                merchant_id: "{{ $merchant->id }}",
                table_id: "{{ $table->id }}",
                customer_name: nameInput,
                customer_phone: phoneInput,
                payment_method: selectedPayment,
                cart: JSON.stringify(cart)
            };

            fetch("{{ route('order.checkout') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify(payload)
            })
            .then(response => response.json().then(data => ({ status: response.status, body: data })))
            .then(({ status, body }) => {
                if (status === 200 && body.success) {
                    // Success: Clear cart and redirect
                    localStorage.removeItem('cart');
                    showToast("Pesanan berhasil dikirim!");
                    setTimeout(() => {
                        window.location.href = body.redirect_url;
                    }, 1000);
                } else {
                    showToast(body.message || "Terjadi kesalahan saat memproses pesanan.");
                    submitBtn.disabled = false;
                    submitBtn.innerText = 'Kirim & Tempatkan Pesanan';
                }
            })
            .catch(error => {
                console.error('Checkout error:', error);
                showToast("Gagal terhubung ke server. Silakan coba lagi.");
                submitBtn.disabled = false;
                submitBtn.innerText = 'Kirim & Tempatkan Pesanan';
            });
        }
    </script>
</body>
</html>
