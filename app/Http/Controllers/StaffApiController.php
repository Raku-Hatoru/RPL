<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\Table;
use Illuminate\Http\Request;
use Carbon\Carbon;

class StaffApiController extends Controller
{
    /**
     * Fetch all active orders for the dashboard queue.
     */
    public function getOrders()
    {
        // Retrieve orders that are Pending, Preparing, or Completed today (last 12 hours)
        $orders = Order::with(['table', 'items.product', 'items.orderItemModifiers.modifier', 'payment'])
            ->where(function ($query) {
                $query->whereIn('status', ['Pending', 'Preparing'])
                    ->orWhere(function ($query) {
                        $query->where('status', 'Completed')
                            ->where('updated_at', '>=', Carbon::now()->subHours(12));
                    });
            })
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(function (Order $order) {
                $orderData = $order->toArray();

                if (!$order->payment) {
                    $orderData['payment'] = [
                        'id' => null,
                        'order_id' => $order->id,
                        'amount' => $order->total_price,
                        'payment_method' => 'Belum tercatat',
                        'paid_at' => null,
                        'is_missing' => true,
                    ];
                }

                return $orderData;
            });

        return response()->json([
            'success' => true,
            'orders' => $orders
        ]);
    }

    /**
     * Update order lifecycle status.
     */
    public function updateStatus(Request $request, Order $order)
    {
        $request->validate([
            'status' => 'required|in:Pending,Preparing,Completed'
        ]);

        $status = $request->status;
        $order->status = $status;
        $order->save();
        $order->loadMissing('payment');

        // If completed and payment is paid, make the table available again
        if ($status === 'Completed' && $order->payment && $order->payment->paid_at !== null) {
            $table = Table::find($order->table_id);
            if ($table) {
                $table->status = 'Available';
                $table->save();
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Status pesanan #' . $order->id . ' diperbarui menjadi ' . $status,
            'status' => $status
        ]);
    }

    /**
     * Mark order payment as confirmed/paid.
     */
    public function markAsPaid(Request $request, Order $order)
    {
        $payment = $order->payment()->firstOrCreate(
            [],
            [
                'amount' => $order->total_price,
                'payment_method' => $request->input('payment_method', 'Cash'),
                'paid_at' => null,
            ]
        );

        if (!$payment->amount || $payment->amount <= 0) {
            $payment->amount = $order->total_price;
        }

        if (!$payment->payment_method) {
            $payment->payment_method = 'Cash';
        }

        // Mark payment as paid
        $payment->paid_at = Carbon::now();
        $payment->save();

        // Update payment status on order items
        $order->items()->update(['payment_status' => 'Paid']);

        // Free the table only after the kitchen/service lifecycle is complete.
        if ($order->status === 'Completed') {
            $table = Table::find($order->table_id);
            if ($table) {
                $table->status = 'Available';
                $table->save();
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Pembayaran pesanan #' . $order->id . ' berhasil dikonfirmasi.',
            'paid_at' => $payment->paid_at->toDateTimeString()
        ]);
    }

    /**
     * Toggle product availability.
     */
    public function toggleProductAvailability(Request $request, Product $product)
    {
        $product->is_available = !$product->is_available;
        $product->save();

        $statusStr = $product->is_available ? 'Tersedia' : 'Habis';

        return response()->json([
            'success' => true,
            'message' => "Status menu '" . $product->name . "' diubah menjadi " . $statusStr,
            'is_available' => $product->is_available
        ]);
    }
}
