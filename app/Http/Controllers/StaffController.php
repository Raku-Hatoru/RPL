<?php

namespace App\Http\Controllers;

use App\Models\Merchant;
use App\Models\Product;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StaffController extends Controller
{
    /**
     * Show the staff login page.
     */
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('staff.dashboard');
        }
        return view('staff.login');
    }

    /**
     * Handle staff login request.
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if (Auth::attempt($credentials, $request->has('remember'))) {
            $request->session()->regenerate();
            return redirect()->route('staff.dashboard');
        }

        return back()->withErrors([
            'email' => 'Email atau password yang Anda masukkan salah.',
        ])->onlyInput('email');
    }

    /**
     * Log the staff user out.
     */
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /**
     * Display the kitchen queue dashboard.
     */
    public function dashboard()
    {
        // Load initial data - dashboard will also poll via API
        $merchant = Merchant::first(); // Assuming single merchant for simplicity
        return view('staff.dashboard', compact('merchant'));
    }

    /**
     * Display the product availability toggling page.
     */
    public function menu()
    {
        $merchant = Merchant::first();
        if (!$merchant) {
            abort(404, 'Merchant tidak ditemukan. Silakan jalankan seeder terlebih dahulu.');
        }

        // Fetch products grouped by category
        $products = Product::with('category')
            ->whereHas('category', function($query) use ($merchant) {
                $query->where('merchant_id', $merchant->id);
            })
            ->get();

        return view('staff.menu_manage', compact('merchant', 'products'));
    }
}
