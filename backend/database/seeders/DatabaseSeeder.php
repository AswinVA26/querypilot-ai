<?php

namespace Database\\Seeders;

use App\\Models\\User;
use Illuminate\\Database\\Seeder;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Facades\\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::updateOrCreate(
            ['email' => 'demo@example.com'],
            [
                'name' => 'QueryPilot Demo',
                'password' => Hash::make('QueryPilot@123'),
            ]
        );

        $workspaceId = DB::table('workspaces')->where('user_id', $user->id)->value('id');
        if (!$workspaceId) {
            $workspaceId = DB::table('workspaces')->insertGetId([
                'user_id' => $user->id,
                'name' => 'Sample Sales Analytics',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $customers = [
            [1, 'Arun Kumar', 'arun@example.com', 'Chennai', '2025-01-12'],
            [2, 'Priya Nair', 'priya@example.com', 'Coimbatore', '2025-02-08'],
            [3, 'Rahul Das', 'rahul@example.com', 'Bengaluru', '2025-03-15'],
            [4, 'Meena Raj', 'meena@example.com', 'Madurai', '2025-04-21'],
            [5, 'Karthik S', 'karthik@example.com', 'Chennai', '2025-05-03'],
        ];
        foreach ($customers as [$id, $name, $email, $city, $joined]) {
            DB::table('customers')->updateOrInsert(['id' => $id], [
                'name' => $name, 'email' => $email, 'city' => $city,
                'joined_at' => $joined, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $products = [
            [1, 'Wireless Mouse', 'Electronics', 799.00, 45],
            [2, 'Mechanical Keyboard', 'Electronics', 2499.00, 20],
            [3, 'Office Chair', 'Furniture', 6499.00, 12],
            [4, 'USB-C Hub', 'Accessories', 1499.00, 30],
            [5, 'Monitor 24 inch', 'Electronics', 10999.00, 8],
        ];
        foreach ($products as [$id, $name, $category, $price, $stock]) {
            DB::table('products')->updateOrInsert(['id' => $id], [
                'name' => $name, 'category' => $category, 'price' => $price,
                'stock' => $stock, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $orders = [
            [1, 1, '2025-06-01', 'completed', 3298.00],
            [2, 2, '2025-06-03', 'completed', 6499.00],
            [3, 3, '2025-06-10', 'shipped', 10999.00],
            [4, 1, '2025-07-02', 'completed', 799.00],
            [5, 4, '2025-07-08', 'completed', 1499.00],
            [6, 5, '2025-07-12', 'pending', 2499.00],
            [7, 2, '2025-08-04', 'completed', 12998.00],
            [8, 3, '2025-08-17', 'cancelled', 1499.00],
        ];
        foreach ($orders as [$id, $customerId, $date, $status, $total]) {
            DB::table('orders')->updateOrInsert(['id' => $id], [
                'customer_id' => $customerId, 'order_date' => $date,
                'status' => $status, 'total_amount' => $total,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $items = [
            [1, 1, 2, 799.00], [1, 2, 1, 2499.00],
            [2, 3, 1, 6499.00], [3, 5, 1, 10999.00],
            [4, 1, 1, 799.00], [5, 4, 1, 1499.00],
            [6, 2, 1, 2499.00], [7, 3, 2, 6499.00],
            [8, 4, 1, 1499.00],
        ];
        foreach ($items as $index => [$orderId, $productId, $quantity, $unitPrice]) {
            DB::table('order_items')->updateOrInsert(
                ['order_id' => $orderId, 'product_id' => $productId],
                ['quantity' => $quantity, 'unit_price' => $unitPrice, 'created_at' => now(), 'updated_at' => now()]
            );
        }
    }
}
