# Pembagian Tugas Presentasi - File `app/` & `resources/`


### Orang 1 — Customer Logic & Menu Models
**Topik: Alur pelanggan (menampilkan menu, proses checkout, status order) beserta model data produk/menu.**

| File | Baris | Fungsi |
|------|-------|--------|
| `app/Http/Controllers/CustomerController.php` | 208 | Controller utama customer: `menu()`, `checkout()`, `orderStatus()` |
| `app/Models/Merchant.php` | 27 | Model merchant (relasi ke categories, modifiers, tables) |
| `app/Models/Category.php` | 23 | Model kategori menu (relasi ke merchant & products) |
| `app/Models/Product.php` | 31 | Model produk (harga, ketersediaan, rekomendasi) |
| `app/Models/Modifier.php` | 21 | Model modifier/tambahan (topping, dll) |

**Total: ~310 baris**

**Poin presentasi:**
- Bagaimana menu digital ditampilkan ke customer (fetch kategori + produk)
- Proses checkout: validasi, pembuatan order, kalkulasi harga server-side
- Halaman tracking status pesanan real-time
- Relasi antar model: Merchant → Category → Product, Merchant → Modifier

---

### Orang 2 — Staff Logic, API & Routing
**Topik: Sistem login staf, API operasi dapur/kasir, dan konfigurasi routing seluruh aplikasi.**

| File | Baris | Fungsi |
|------|-------|--------|
| `app/Http/Controllers/StaffController.php` | 87 | Login/logout staf, render dashboard & halaman kelola menu |
| `app/Http/Controllers/StaffApiController.php` | 144 | API JSON: `getOrders()`, `updateStatus()`, `markAsPaid()`, `toggleProductAvailability()` |
| `routes/web.php` | 36 | Semua routing aplikasi (public, auth, API) |

**Total: ~267 baris**

**Poin presentasi:**
- Mekanisme autentikasi staf (Laravel Auth)
- Alur API dashboard: polling order, update status (Pending → Preparing → Completed)
- Konfirmasi pembayaran dan logika pembebasan meja
- Toggle ketersediaan produk dari sisi staf
- Struktur routing: customer routes (public) vs staff routes (protected middleware auth)

---

### Orang 3 — Order/Transaction Models & User
**Topik: Lapisan data transaksi - bagaimana order, item pesanan, modifier, pembayaran, dan meja direpresentasikan di database.**

| File | Baris | Fungsi |
|------|-------|--------|
| `app/Models/Order.php` | 40 | Model order (relasi ke table, items, payment) |
| `app/Models/OrderItem.php` | 39 | Model item pesanan (relasi ke order, product, modifiers) |
| `app/Models/OrderItemModifier.php` | 32 | Model pivot modifier per item (harga snapshot) |
| `app/Models/Payment.php` | 27 | Model pembayaran (amount, method, paid_at) |
| `app/Models/Table.php` | 23 | Model meja (status: Available/Occupied) |
| `app/Models/User.php` | 33 | Model user/staf (autentikasi Laravel) |

**Total: ~194 baris**

**Poin presentasi:**
- Diagram relasi: Order → OrderItem → OrderItemModifier, Order → Payment, Order → Table
- Lifecycle status order: Pending → Preparing → Completed
- Lifecycle pembayaran: Pending → Paid (paid_at terisi)
- Logika meja: otomatis "Occupied" saat order, kembali "Available" saat selesai + lunas
- Penggunaan `$fillable`, `$casts`, dan Eloquent relationships (HasMany, BelongsTo, HasOne)

---

## Tim Resources (2 Orang)

### Orang 4 — Customer Views (Menu & Status)
**Topik: Tampilan UI customer - katalog menu digital, keranjang belanja, modal checkout, dan halaman tracking pesanan.**

| File | Baris | Fungsi |
|------|-------|--------|
| `resources/views/customer/menu.blade.php` | 625 | Katalog menu + cart + modifier modal + checkout modal + JavaScript logic |
| `resources/views/customer/status.blade.php` | 177 | Halaman tracking status pesanan (progress bar + auto-refresh) |

**Total: ~802 baris**

**Poin presentasi:**
- Struktur HTML: header, category tabs, product grid, floating cart, modals
- JavaScript cart management: localStorage, add/remove item, modifier selection
- Checkout flow: form customer info, pilih payment method, submit via Fetch API
- Halaman status: progress steps (Diterima → Dimasak → Selesai), detail transaksi
- Auto-refresh setiap 10 detik untuk sinkronisasi status dari server

---

### Orang 5 — Staff Views (Dashboard, Login, Menu Management)
**Topik: Tampilan UI internal staf - login, kanban board dapur/kasir, dan halaman kelola ketersediaan menu.**

| File | Baris | Fungsi |
|------|-------|--------|
| `resources/views/staff/dashboard.blade.php` | 382 | Kanban board 3 kolom (Pending/Preparing/Completed) + polling + aksi |
| `resources/views/staff/login.blade.php` | 51 | Form login staf |
| `resources/views/staff/menu_manage.blade.php` | 153 | Tabel produk + toggle switch ketersediaan |

**Total: ~586 baris**

**Poin presentasi:**
- Login page: form validation, error display, CSRF protection
- Dashboard kanban: 3 lane (Menunggu, Dimasak, Selesai) dengan card per order
- Polling otomatis setiap 5 detik via Fetch API
- Aksi kartu: "Mulai Masak", "Sajikan", "Confirm Bayar"
- Halaman menu management: tabel produk dengan toggle switch ketersediaan real-time
- Toast notification system untuk feedback aksi

---

## Ringkasan Visual

```
┌─────────────────────────────────────────────────────────┐
│                    TIM APP (3 Orang)                     │
├───────────────┬───────────────────┬─────────────────────┤
│   Orang 1     │     Orang 2       │      Orang 3        │
│ Customer +    │ Staff + API +     │ Order/Transaction   │
│ Menu Models   │ Routes            │ Models + User       │
│ (~310 baris)  │ (~267 baris)      │ (~194 baris)        │
└───────────────┴───────────────────┴─────────────────────┘

┌─────────────────────────────────────────────────────────┐
│                 TIM RESOURCES (2 Orang)                  │
├────────────────────────────┬────────────────────────────┤
│         Orang 4            │         Orang 5            │
│   Customer Views           │      Staff Views           │
│ (Menu + Status)            │ (Dashboard + Login + Menu) │
│ (~802 baris)               │ (~586 baris)               │
└────────────────────────────┴────────────────────────────┘
```

## Catatan Pembagian
- **Orang 1 & Orang 4** saling melengkapi (backend customer ↔ frontend customer)
- **Orang 2 & Orang 5** saling melengkapi (backend staff ↔ frontend staff)
- **Orang 3** menjadi penghubung dengan menjelaskan struktur data yang dipakai semua bagian
- File yang di-skip (kosong/default): `Controller.php`, `AppServiceProvider.php`, `welcome.blade.php`, `resources/css/app.css`, `resources/js/app.js`
