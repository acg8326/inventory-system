<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds a realistic volume of demo data:
 *  - 20 clients
 *  - 80 inventory items (out of stock, low stock, healthy)
 *  - 60+ invoices across all statuses
 *
 * Run:  php artisan db:seed --class=DashboardDemoSeeder
 */
class DashboardDemoSeeder extends Seeder
{
    public function run(): void
    {
        $orgId  = (int) ($this->command->ask('Which org_id to seed?', 1));
        $userId = (int) ($this->command->ask('Which user_id to attribute movements to?', 1));

        $now = Carbon::now();

        // ─── Clients (20) ────────────────────────────────────
        $this->command->info('Seeding 20 clients...');

        $clientData = [
            ['Acme Corporation',       'billing@acmecorp.com'],
            ['Globex Industries',      'accounts@globex.com'],
            ['Stark Enterprises',      'invoices@stark.ph'],
            ['Wayne Supplies',         'payables@wayne.ph'],
            ['Umbrella Logistics',     'finance@umbrella.ph'],
            ['Oceanic Trading',        'ap@oceanictrading.com'],
            ['Pinnacle Construction',  'billing@pinnacle.ph'],
            ['Metro Print Solutions',  'orders@metroprint.com'],
            ['Sunrise Bakery Co.',     'purchasing@sunrise.ph'],
            ['Horizon IT Services',    'invoices@horizonit.com'],
            ['Verde Farms',            'accounts@verdefarms.ph'],
            ['Pacific Auto Parts',     'billing@pacificauto.ph'],
            ['Coastal Dental Clinic',  'admin@coastaldental.com'],
            ['Golden Rice Mills',      'procurement@goldenrice.ph'],
            ['BlueWave Internet Cafe', 'owner@bluewave.ph'],
            ['City Pet Clinic',        'purchases@citypet.ph'],
            ['Lakeside Hardware',      'orders@lakeside.ph'],
            ['Fiesta Catering',        'billing@fiestacatering.ph'],
            ['NovaTech Solutions',     'ap@novatech.com'],
            ['Island Freight Corp',    'finance@islandfreight.ph'],
        ];

        $clientIds = [];
        foreach ($clientData as $i => [$name, $email]) {
            $clientIds[] = DB::table('clients')->insertGetId([
                'org_id'     => $orgId,
                'name'       => $name,
                'email'      => $email,
                'phone'      => '+63 9' . str_pad($i + 17, 2, '0', STR_PAD_LEFT) . ' ' . rand(100, 999) . ' ' . rand(1000, 9999),
                'notes'      => null,
                'created_at' => $now->copy()->subDays(rand(30, 180)),
                'updated_at' => $now,
            ]);
        }

        // ─── Inventory (80 items across 5 categories) ────────
        $this->command->info('Seeding 80 inventory items...');

        $products = [
            // ── Office Supplies (20) ──
            ['A4 Bond Paper (Ream)',       'A4-500',   'Office Supplies', 'ream',  220.00],
            ['Legal Size Paper (Ream)',     'LGL-500',  'Office Supplies', 'ream',  240.00],
            ['Ballpoint Pen Blue (Box)',    'PEN-BLU',  'Office Supplies', 'box',   95.00],
            ['Ballpoint Pen Black (Box)',   'PEN-BLK',  'Office Supplies', 'box',   95.00],
            ['Pencil #2 (Box)',             'PCL-002',  'Office Supplies', 'box',   65.00],
            ['Highlighter Set (6pk)',       'HLT-6PK',  'Office Supplies', 'pack',  120.00],
            ['Stapler Heavy-Duty',          'STP-HD',   'Office Supplies', 'pcs',   350.00],
            ['Staple Wires (Box)',          'STP-WR',   'Office Supplies', 'box',   45.00],
            ['Paper Clips (Box)',           'PPC-100',  'Office Supplies', 'box',   25.00],
            ['Binder Clips Large (Box)',    'BDR-LG',   'Office Supplies', 'box',   55.00],
            ['Sticky Notes 3x3 (Pack)',     'STK-3X3',  'Office Supplies', 'pack',  35.00],
            ['Sticky Notes 2x3 (Pack)',     'STK-2X3',  'Office Supplies', 'pack',  28.00],
            ['Correction Tape',             'COR-TP',   'Office Supplies', 'pcs',   38.00],
            ['Whiteboard Marker Set',       'WBM-SET',  'Office Supplies', 'set',   150.00],
            ['Permanent Marker Black',      'PMK-BLK',  'Office Supplies', 'pcs',   42.00],
            ['Envelope Brown Long (Pack)',  'ENV-BRN',  'Office Supplies', 'pack',  80.00],
            ['Envelope White Short (Pack)', 'ENV-WHT',  'Office Supplies', 'pack',  60.00],
            ['Folder Plastic A4 (Pack)',    'FLD-A4',   'Office Supplies', 'pack',  90.00],
            ['Scissors Office',             'SCS-OFF',  'Office Supplies', 'pcs',   85.00],
            ['Tape Dispenser',              'TPD-001',  'Office Supplies', 'pcs',   65.00],

            // ── Electronics (15) ──
            ['USB Flash Drive 32GB',        'USB-32',   'Electronics', 'pcs',   180.00],
            ['USB Flash Drive 64GB',        'USB-64',   'Electronics', 'pcs',   280.00],
            ['USB-C Cable 1m',              'USBC-1M',  'Electronics', 'pcs',   150.00],
            ['Ethernet Cable 3m',           'ETH-3M',   'Electronics', 'pcs',   120.00],
            ['Ethernet Cable 10m',          'ETH-10M',  'Electronics', 'pcs',   220.00],
            ['Mouse Wireless',              'MOU-WL',   'Electronics', 'pcs',   450.00],
            ['Keyboard USB',                'KBD-USB',  'Electronics', 'pcs',   380.00],
            ['Webcam 1080p',                'WBC-1080', 'Electronics', 'pcs',   1200.00],
            ['Headset USB',                 'HDS-USB',  'Electronics', 'pcs',   850.00],
            ['Power Strip 6-gang',          'PWR-6G',   'Electronics', 'pcs',   320.00],
            ['HDMI Cable 2m',               'HDMI-2M',  'Electronics', 'pcs',   280.00],
            ['Phone Charger USB-C',         'CHG-USC',  'Electronics', 'pcs',   250.00],
            ['Surge Protector',             'SRG-001',  'Electronics', 'pcs',   480.00],
            ['AA Batteries (Pack 4)',       'BAT-AA4',  'Electronics', 'pack',  95.00],
            ['AAA Batteries (Pack 4)',      'BAT-AAA4', 'Electronics', 'pack',  90.00],

            // ── Consumables (10) ──
            ['Thermal Paper Roll 80mm',     'TPR-80',   'Consumables', 'roll',  45.00],
            ['Thermal Paper Roll 57mm',     'TPR-57',   'Consumables', 'roll',  35.00],
            ['Ink Cartridge Black',         'INK-BLK',  'Consumables', 'pcs',   350.00],
            ['Ink Cartridge Color',         'INK-CLR',  'Consumables', 'pcs',   420.00],
            ['Toner Cartridge Black',       'TNR-BLK',  'Consumables', 'pcs',   1800.00],
            ['Toner Cartridge Color',       'TNR-CLR',  'Consumables', 'pcs',   2200.00],
            ['Laminating Film A4 (Pack)',   'LAM-A4',   'Consumables', 'pack',  180.00],
            ['Ribbon Cartridge',            'RBN-001',  'Consumables', 'pcs',   250.00],
            ['Label Stickers (Roll)',       'LBL-RLL',  'Consumables', 'roll',  120.00],
            ['Receipt Paper Roll',          'RCP-001',  'Consumables', 'roll',  30.00],

            // ── Packaging (15) ──
            ['Packing Tape Clear',          'PKT-CLR',  'Packaging', 'roll',  55.00],
            ['Packing Tape Brown',          'PKT-BRN',  'Packaging', 'roll',  50.00],
            ['Bubble Wrap Roll 50m',        'BWR-50M',  'Packaging', 'roll',  280.00],
            ['Bubble Wrap Roll 100m',       'BWR-100',  'Packaging', 'roll',  520.00],
            ['Carton Box Small',            'BOX-SM',   'Packaging', 'pcs',   25.00],
            ['Carton Box Medium',           'BOX-MD',   'Packaging', 'pcs',   40.00],
            ['Carton Box Large',            'BOX-LG',   'Packaging', 'pcs',   60.00],
            ['Stretch Wrap Roll',           'STW-001',  'Packaging', 'roll',  180.00],
            ['Shipping Label (Pack 100)',   'SHP-LBL',  'Packaging', 'pack',  90.00],
            ['Foam Peanuts (Bag)',          'FMP-BAG',  'Packaging', 'bag',   150.00],
            ['Zip Lock Bags Small (Pack)',  'ZLB-SM',   'Packaging', 'pack',  45.00],
            ['Zip Lock Bags Large (Pack)',  'ZLB-LG',   'Packaging', 'pack',  65.00],
            ['Paper Bag Large (Pack)',      'PBG-LG',   'Packaging', 'pack',  80.00],
            ['Void Fill Paper (Roll)',      'VFP-001',  'Packaging', 'roll',  220.00],
            ['Poly Mailer Bag (Pack 50)',   'PLM-50',   'Packaging', 'pack',  120.00],

            // ── Cleaning & Maintenance (20) ──
            ['Alcohol 70% (500ml)',         'ALC-500',  'Cleaning', 'btl',   65.00],
            ['Hand Soap Liquid (500ml)',    'HSP-500',  'Cleaning', 'btl',   85.00],
            ['Tissue Paper (Box)',          'TSP-BOX',  'Cleaning', 'box',   75.00],
            ['Garbage Bag Large (Pack)',    'GBG-LG',   'Cleaning', 'pack',  95.00],
            ['Floor Cleaner (1L)',          'FLC-1L',   'Cleaning', 'btl',   110.00],
            ['Glass Cleaner (500ml)',       'GLC-500',  'Cleaning', 'btl',   90.00],
            ['Disinfectant Spray',          'DSF-SPR',  'Cleaning', 'can',   180.00],
            ['Paper Towel (Pack)',          'PTW-PK',   'Cleaning', 'pack',  120.00],
            ['Mop Refill',                  'MOP-REF',  'Cleaning', 'pcs',   95.00],
            ['Trash Can Liner (Pack)',      'TCL-PK',   'Cleaning', 'pack',  80.00],
            ['Broom Stick',                 'BRM-001',  'Cleaning', 'pcs',   120.00],
            ['Dust Pan',                    'DST-PAN',  'Cleaning', 'pcs',   55.00],
            ['Rubber Gloves (Pair)',        'RBG-PR',   'Cleaning', 'pair',  35.00],
            ['Sponge (Pack 5)',             'SPG-5PK',  'Cleaning', 'pack',  40.00],
            ['Microfiber Cloth (Pack)',     'MFC-PK',   'Cleaning', 'pack',  85.00],
            ['Air Freshener Spray',         'AFR-SPR',  'Cleaning', 'can',   120.00],
            ['Toilet Cleaner (500ml)',      'TLC-500',  'Cleaning', 'btl',   75.00],
            ['Bleach (1L)',                 'BLC-1L',   'Cleaning', 'btl',   60.00],
            ['Hand Sanitizer (250ml)',      'HSN-250',  'Cleaning', 'btl',   95.00],
            ['Wet Wipes (Pack)',            'WTW-PK',   'Cleaning', 'pack',  55.00],
        ];

        // Stock distribution: ~10 out of stock, ~15 low stock, rest healthy
        $stockProfiles = array_merge(
            array_fill(0, 10, 'oos'),
            array_fill(0, 15, 'low'),
            array_fill(0, count($products) - 25, 'ok'),
        );
        shuffle($stockProfiles);

        $inventoryIds    = [];
        $inventoryPrices = [];

        foreach ($products as $idx => [$name, $sku, $category, $unit, $price]) {
            $profile = $stockProfiles[$idx] ?? 'ok';

            [$qty, $reorder, $threshold] = match ($profile) {
                'oos' => [0, rand(10, 25), rand(3, 8)],
                'low' => (function () {
                    $r = rand(10, 20);
                    return [rand(1, $r), $r, rand(3, (int) max(3, $r * 0.5))];
                })(),
                default => (function () {
                    $r = rand(5, 20);
                    return [rand($r + 10, 300), $r, rand(3, 8)];
                })(),
            };

            $id = DB::table('inventory')->insertGetId([
                'org_id'              => $orgId,
                'name'                => $name,
                'sku'                 => $sku,
                'category'            => $category,
                'unit'                => $unit,
                'catalog_price'       => $price,
                'qty_on_hand'         => $qty,
                'reorder_level'       => $reorder,
                'low_stock_threshold' => $threshold,
                'version'             => 1,
                'created_at'          => $now->copy()->subDays(rand(30, 180)),
                'updated_at'          => $now,
            ]);

            $inventoryIds[]     = $id;
            $inventoryPrices[$id] = $price;
        }

        $oosCount = count(array_filter($stockProfiles, fn ($p) => $p === 'oos'));
        $lowCount = count(array_filter($stockProfiles, fn ($p) => $p === 'low'));
        $okCount  = count($inventoryIds) - $oosCount - $lowCount;

        // ─── Invoices (65+) ──────────────────────────────────
        $this->command->info('Seeding invoices...');

        $invoiceSeq    = DB::table('invoices')->where('org_id', $orgId)->max('id') ?? 0;
        $invoiceCount  = 0;
        $counts        = ['overdue' => 0, 'paid' => 0, 'draft' => 0, 'final' => 0];
        $totalRevenue  = 0;
        $allInvIds     = array_keys($inventoryPrices);

        $createInvoice = function (int $clientId, string $status, Carbon $invDate, Carbon $dueDate, ?string $paidAt = null)
            use ($orgId, $allInvIds, $inventoryPrices, $now, &$invoiceSeq, &$invoiceCount)
        {
            $invoiceSeq++;
            $invoiceCount++;
            $number   = 'INV-' . str_pad($invoiceSeq, 6, '0', STR_PAD_LEFT);
            $lineCnt  = rand(2, 6);
            $pickedKeys = (array) array_rand($allInvIds, min($lineCnt, count($allInvIds)));
            $pickedIds  = array_map(fn ($k) => $allInvIds[$k], $pickedKeys);

            $subtotal = 0;
            $lines    = [];

            foreach ($pickedIds as $invId) {
                $qty   = rand(1, 30);
                $price = $inventoryPrices[$invId];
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
                'org_id'             => $orgId,
                'client_id'          => $clientId,
                'invoice_number'     => $number,
                'status'             => $status,
                'invoice_date'       => $invDate,
                'due_date'           => $dueDate,
                'terms'              => 'net_30',
                'notes'              => null,
                'subtotal'           => $subtotal,
                'discount_total'     => 0,
                'tax_total'          => 0,
                'grand_total'        => $subtotal,
                'has_manual_pricing' => false,
                'paid_at'            => $paidAt,
                'created_at'         => $invDate,
                'updated_at'         => $now,
            ]);

            foreach ($lines as $line) {
                DB::table('invoice_lines')->insert(array_merge($line, [
                    'invoice_id' => $invoiceId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }

            return $subtotal;
        };

        // ── Overdue invoices (10) — status=final, due_date in past ──
        $this->command->info('  → Overdue invoices...');
        for ($i = 0; $i < 10; $i++) {
            $createInvoice(
                $clientIds[array_rand($clientIds)],
                'final',
                $now->copy()->subDays(rand(40, 90)),
                $now->copy()->subDays(rand(1, 30)),
            );
            $counts['overdue']++;
        }

        // ── Paid invoices (30) — spread, with Acme Corp as top client ──
        $this->command->info('  → Paid invoices...');

        // Acme Corp — top client (8 invoices)
        for ($i = 0; $i < 8; $i++) {
            $invDate = $now->copy()->subDays(rand(10, 150));
            $totalRevenue += $createInvoice(
                $clientIds[0], 'paid', $invDate,
                $invDate->copy()->addDays(30),
                $invDate->copy()->addDays(rand(5, 28))->toDateString(),
            );
            $counts['paid']++;
        }

        // Stark — second (6 invoices)
        for ($i = 0; $i < 6; $i++) {
            $invDate = $now->copy()->subDays(rand(10, 120));
            $totalRevenue += $createInvoice(
                $clientIds[2], 'paid', $invDate,
                $invDate->copy()->addDays(30),
                $invDate->copy()->addDays(rand(5, 25))->toDateString(),
            );
            $counts['paid']++;
        }

        // Wayne — third (4 invoices)
        for ($i = 0; $i < 4; $i++) {
            $invDate = $now->copy()->subDays(rand(10, 100));
            $totalRevenue += $createInvoice(
                $clientIds[3], 'paid', $invDate,
                $invDate->copy()->addDays(30),
                $invDate->copy()->addDays(rand(5, 28))->toDateString(),
            );
            $counts['paid']++;
        }

        // Spread remaining 12 across other clients
        for ($i = 0; $i < 12; $i++) {
            $clientId = $clientIds[rand(1, count($clientIds) - 1)];
            $invDate  = $now->copy()->subDays(rand(10, 150));
            $totalRevenue += $createInvoice(
                $clientId, 'paid', $invDate,
                $invDate->copy()->addDays(30),
                $invDate->copy()->addDays(rand(5, 30))->toDateString(),
            );
            $counts['paid']++;
        }

        // ── Draft invoices (10) ──
        $this->command->info('  → Draft invoices...');
        for ($i = 0; $i < 10; $i++) {
            $invDate = $now->copy()->subDays(rand(0, 7));
            $createInvoice(
                $clientIds[array_rand($clientIds)],
                'draft', $invDate,
                $invDate->copy()->addDays(30),
            );
            $counts['draft']++;
        }

        // ── Final (not overdue) invoices (8) ──
        $this->command->info('  → Current final invoices...');
        for ($i = 0; $i < 8; $i++) {
            $invDate = $now->copy()->subDays(rand(1, 10));
            $createInvoice(
                $clientIds[array_rand($clientIds)],
                'final', $invDate,
                $now->copy()->addDays(rand(5, 25)),
            );
            $counts['final']++;
        }

        // ─── Summary ─────────────────────────────────────────
        $this->command->newLine();
        $this->command->info('✅ Dashboard demo data seeded for org #' . $orgId);
        $this->command->table(
            ['Metric', 'Count'],
            [
                ['Clients',                        count($clientIds)],
                ['Inventory items',                count($inventoryIds)],
                ['  ↳ Out of stock (qty = 0)',     $oosCount],
                ['  ↳ Low stock (qty ≤ reorder)',  $lowCount],
                ['  ↳ Healthy stock',              $okCount],
                ['Invoices',                       $invoiceCount],
                ['  ↳ Overdue (final, past due)',  $counts['overdue']],
                ['  ↳ Paid',                       $counts['paid']],
                ['  ↳ Draft',                      $counts['draft']],
                ['  ↳ Final (current)',             $counts['final']],
                ['Total paid revenue',             '₱' . number_format($totalRevenue, 2)],
            ]
        );

        $this->command->info('Top client by volume: Acme Corporation (8 paid invoices)');
        $this->command->info('Run "php artisan alerts:low-stock" to trigger low-stock email alerts.');
    }
}
