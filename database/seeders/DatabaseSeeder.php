<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Merchant;
use App\Models\Category;
use App\Models\Product;
use App\Models\Modifier;
use App\Models\Table;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Create Default Staff User
        User::create([
            'name' => 'Staff Mie Ayam',
            'email' => 'staff@mieayam.com',
            'password' => Hash::make('password'),
        ]);

        // 2. Create Merchant
        $merchant = Merchant::create([
            'app_id' => 'pak-raden',
            'name' => 'Mie Ayam Pak Raden',
            'address' => 'Jl. Kaliurang KM 5, Yogyakarta',
        ]);

        // 3. Create Categories
        $catMie = Category::create([
            'merchant_id' => $merchant->id,
            'category_name' => 'Mie Ayam',
        ]);

        $catMinuman = Category::create([
            'merchant_id' => $merchant->id,
            'category_name' => 'Minuman',
        ]);

        $catEkstra = Category::create([
            'merchant_id' => $merchant->id,
            'category_name' => 'Ekstra/Tambahan',
        ]);

        // 4. Create Products
        Product::create([
            'category_id' => $catMie->id,
            'name' => 'Mie Ayam Biasa',
            'price' => 12000.00,
            'image_url' => 'https://images.unsplash.com/photo-1569718212165-3a8278d5f624?w=500&auto=format&fit=crop&q=60&ixlib=rb-4.0.3',
            'is_recommended' => true,
            'description' => 'Mie ayam lezat dengan topping ayam semur manis gurih dan kuah kaldu segar.',
            'is_available' => true,
        ]);

        Product::create([
            'category_id' => $catMie->id,
            'name' => 'Mie Ayam Bakso',
            'price' => 15000.00,
            'image_url' => 'https://images.unsplash.com/photo-1585032226651-759b368d7246?w=500&auto=format&fit=crop&q=60&ixlib=rb-4.0.3',
            'is_recommended' => true,
            'description' => 'Mie ayam dengan topping ayam semur gurih ditambah 2 butir bakso sapi kenyal.',
            'is_available' => true,
        ]);

        Product::create([
            'category_id' => $catMie->id,
            'name' => 'Mie Ayam Pangsit',
            'price' => 14000.00,
            'image_url' => 'https://images.unsplash.com/photo-1612966608967-312ba599102e?w=500&auto=format&fit=crop&q=60&ixlib=rb-4.0.3',
            'is_recommended' => false,
            'description' => 'Mie ayam spesial disajikan dengan pangsit rebus lembut isi ayam cincang.',
            'is_available' => true,
        ]);

        Product::create([
            'category_id' => $catMinuman->id,
            'name' => 'Es Teh Manis',
            'price' => 3000.00,
            'image_url' => 'https://images.unsplash.com/photo-1556679343-c7306c1976bc?w=500&auto=format&fit=crop&q=60&ixlib=rb-4.0.3',
            'is_recommended' => false,
            'description' => 'Es teh manis segar pelepas dahaga.',
            'is_available' => true,
        ]);

        Product::create([
            'category_id' => $catMinuman->id,
            'name' => 'Es Jeruk',
            'price' => 4000.00,
            'image_url' => 'https://images.unsplash.com/photo-1513558161293-cdaf765ed2fd?w=500&auto=format&fit=crop&q=60&ixlib=rb-4.0.3',
            'is_recommended' => false,
            'description' => 'Es jeruk peras dari jeruk lokal asli yang manis segar.',
            'is_available' => true,
        ]);

        Product::create([
            'category_id' => $catEkstra->id,
            'name' => 'Kerupuk Kaleng',
            'price' => 1000.00,
            'image_url' => 'https://images.unsplash.com/photo-1626132647523-66f5bf380027?w=500&auto=format&fit=crop&q=60&ixlib=rb-4.0.3',
            'is_recommended' => false,
            'description' => 'Kerupuk putih renyah pelengkap makan mie ayam.',
            'is_available' => true,
        ]);

        // 5. Create Modifiers
        Modifier::create([
            'merchant_id' => $merchant->id,
            'name' => 'Ekstra Ceker',
            'price' => 2000.00,
        ]);

        Modifier::create([
            'merchant_id' => $merchant->id,
            'name' => 'Ekstra Bakso (2 pcs)',
            'price' => 3000.00,
        ]);

        Modifier::create([
            'merchant_id' => $merchant->id,
            'name' => 'Pangsit Goreng (2 pcs)',
            'price' => 2000.00,
        ]);

        // 6. Create Tables
        for ($i = 1; $i <= 5; $i++) {
            Table::create([
                'table_number' => (string) $i,
                'status' => 'Available',
                'merchant_id' => $merchant->id,
            ]);
        }
    }
}
