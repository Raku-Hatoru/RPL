<?php

namespace App\Http\Controllers;

use App\Models\Merchant;
use App\Models\Category;
use App\Models\Product;
use App\Models\Modifier;
use App\Models\Table;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemModifier;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CustomerController extends Controller
{
    /**
     * Display the digital menu catalog.
     */
    public function menu($app_id, $tableNumber, $mode)
    {
        $merchant = Merchant::where('app_id', $app_id)->firstOrFail();
        $table = Table::where('merchant_id', $merchant->id)
            ->where('table_number', $tableNumber)
            ->firstOrFail();

        $categories = Category::where('merchant_id', $merchant->id)
            ->with(['products' => function($query) {
                $query->orderBy('is_recommended', 'desc');
            }])
            ->get();

        $modifiers = Modifier::where('merchant_id', $merchant->id)->get();

        return view('customer.menu', compact('merchant', 'table', 'mode', 'categories', 'modifiers'));
    }

    /**
     * Handle the guest checkout form submission.
     */
    public function checkout(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'merchant_id' => 'required|exists:merchants,id',
            'table_id' => 'required|exists:tables,id',
            'customer_name' => 'required|string|max:255',
            'customer_phone' => 'required|string|max:20',
            'payment_method' => 'required|in:Cash,QRIS Manual',
            'cart' => 'required|json',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal: ' . implode(', ', $validator->errors()->all()),
            ], 422);
        }

        $cartItems = json_decode($request->cart, true);
        if (!is_array($cartItems) || empty($cartItems)) {
            return response()->json([
                'success' => false,
                'message' => 'Keranjang belanja kosong!',
            ], 400);
        }

        try {
            DB::beginTransaction();

            $merchant = Merchant::findOrFail($request->merchant_id);
            $table = Table::where('id', $request->table_id)
                ->where('merchant_id', $merchant->id)
                ->firstOrFail();

            // Create base order record
            $order = Order::create([
                'table_id' => $table->id,
                'order_mode' => 'Dine-in',
                'total_price' => 0, // Recalculated below
                'status' => 'Pending',
                'customer_name' => strip_tags(trim($request->customer_name)),
                'customer_phone' => strip_tags(trim($request->customer_phone)),
            ]);

            $totalPrice = 0;
            $createdItems = 0;

            foreach ($cartItems as $item) {
                if (!isset($item['product_id'], $item['quantity'])) {
                    throw new \Exception('Data item pesanan tidak lengkap.');
                }

                // Fetch product from DB to validate availability and pricing
                $product = Product::where('id', $item['product_id'])
                    ->whereHas('category', function ($query) use ($merchant) {
                        $query->where('merchant_id', $merchant->id);
                    })
                    ->where('is_available', true)
                    ->first();

                if (!$product) {
                    throw new \Exception("Produk '" . ($item['name'] ?? 'Tidak Diketahui') . "' tidak tersedia atau tidak aktif.");
                }

                $quantity = intval($item['quantity']);
                if ($quantity <= 0) {
                    continue;
                }

                // Create Order Item
                $orderItem = OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'unit_price' => $product->price,
                    'special_notes' => isset($item['special_notes']) ? strip_tags(trim($item['special_notes'])) : null,
                    'payment_status' => 'Pending',
                ]);
                $createdItems++;

                $itemSubtotal = $product->price;

                // Handle Modifiers
                if (!empty($item['modifiers']) && is_array($item['modifiers'])) {
                    foreach ($item['modifiers'] as $modId) {
                        $modifier = Modifier::where('id', $modId)
                            ->where('merchant_id', $merchant->id)
                            ->first();

                        if ($modifier) {
                            OrderItemModifier::create([
                                'order_item_id' => $orderItem->id,
                                'modifier_id' => $modifier->id,
                                'price' => $modifier->price,
                            ]);
                            $itemSubtotal += $modifier->price;
                        }
                    }
                }

                $totalPrice += ($itemSubtotal * $quantity);
            }

            if ($createdItems === 0 || $totalPrice <= 0) {
                throw new \Exception('Keranjang belanja kosong atau jumlah item tidak valid.');
            }

            // Update order with secure server-side total
            $order->update(['total_price' => $totalPrice]);

            // Create Payment
            Payment::create([
                'order_id' => $order->id,
                'amount' => $totalPrice,
                'payment_method' => $request->payment_method,
                'paid_at' => null, // Staf updates payment
            ]);

            // Mark table as Occupied
            $table->update(['status' => 'Occupied']);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Pesanan berhasil dikirim!',
                'redirect_url' => route('customer.order_status', [
                    'app_id' => $merchant->app_id,
                    'tableNumber' => $table->table_number,
                    'mode' => 'dine-in',
                    'order' => $order->id
                ]),
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal memproses pesanan: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display the real-time order status tracking page.
     */
    public function orderStatus($app_id, $tableNumber, $mode, Order $order)
    {
        $merchant = Merchant::where('app_id', $app_id)->firstOrFail();
        $table = Table::where('merchant_id', $merchant->id)
            ->where('table_number', $tableNumber)
            ->firstOrFail();

        // Ensure order belongs to this table
        if ($order->table_id !== $table->id) {
            abort(404);
        }

        // Load items, product details, and selected modifiers
        $order->load(['items.product', 'items.orderItemModifiers.modifier', 'payment']);

        return view('customer.status', compact('merchant', 'table', 'mode', 'order'));
    }
}
