<?php

namespace Database\Seeders;

use App\Models\ProductSize;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\SupplierReturn;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Sample parties and purchases for development, bought from the sample
 * products. Does nothing once there are parties or without those products.
 */
class SamplePurchasesSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::whereRelation('role', 'key', 'owner')->first();
        $sizes = ProductSize::with('product')->get()->keyBy(fn (ProductSize $size) => trim("{$size->product->code} {$size->name}"));
        $needed = ['SH-025 40', 'SH-025 41', 'SH-025 42', 'SW-018 M', 'SW-018 L', 'SW-019 32'];

        if (! $owner || Supplier::exists() || ! $sizes->has($needed)) {
            return;
        }

        $line = fn (string $item, int $quantity, int $cost) => ['size_id' => $sizes[$item]->id, 'quantity' => $quantity, 'unit_cost' => $cost];

        DB::transaction(function () use ($owner, $line) {
            Supplier::create(['name' => 'Sialkot Sports Traders', 'phone' => '0300 5550101', 'address' => 'Sialkot', 'opening_balance' => 35000]);
            Supplier::create(['name' => 'Hall Road Sportswear', 'phone' => '0321 5550102', 'address' => 'Hall Road, Lahore']);

            $shoes = Purchase::record($owner, [
                'supplier' => 'Sialkot Sports Traders', 'supplier_invoice' => 'B-4821', 'received_on' => today()->subDays(9)->toDateString(),
                'items' => [$line('SH-025 40', 4, 4600), $line('SH-025 41', 4, 4600), $line('SH-025 42', 6, 4600)],
                'bilti' => 1800, 'bilti_number' => '20418', 'bilti_paid_from' => 'Cash', 'paid' => 30000, 'paid_from' => 'Bank',
            ]);
            Purchase::record($owner, [
                'supplier' => 'Hall Road Sportswear', 'supplier_invoice' => 'HR-310', 'received_on' => today()->subDays(4)->toDateString(),
                'items' => [$line('SW-018 M', 10, 900), $line('SW-018 L', 10, 900), $line('SW-019 32', 8, 1200)],
                'bilti' => 650, 'bilti_paid_from' => Purchase::PARTY, 'paid' => 28250, 'paid_from' => 'Cash',
            ]);
            SupplierReturn::record($owner, $shoes, [
                'returned_on' => today()->subDays(2)->toDateString(), 'refund_to' => null, 'note' => 'Stitching open',
                'items' => [['id' => $shoes->items()->value('id'), 'quantity' => 1]],
            ]);
        });
    }
}
