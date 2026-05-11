<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds realistic data for ACG Auto Supply (alexander.gordo@gosevia.com, org_id 11).
 *
 * Run:  php artisan db:seed --class=AcgAutoSupplySeeder
 */
class AcgAutoSupplySeeder extends Seeder
{
    private Carbon $now;
    private int $orgId;
    private int $invoiceSeq = 0;

    public function run(): void
    {
        $this->now = Carbon::now();

        // Find the org
        $org = DB::table('orgs')->where('name', 'ACG Auto Supply')->first();
        if (! $org) {
            $this->command->error('ACG Auto Supply org not found. Please create the account first.');
            return;
        }
        $this->orgId = $org->id;

        // Check if data already exists
        $existingItems = DB::table('inventory')->where('org_id', $this->orgId)->count();
        if ($existingItems > 0) {
            if (! $this->command->confirm("ACG Auto Supply already has {$existingItems} inventory items. Wipe and re-seed?", false)) {
                $this->command->warn('Aborted.');
                return;
            }
            // Clean existing data in correct order (foreign keys)
            DB::table('invoice_lines')
                ->whereIn('invoice_id', DB::table('invoices')->where('org_id', $this->orgId)->pluck('id'))
                ->delete();
            DB::table('inventory_movements')->where('org_id', $this->orgId)->delete();
            DB::table('invoices')->where('org_id', $this->orgId)->delete();
            DB::table('inventory')->where('org_id', $this->orgId)->delete();
            DB::table('clients')->where('org_id', $this->orgId)->delete();
            $this->command->info('Cleaned existing data.');
        }

        DB::beginTransaction();
        try {
            $clientIds    = $this->seedClients();
            $inventoryMap = $this->seedInventory();
            $this->seedInvoices($clientIds, $inventoryMap);
            $this->seedInventoryMovements($inventoryMap);

            DB::commit();
            $this->printSummary();
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->command->error("Failed: {$e->getMessage()}");
            throw $e;
        }
    }

    // ─── Clients ─────────────────────────────────────────────
    private function seedClients(): array
    {
        $clients = [
            ['Toyota Marikina',               'parts@toyotamarikina.ph',       '+63 917 234 5678'],
            ['Honda Cars Fairview',           'service@hondafairview.ph',      '+63 918 345 6789'],
            ['Mitsubishi Motors Cainta',      'fleet@mitsubishicainta.ph',     '+63 919 456 7890'],
            ['Hyundai Pasig',                 'spares@hyundaipasig.ph',        '+63 920 567 8901'],
            ['Suzuki QC',                     'purchasing@suzukiqc.ph',        '+63 921 678 9012'],
            ['Isuzu Marikina',               'service@isuzumarikina.ph',      '+63 922 789 0123'],
            ['Ford Cainta',                   'parts@fordcainta.ph',           '+63 923 890 1234'],
            ['Nissan Antipolo',              'fleet@nissanantipolo.ph',       '+63 917 901 2345'],
            ['JM Automotive Repair',          'jm.autorepair@gmail.com',       '+63 918 012 3456'],
            ['Quick Fix Auto Center',         'quickfixauto@gmail.com',        '+63 919 123 4567'],
            ['Mang Tony\'s Vulcanizing',      null,                            '+63 920 234 5678'],
            ['PNP Fleet Maintenance',         'fleet@pnp.gov.ph',             '+63 921 345 6789'],
            ['LBC Express Motor Pool',        'motorpool@lbc.com.ph',          '+63 922 456 7890'],
            ['Grab Fleet Services',           'maintenance@grab.com',          '+63 923 567 8901'],
            ['Lalamove Fleet Ops',            'fleet@lalamove.com',            '+63 917 678 9012'],
        ];

        $ids = [];
        foreach ($clients as [$name, $email, $phone]) {
            $ids[] = DB::table('clients')->insertGetId([
                'org_id'     => $this->orgId,
                'name'       => $name,
                'email'      => $email,
                'phone'      => $phone,
                'created_at' => $this->now->copy()->subDays(rand(3, 30)),
                'updated_at' => $this->now,
            ]);
        }

        $this->command->info("  ✓ {$this->count($ids)} clients created");
        return $ids;
    }

    // ─── Inventory ───────────────────────────────────────────
    private function seedInventory(): array
    {
        $products = [
            // Fluids
            ['Engine Oil 5W-30 (4L)',              'ACG-EO5W4',   'Fluids',       'gal',    580.00],
            ['Engine Oil 10W-40 (4L)',             'ACG-EO10W4',  'Fluids',       'gal',    520.00],
            ['Engine Oil 5W-40 Fully Synthetic',   'ACG-EO5W40',  'Fluids',       'gal',    850.00],
            ['Brake Fluid DOT4 (500ml)',           'ACG-BF4',     'Fluids',       'btl',    180.00],
            ['Coolant Green 1L',                   'ACG-CLG1L',   'Fluids',       'btl',    150.00],
            ['ATF Fluid 1L',                       'ACG-ATF1L',   'Fluids',       'btl',    220.00],
            ['Power Steering Fluid 1L',            'ACG-PSF1L',   'Fluids',       'btl',    180.00],
            ['Windshield Washer Fluid 1L',         'ACG-WSF1L',   'Fluids',       'btl',    55.00],
            ['Gear Oil 80W-90 (1L)',               'ACG-GO80W',   'Fluids',       'btl',    195.00],

            // Filters
            ['Oil Filter Toyota (Universal)',      'ACG-OFT',     'Filters',      'pcs',    180.00],
            ['Oil Filter Honda (Universal)',        'ACG-OFH',     'Filters',      'pcs',    195.00],
            ['Oil Filter Mitsubishi (Universal)',   'ACG-OFM',     'Filters',      'pcs',    185.00],
            ['Air Filter Toyota Vios',             'ACG-AFT',     'Filters',      'pcs',    320.00],
            ['Air Filter Honda City',              'ACG-AFHC',    'Filters',      'pcs',    350.00],
            ['Cabin Filter (Universal)',           'ACG-CFLTR',   'Filters',      'pcs',    280.00],
            ['Fuel Filter (Universal)',            'ACG-FFLTR',   'Filters',      'pcs',    250.00],

            // Brakes
            ['Brake Pad Front Toyota Vios',        'ACG-BPFTV',   'Brakes',       'set',    850.00],
            ['Brake Pad Front Honda City',         'ACG-BPFHC',   'Brakes',       'set',    920.00],
            ['Brake Pad Rear (Universal)',          'ACG-BPRR',    'Brakes',       'set',    750.00],
            ['Brake Disc Front (Universal)',        'ACG-BDFR',    'Brakes',       'pcs',   1200.00],
            ['Brake Shoe Rear (Set)',              'ACG-BSRS',    'Brakes',       'set',    650.00],

            // Ignition
            ['Spark Plug NGK (Set 4)',             'ACG-SPNGK',   'Ignition',     'set',    480.00],
            ['Spark Plug Denso (Set 4)',            'ACG-SPDNS',   'Ignition',     'set',    520.00],
            ['Ignition Coil (Universal)',           'ACG-IGCL',    'Ignition',     'pcs',    650.00],

            // Electrical
            ['Car Battery 12V 45AH',               'ACG-BAT45',   'Electrical',   'pcs',   3800.00],
            ['Car Battery 12V 60AH',               'ACG-BAT60',   'Electrical',   'pcs',   4500.00],
            ['Headlight Bulb H4',                  'ACG-HBH4',    'Electrical',   'pcs',    250.00],
            ['Headlight Bulb H11 LED',             'ACG-HBH11',   'Electrical',   'pcs',    450.00],
            ['Fuse Kit Assorted',                  'ACG-FUSE',    'Electrical',   'kit',    120.00],
            ['Alternator Belt (Universal)',         'ACG-ALTB',    'Electrical',   'pcs',    380.00],

            // Tires & Wheels
            ['Tire Valve Stem (Pack 10)',           'ACG-TVS10',   'Tires',        'pack',   85.00],
            ['Tire Patch Kit',                     'ACG-TPTCH',   'Tires',        'kit',    65.00],
            ['Wheel Bearing Front',                'ACG-WBFR',    'Tires',        'pcs',    450.00],
            ['Wheel Nut Set (20pcs)',              'ACG-WNS20',   'Tires',        'set',    280.00],

            // Belts & Cooling
            ['Serpentine Belt (Universal)',         'ACG-SBLTU',   'Belts',        'pcs',    450.00],
            ['Timing Belt Kit Toyota',             'ACG-TBKT',    'Belts',        'kit',   2200.00],
            ['Radiator Hose Upper (Universal)',     'ACG-RHSU',    'Cooling',      'pcs',    280.00],
            ['Radiator Hose Lower (Universal)',     'ACG-RHSL',    'Cooling',      'pcs',    250.00],
            ['Thermostat (Universal)',              'ACG-THERM',   'Cooling',      'pcs',    350.00],
            ['Water Pump (Universal)',              'ACG-WPMP',    'Cooling',      'pcs',   1500.00],

            // Accessories & Misc
            ['Wiper Blade 22in',                   'ACG-WB22',    'Accessories',  'pcs',    280.00],
            ['Wiper Blade 16in',                   'ACG-WB16',    'Accessories',  'pcs',    220.00],
            ['Battery Terminal Clamp (Pair)',       'ACG-BTCP',    'Accessories',  'pair',   85.00],
            ['Radiator Cap',                       'ACG-RCAP',    'Accessories',  'pcs',    65.00],
            ['Engine Mount (Universal)',            'ACG-ENGM',    'Suspension',   'pcs',    950.00],
            ['Shock Absorber Front',               'ACG-SKFR',    'Suspension',   'pcs',   1800.00],
            ['Shock Absorber Rear',                'ACG-SKRR',    'Suspension',   'pcs',   1500.00],
            ['Tie Rod End',                        'ACG-TROD',    'Suspension',   'pcs',    380.00],
            ['Ball Joint Lower',                   'ACG-BJLW',    'Suspension',   'pcs',    450.00],
            ['CV Joint Boot Kit',                  'ACG-CVJB',    'Drivetrain',   'kit',    320.00],
        ];

        $total = count($products);
        // 3 items out of stock, 8 items low stock, rest healthy
        $oosCount = 3;
        $lowCount = 8;
        $profiles = array_merge(
            array_fill(0, $oosCount, 'oos'),
            array_fill(0, $lowCount, 'low'),
            array_fill(0, $total - $oosCount - $lowCount, 'ok'),
        );
        shuffle($profiles);

        $inventoryMap = [];
        foreach ($products as $idx => [$name, $sku, $category, $unit, $price]) {
            $profile = $profiles[$idx] ?? 'ok';

            [$qty, $reorder, $threshold] = match ($profile) {
                'oos'   => [0, rand(10, 25), rand(3, 8)],
                'low'   => (function () {
                    $r = rand(10, 20);
                    return [rand(1, $r), $r, rand(3, (int) max(3, $r * 0.5))];
                })(),
                default => (function () {
                    $r = rand(5, 20);
                    return [rand($r + 10, 200), $r, rand(3, 8)];
                })(),
            };

            $id = DB::table('inventory')->insertGetId([
                'org_id'              => $this->orgId,
                'name'                => $name,
                'sku'                 => $sku,
                'category'            => $category,
                'unit'                => $unit,
                'catalog_price'       => $price,
                'qty_on_hand'         => $qty,
                'reorder_level'       => $reorder,
                'low_stock_threshold' => $threshold,
                'version'             => 1,
                'created_at'          => $this->now->copy()->subDays(rand(5, 25)),
                'updated_at'          => $this->now,
            ]);

            $inventoryMap[$id] = $price;
        }

        $this->command->info("  ✓ {$total} inventory items created");
        return $inventoryMap;
    }

    // ─── Invoices ────────────────────────────────────────────
    private function seedInvoices(array $clientIds, array $inventoryMap): void
    {
        $allInvIds = array_keys($inventoryMap);
        if (empty($allInvIds) || empty($clientIds)) return;

        $makeInvoice = function (int $clientId, string $status, Carbon $invDate, Carbon $dueDate, ?string $paidAt = null)
            use ($allInvIds, $inventoryMap)
        {
            $this->invoiceSeq++;
            $number  = 'INV-' . str_pad($this->invoiceSeq, 6, '0', STR_PAD_LEFT);
            $lineCnt = rand(1, min(6, count($allInvIds)));
            $keys    = (array) array_rand($allInvIds, $lineCnt);
            $picked  = array_map(fn ($k) => $allInvIds[$k], $keys);

            $subtotal = 0;
            $lines = [];
            foreach ($picked as $invId) {
                $qty   = rand(1, 15);
                $price = $inventoryMap[$invId];
                $disc  = (rand(1, 100) <= 25) ? rand(5, 15) : 0;
                $fp    = round($price * (1 - $disc / 100), 2);
                $subtotal += $qty * $fp;

                $lines[] = [
                    'product_id'          => $invId,
                    'qty'                 => $qty,
                    'catalog_price'       => $price,
                    'final_price'         => $fp,
                    'line_discount_type'  => $disc > 0 ? 'percent' : 'amount',
                    'line_discount_value' => $disc > 0 ? $disc : 0,
                    'tax_rate'            => 0,
                ];
            }

            $subtotal = round($subtotal, 2);

            $invoiceId = DB::table('invoices')->insertGetId([
                'org_id'             => $this->orgId,
                'client_id'          => $clientId,
                'invoice_number'     => $number,
                'status'             => $status,
                'invoice_date'       => $invDate,
                'due_date'           => $dueDate,
                'terms'              => collect(['net_7', 'net_15', 'net_30'])->random(),
                'subtotal'           => $subtotal,
                'discount_total'     => 0,
                'tax_total'          => 0,
                'grand_total'        => $subtotal,
                'has_manual_pricing' => false,
                'paid_at'            => $paidAt,
                'created_at'         => $invDate,
                'updated_at'         => $this->now,
            ]);

            foreach ($lines as $line) {
                DB::table('invoice_lines')->insert(array_merge($line, [
                    'invoice_id' => $invoiceId,
                    'created_at' => $this->now,
                    'updated_at' => $this->now,
                ]));
            }
        };

        // 6 overdue invoices
        for ($i = 0; $i < 6; $i++) {
            $makeInvoice(
                $clientIds[array_rand($clientIds)],
                'unpaid',
                $this->now->copy()->subDays(rand(35, 75)),
                $this->now->copy()->subDays(rand(1, 20)),
            );
        }

        // 25 paid invoices (good history)
        for ($i = 0; $i < 25; $i++) {
            $invDate = $this->now->copy()->subDays(rand(5, 120));
            $makeInvoice(
                $clientIds[array_rand($clientIds)],
                'paid',
                $invDate,
                $invDate->copy()->addDays(30),
                $invDate->copy()->addDays(rand(3, 25))->toDateString(),
            );
        }

        // 3 draft invoices (in progress)
        for ($i = 0; $i < 3; $i++) {
            $invDate = $this->now->copy()->subDays(rand(0, 5));
            $makeInvoice(
                $clientIds[array_rand($clientIds)],
                'draft',
                $invDate,
                $invDate->copy()->addDays(30),
            );
        }

        // 8 unpaid current (not yet overdue)
        for ($i = 0; $i < 8; $i++) {
            $invDate = $this->now->copy()->subDays(rand(1, 12));
            $makeInvoice(
                $clientIds[array_rand($clientIds)],
                'unpaid',
                $invDate,
                $this->now->copy()->addDays(rand(5, 25)),
            );
        }

        $this->command->info('  ✓ 42 invoices created (6 overdue, 25 paid, 3 draft, 8 current unpaid)');
    }

    // ─── Inventory Movements ─────────────────────────────────
    private function seedInventoryMovements(array $inventoryMap): void
    {
        $userId = DB::table('users')
            ->where('org_id', $this->orgId)
            ->where('role', 'admin')
            ->value('id');

        if (! $userId) return;

        $count = 0;
        foreach ($inventoryMap as $invId => $price) {
            $item = DB::table('inventory')->find($invId);
            if (! $item) continue;

            $currentQty = $item->qty_on_hand;

            // Simulate initial stock-in
            $initialQty = $currentQty + rand(10, 50);
            DB::table('inventory_movements')->insert([
                'org_id'          => $this->orgId,
                'inventory_id'    => $invId,
                'user_id'         => $userId,
                'reference_type'  => 'manual_adjustment',
                'reference_id'    => null,
                'quantity_before'  => 0,
                'quantity_changed' => $initialQty,
                'quantity_after'   => $initialQty,
                'reason'          => 'Initial stock load',
                'metadata'        => null,
                'created_at'      => $this->now->copy()->subDays(rand(20, 28)),
                'updated_at'      => $this->now,
            ]);
            $count++;

            // Simulate a few sales deductions
            $remaining = $initialQty;
            $deductions = rand(1, 4);
            for ($d = 0; $d < $deductions && $remaining > 0; $d++) {
                $sold = rand(1, min(15, $remaining));
                $after = $remaining - $sold;
                DB::table('inventory_movements')->insert([
                    'org_id'          => $this->orgId,
                    'inventory_id'    => $invId,
                    'user_id'         => $userId,
                    'reference_type'  => 'invoice_finalize',
                    'reference_id'    => null,
                    'quantity_before'  => $remaining,
                    'quantity_changed' => -$sold,
                    'quantity_after'   => $after,
                    'reason'          => 'Stock deducted on invoice finalization',
                    'metadata'        => null,
                    'created_at'      => $this->now->copy()->subDays(rand(1, 18)),
                    'updated_at'      => $this->now,
                ]);
                $remaining = $after;
                $count++;
            }

            // Occasional restock
            if (rand(1, 100) <= 30 && $remaining < $item->reorder_level) {
                $restock = rand(20, 60);
                DB::table('inventory_movements')->insert([
                    'org_id'          => $this->orgId,
                    'inventory_id'    => $invId,
                    'user_id'         => $userId,
                    'reference_type'  => 'manual_adjustment',
                    'reference_id'    => null,
                    'quantity_before'  => $remaining,
                    'quantity_changed' => $restock,
                    'quantity_after'   => $remaining + $restock,
                    'reason'          => 'Restock from supplier delivery',
                    'metadata'        => null,
                    'created_at'      => $this->now->copy()->subDays(rand(0, 5)),
                    'updated_at'      => $this->now,
                ]);
                $count++;
            }
        }

        $this->command->info("  ✓ {$count} inventory movements created");
    }

    // ─── Summary ─────────────────────────────────────────────
    private function printSummary(): void
    {
        $clients   = DB::table('clients')->where('org_id', $this->orgId)->count();
        $items     = DB::table('inventory')->where('org_id', $this->orgId)->count();
        $oos       = DB::table('inventory')->where('org_id', $this->orgId)->where('qty_on_hand', 0)->count();
        $lowStock  = DB::table('inventory')->where('org_id', $this->orgId)
            ->whereRaw('qty_on_hand <= reorder_level')
            ->where('qty_on_hand', '>', 0)->count();
        $invoices  = DB::table('invoices')->where('org_id', $this->orgId)->count();
        $movements = DB::table('inventory_movements')->where('org_id', $this->orgId)->count();

        $this->command->newLine();
        $this->command->info('═══════════════════════════════════════════════════');
        $this->command->info('  ✅  ACG Auto Supply Data Seeded Successfully');
        $this->command->info('═══════════════════════════════════════════════════');
        $this->command->table(['Resource', 'Count'], [
            ['Clients',              $clients],
            ['Inventory Items',      "{$items} ({$oos} OOS, {$lowStock} low)"],
            ['Invoices',             $invoices],
            ['Inventory Movements',  $movements],
        ]);
        $this->command->info('Login: alexander.gordo@gosevia.com');
        $this->command->newLine();
    }

    private function count(array $arr): int
    {
        return count($arr);
    }
}
