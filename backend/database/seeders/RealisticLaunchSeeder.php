<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Simulates a realistic product launch: multiple orgs at different lifecycle
 * stages (trial, active, past_due, expired, cancelled), each with admin + staff
 * users, org_settings, clients, inventory, and invoices.
 *
 * Run:  php artisan db:seed --class=RealisticLaunchSeeder
 *
 * ┌──────────────────────────────────────────────────────────────┐
 * │  ORG PROFILES (mirrors real SaaS cohort)                     │
 * ├──────────────────────────────────────────────────────────────┤
 * │  1. Power user – Growth, active, heavy data                  │
 * │  2. Growing biz – Growth, active, moderate data              │
 * │  3. Small shop – Basic, active, light data                   │
 * │  4. New trial (Growth) – just signed up, exploring           │
 * │  5. New trial (Basic) – just signed up, minimal data         │
 * │  6. Trial expiring soon – 2 days left                        │
 * │  7. Past due – forgot to pay, still has data                 │
 * │  8. Expired trial – never converted                          │
 * │  9. Cancelled – used it, then left                           │
 * │ 10. Service-based – uses usage mode, not invoices            │
 * └──────────────────────────────────────────────────────────────┘
 */
class RealisticLaunchSeeder extends Seeder
{
    private Carbon $now;
    private string $defaultPassword;

    /** Org-scoped invoice sequence counters */
    private array $invoiceSeq = [];

    public function run(): void
    {
        $this->now = Carbon::now();
        $this->defaultPassword = Hash::make('password123');

        $confirm = $this->command->confirm(
            'This will create 10 new organizations with users, clients, inventory, and invoices. Continue?',
            true
        );

        if (! $confirm) {
            $this->command->warn('Aborted.');
            return;
        }

        DB::beginTransaction();

        try {
            // ═══════════════════════════════════════════════════
            //  ORG 1 — Power User (Growth, Active)
            //  "MedSupply Philippines" — medical supplies distributor
            // ═══════════════════════════════════════════════════
            $org1 = $this->createOrg([
                'name'                => 'MedSupply Philippines',
                'plan'                => 'growth',
                'subscription_status' => 'active',
                'trial_ends_at'       => $this->now->copy()->subDays(60),
                'paid_until'          => $this->now->copy()->addDays(25),
                'email'               => 'admin@medsupply.ph',
                'phone'               => '+63 917 123 4567',
                'address'             => '123 Medical Row, Makati City',
                'tin'                 => '123-456-789-000',
                'website'             => 'https://medsupply.ph',
            ], 'growth');

            $this->createUsers($org1, [
                ['name' => 'Dr. Maria Santos',    'email' => 'maria@medsupply.ph',    'role' => 'admin'],
                ['name' => 'Juan Cruz',            'email' => 'juan@medsupply.ph',     'role' => 'staff'],
                ['name' => 'Anna Reyes',           'email' => 'anna@medsupply.ph',     'role' => 'staff'],
                ['name' => 'Carlos Mendoza',       'email' => 'carlos@medsupply.ph',   'role' => 'staff'],
            ]);

            $org1Clients = $this->createClients($org1, [
                ['Manila General Hospital',       'procurement@mgh.ph'],
                ['St. Luke\'s Medical Center',    'billing@stlukes.ph'],
                ['Makati Medical Center',         'supplies@makati-med.ph'],
                ['Philippine General Hospital',   'purchasing@pgh.gov.ph'],
                ['Asian Hospital',                'orders@asianhospital.com'],
                ['Healthway Clinic Alabang',      'admin@healthway.ph'],
                ['QualiMed Buendia',              'billing@qualimed.ph'],
                ['Cardinal Santos Hospital',      'procurement@cardinal.ph'],
                ['Medical City',                  'supplies@themedicalcity.com'],
                ['Ospital ng Makati',             'purchasing@ospitalmakati.gov.ph'],
                ['Dr. Reyes Dental Clinic',       'orders@reyesdental.ph'],
                ['VitaCare Pharmacy Chain',       'bulk@vitacare.ph'],
                ['MedExpress Diagnostics',        'billing@medexpress.ph'],
                ['HealthFirst Pharmacy',          'orders@healthfirst.ph'],
                ['Pacific Diagnostics Lab',       'purchasing@pacificdiag.ph'],
            ]);

            $org1Inv = $this->createInventory($org1, $this->medicalSupplies(), 8, 12);
            $this->createInvoices($org1, $org1Clients, $org1Inv, overdue: 8, paid: 35, draft: 5, final: 10);

            // ═══════════════════════════════════════════════════
            //  ORG 2 — Growing Business (Growth, Active)
            //  "PrintHaus Co." — printing & signage company
            // ═══════════════════════════════════════════════════
            $org2 = $this->createOrg([
                'name'                => 'PrintHaus Co.',
                'plan'                => 'growth',
                'subscription_status' => 'active',
                'trial_ends_at'       => $this->now->copy()->subDays(30),
                'paid_until'          => $this->now->copy()->addDays(12),
                'email'               => 'hello@printhaus.ph',
                'phone'               => '+63 918 555 6789',
                'address'             => '456 Print Ave, Quezon City',
            ], 'growth');

            $this->createUsers($org2, [
                ['name' => 'Miguel Torres',   'email' => 'miguel@printhaus.ph',   'role' => 'admin'],
                ['name' => 'Rica Gomez',      'email' => 'rica@printhaus.ph',      'role' => 'staff'],
                ['name' => 'Dennis Pascual',  'email' => 'dennis@printhaus.ph',    'role' => 'staff'],
            ]);

            $org2Clients = $this->createClients($org2, [
                ['SM Supermalls Marketing',      'marketing@sm.com.ph'],
                ['Jollibee Corp',                'branding@jollibee.com.ph'],
                ['Globe Telecom Events',         'events@globe.com.ph'],
                ['BDO Corporate Communications', 'corpcomms@bdo.com.ph'],
                ['Ayala Malls',                  'design@ayalamalls.com'],
                ['National Bookstore',           'supplies@nationalbookstore.com'],
                ['Mercury Drug Corp',            'signage@mercurydrug.com'],
                ['Robinsons Land Corp',          'marketing@robinsonsland.com'],
            ]);

            $org2Inv = $this->createInventory($org2, $this->printingSupplies(), 5, 8);
            $this->createInvoices($org2, $org2Clients, $org2Inv, overdue: 4, paid: 20, draft: 3, final: 6);

            // ═══════════════════════════════════════════════════
            //  ORG 3 — Small Shop (Basic, Active)
            //  "Tindahan ni Aling Rosa" — sari-sari store
            // ═══════════════════════════════════════════════════
            $org3 = $this->createOrg([
                'name'                => 'Tindahan ni Aling Rosa',
                'plan'                => 'basic',
                'subscription_status' => 'active',
                'trial_ends_at'       => $this->now->copy()->subDays(45),
                'paid_until'          => $this->now->copy()->addDays(18),
                'email'               => 'rosa@tindahan.ph',
                'phone'               => '+63 919 888 1234',
                'address'             => 'Brgy. San Jose, Antipolo City',
            ], 'basic');

            $this->createUsers($org3, [
                ['name' => 'Rosa Villanueva', 'email' => 'rosa@tindahan.ph', 'role' => 'admin'],
            ]);

            $org3Clients = $this->createClients($org3, [
                ['Walk-in Customers',   null],
                ['Brgy. San Jose Office', 'brgysanjose@gmail.com'],
                ['Mini Mart Express',    'minimart@gmail.com'],
                ['Karinderya ni Mang Boy', null],
            ]);

            $org3Inv = $this->createInventory($org3, $this->sariSariProducts(), 3, 5);
            $this->createInvoices($org3, $org3Clients, $org3Inv, overdue: 2, paid: 10, draft: 1, final: 2);

            // ═══════════════════════════════════════════════════
            //  ORG 4 — New Trial, Growth plan
            //  "AutoWorks Garage" — just signed up 3 days ago
            // ═══════════════════════════════════════════════════
            $org4 = $this->createOrg([
                'name'                => 'AutoWorks Garage',
                'plan'                => 'growth',
                'subscription_status' => 'trial',
                'trial_ends_at'       => $this->now->copy()->addDays(11),
                'paid_until'          => null,
                'email'               => 'info@autoworks.ph',
                'phone'               => '+63 920 111 2222',
                'address'             => '789 Automotive Blvd, Pasig City',
            ], 'growth');

            $this->createUsers($org4, [
                ['name' => 'Paolo Garcia',   'email' => 'paolo@autoworks.ph',  'role' => 'admin'],
                ['name' => 'Bea Lim',        'email' => 'bea@autoworks.ph',    'role' => 'staff'],
            ]);

            $org4Clients = $this->createClients($org4, [
                ['Toyota Pasig',              'service@toyotapasig.ph'],
                ['Honda Cars Ortigas',        'parts@hondaortigas.ph'],
                ['Mitsubishi Greenfield',     'fleet@mitsubishigreenfield.ph'],
                ['Grab Fleet Management',     'maintenance@grab.com'],
                ['LBC Express Fleet',         'fleet@lbc.com.ph'],
            ]);

            $org4Inv = $this->createInventory($org4, $this->autoPartsProducts(), 4, 6);
            $this->createInvoices($org4, $org4Clients, $org4Inv, overdue: 0, paid: 3, draft: 4, final: 2);

            // ═══════════════════════════════════════════════════
            //  ORG 5 — New Trial, Basic plan
            //  "Bloom Flower Shop" — signed up yesterday, minimal data
            // ═══════════════════════════════════════════════════
            $org5 = $this->createOrg([
                'name'                => 'Bloom Flower Shop',
                'plan'                => 'basic',
                'subscription_status' => 'trial',
                'trial_ends_at'       => $this->now->copy()->addDays(13),
                'paid_until'          => null,
                'email'               => 'bloom@flowers.ph',
                'phone'               => '+63 921 333 4444',
                'address'             => 'Unit 5, Ayala Terraces, Cebu City',
            ], 'basic');

            $this->createUsers($org5, [
                ['name' => 'Lily Tan', 'email' => 'lily@bloom.ph', 'role' => 'admin'],
            ]);

            $org5Clients = $this->createClients($org5, [
                ['Shangrila Hotel Cebu',  'events@shangrila-cebu.com'],
                ['Radisson Blu Cebu',     'concierge@radisson-cebu.com'],
            ]);

            $org5Inv = $this->createInventory($org5, $this->flowerShopProducts(), 2, 3);
            $this->createInvoices($org5, $org5Clients, $org5Inv, overdue: 0, paid: 0, draft: 2, final: 0);

            // ═══════════════════════════════════════════════════
            //  ORG 6 — Trial Expiring Soon (2 days left)
            //  "FreshBake Bakery" — active user but hasn't paid
            // ═══════════════════════════════════════════════════
            $org6 = $this->createOrg([
                'name'                => 'FreshBake Bakery',
                'plan'                => 'growth',
                'subscription_status' => 'trial',
                'trial_ends_at'       => $this->now->copy()->addDays(2),
                'paid_until'          => null,
                'email'               => 'orders@freshbake.ph',
                'phone'               => '+63 922 444 5555',
                'address'             => '321 Pastry Lane, Mandaluyong',
            ], 'growth');

            $this->createUsers($org6, [
                ['name' => 'Chef Marco Dela Cruz', 'email' => 'marco@freshbake.ph', 'role' => 'admin'],
                ['name' => 'Joy Bautista',         'email' => 'joy@freshbake.ph',    'role' => 'staff'],
            ]);

            $org6Clients = $this->createClients($org6, [
                ['Starbucks Philippines',    'suppliers@starbucks.ph'],
                ['Bo\'s Coffee',             'procurement@boscoffee.ph'],
                ['CBTL Philippines',         'orders@cbtl.ph'],
                ['Tim Hortons PH',           'supply@timhortons.ph'],
                ['Seattle\'s Best Coffee PH','vendor@seattlesbest.ph'],
                ['Figaro Coffee',            'purchasing@figaro.ph'],
                ['Dunkin\' Philippines',     'supply@dunkin.ph'],
            ]);

            $org6Inv = $this->createInventory($org6, $this->bakeryProducts(), 5, 8);
            $this->createInvoices($org6, $org6Clients, $org6Inv, overdue: 3, paid: 12, draft: 2, final: 4);

            // ═══════════════════════════════════════════════════
            //  ORG 7 — Past Due (forgot to pay)
            //  "TechFix Hub" — phone repair shop
            // ═══════════════════════════════════════════════════
            $org7 = $this->createOrg([
                'name'                => 'TechFix Hub',
                'plan'                => 'basic',
                'subscription_status' => 'past_due',
                'trial_ends_at'       => $this->now->copy()->subDays(20),
                'paid_until'          => $this->now->copy()->subDays(5),
                'email'               => 'service@techfixhub.ph',
                'phone'               => '+63 923 666 7777',
                'address'             => 'Stall 12, Greenhills Shopping Center',
            ], 'basic');

            $this->createUsers($org7, [
                ['name' => 'Kevin Sy', 'email' => 'kevin@techfixhub.ph', 'role' => 'admin'],
            ]);

            $org7Clients = $this->createClients($org7, [
                ['Walk-in Customers',          null],
                ['Samsung Service Center',     'parts@samsung.ph'],
                ['Xiaomi PH Authorized',       'repair@xiaomi.ph'],
            ]);

            $org7Inv = $this->createInventory($org7, $this->phoneRepairParts(), 4, 5);
            $this->createInvoices($org7, $org7Clients, $org7Inv, overdue: 2, paid: 8, draft: 0, final: 1);

            // ═══════════════════════════════════════════════════
            //  ORG 8 — Expired Trial (never converted)
            //  "LaundryHub Express" — tried it, abandoned
            // ═══════════════════════════════════════════════════
            $org8 = $this->createOrg([
                'name'                => 'LaundryHub Express',
                'plan'                => 'basic',
                'subscription_status' => 'expired',
                'trial_ends_at'       => $this->now->copy()->subDays(10),
                'paid_until'          => null,
                'email'               => 'info@laundryhub.ph',
                'phone'               => '+63 924 777 8888',
                'address'             => '555 Laundry St, Taguig City',
            ], 'basic');

            $this->createUsers($org8, [
                ['name' => 'Grace Lim', 'email' => 'grace@laundryhub.ph', 'role' => 'admin'],
            ]);

            $org8Clients = $this->createClients($org8, [
                ['Airbnb Hosts Association', 'cleaning@airbnbhosts.ph'],
                ['Hotel Tropicana',          'laundry@tropicana.ph'],
            ]);

            $org8Inv = $this->createInventory($org8, $this->laundryProducts(), 2, 3);
            $this->createInvoices($org8, $org8Clients, $org8Inv, overdue: 1, paid: 2, draft: 1, final: 0);

            // ═══════════════════════════════════════════════════
            //  ORG 9 — Cancelled (used it, then churned)
            //  "ByteCode Studios" — web agency, moved to another tool
            // ═══════════════════════════════════════════════════
            $org9 = $this->createOrg([
                'name'                => 'ByteCode Studios',
                'plan'                => 'growth',
                'subscription_status' => 'cancelled',
                'trial_ends_at'       => $this->now->copy()->subDays(90),
                'paid_until'          => $this->now->copy()->subDays(15),
                'email'               => 'admin@bytecode.ph',
                'phone'               => '+63 925 888 9999',
                'address'             => '10F Cybergate Tower, Mandaluyong',
                'website'             => 'https://bytecode.ph',
            ], 'growth');

            $this->createUsers($org9, [
                ['name' => 'Mark Villanueva', 'email' => 'mark@bytecode.ph',  'role' => 'admin'],
                ['name' => 'Sarah Chen',      'email' => 'sarah@bytecode.ph', 'role' => 'staff'],
            ]);

            $org9Clients = $this->createClients($org9, [
                ['ABS-CBN Digital',           'projects@abs-cbn.com'],
                ['GMA New Media',             'digital@gma.com.ph'],
                ['Inquirer.net',              'tech@inquirer.net'],
                ['Rappler',                   'engineering@rappler.com'],
                ['Kumu App',                  'partnerships@kumu.ph'],
                ['Maya (PayMaya)',            'vendors@maya.ph'],
            ]);

            $org9Inv = $this->createInventory($org9, $this->webAgencyProducts(), 3, 5);
            $this->createInvoices($org9, $org9Clients, $org9Inv, overdue: 1, paid: 15, draft: 0, final: 0);

            // ═══════════════════════════════════════════════════
            //  ORG 10 — Service-Based (usage mode)
            //  "AquaCare Pool Services" — uses service usage tracking
            // ═══════════════════════════════════════════════════
            $org10 = $this->createOrg([
                'name'                => 'AquaCare Pool Services',
                'plan'                => 'growth',
                'subscription_status' => 'active',
                'trial_ends_at'       => $this->now->copy()->subDays(40),
                'paid_until'          => $this->now->copy()->addDays(20),
                'email'               => 'hello@aquacare.ph',
                'phone'               => '+63 926 999 0000',
                'address'             => '88 Aqua Ave, Las Piñas City',
            ], 'growth', 'service');

            $this->createUsers($org10, [
                ['name' => 'Roberto Aquino',  'email' => 'roberto@aquacare.ph', 'role' => 'admin'],
                ['name' => 'Danny Flores',    'email' => 'danny@aquacare.ph',   'role' => 'staff'],
                ['name' => 'Elmer Ramos',     'email' => 'elmer@aquacare.ph',   'role' => 'staff'],
            ]);

            $org10Clients = $this->createClients($org10, [
                ['Acacia Estates HOA',         'admin@acaciaestates.ph'],
                ['Portofino South HOA',        'maintenance@portofino.ph'],
                ['Alabang West HOA',           'facilities@alabangwest.ph'],
                ['Versailles Village HOA',     'pool@versailles.ph'],
                ['BF Homes Parañaque HOA',     'admin@bfhomes.ph'],
                ['Ayala Alabang Village Assoc', 'maintenance@aava.ph'],
                ['Filinvest East HOA',         'facilities@filinvest-east.ph'],
                ['Hillsborough Village HOA',   'admin@hillsborough.ph'],
            ]);

            $org10Inv = $this->createInventory($org10, $this->poolServiceProducts(), 5, 7);
            $this->createServiceUsage($org10, $org10Clients, $org10Inv);
            $this->createInvoices($org10, $org10Clients, $org10Inv, overdue: 3, paid: 18, draft: 2, final: 5);

            DB::commit();

            $this->printSummary();
        } catch (\Exception $e) {
            DB::rollBack();
            $this->command->error('Seeder failed: ' . $e->getMessage());
            $this->command->error($e->getTraceAsString());
            throw $e;
        }
    }

    // ═══════════════════════════════════════════════════════════
    //  HELPER: Create Org + OrgSettings
    // ═══════════════════════════════════════════════════════════

    private function createOrg(array $data, string $plan, string $businessType = 'product'): int
    {
        $orgId = DB::table('orgs')->insertGetId([
            'name'                => $data['name'],
            'plan'                => $data['plan'],
            'subscription_status' => $data['subscription_status'],
            'trial_ends_at'       => $data['trial_ends_at'],
            'paid_until'          => $data['paid_until'],
            'email'               => $data['email'] ?? null,
            'phone'               => $data['phone'] ?? null,
            'address'             => $data['address'] ?? null,
            'tin'                 => $data['tin'] ?? null,
            'website'             => $data['website'] ?? null,
            'created_at'          => $this->now->copy()->subDays(rand(14, 120)),
            'updated_at'          => $this->now,
        ]);

        $isGrowth = $plan === 'growth';

        DB::table('org_settings')->insert([
            'org_id'                        => $orgId,
            'business_type'                 => $businessType,
            'invoices_enabled'              => true,
            'customer_reports_enabled'      => true,
            'invoice_customization_enabled' => $isGrowth,
            'editable_invoice_templates'    => $isGrowth,
            'active_invoice_template'       => 'default',
            'bulk_import_enabled'           => $isGrowth,
            'csv_export_enabled'            => $isGrowth,
            'low_stock_alerts_enabled'      => true,
            'invoice_status_alerts_enabled' => true,
            'due_date_reminders_enabled'    => $isGrowth,
            'enhanced_reports_enabled'      => $isGrowth,
            'default_pricing_mode'          => 'flex',
            'default_tax_rate'              => 12.00,
            'inventory_mode'                => $businessType === 'service' ? 'usage' : 'invoice',
            'allow_stock_restoration'       => true,
            'require_void_approval'         => false,
            'void_time_limit_hours'         => 24,
            'stock_deduction_timing'        => 'final',
            'invoice_template'              => 'classic',
            'created_at'                    => $this->now,
            'updated_at'                    => $this->now,
        ]);

        $this->invoiceSeq[$orgId] = 0;

        $this->command->info("  ✓ Org #{$orgId}: {$data['name']} ({$plan}, {$data['subscription_status']})");

        return $orgId;
    }

    // ═══════════════════════════════════════════════════════════
    //  HELPER: Create Users for an Org
    // ═══════════════════════════════════════════════════════════

    private function createUsers(int $orgId, array $users): void
    {
        foreach ($users as $u) {
            DB::table('users')->insert([
                'org_id'     => $orgId,
                'name'       => $u['name'],
                'email'      => $u['email'],
                'password'   => $this->defaultPassword,
                'role'       => $u['role'],
                'created_at' => $this->now->copy()->subDays(rand(1, 60)),
                'updated_at' => $this->now,
            ]);
        }
    }

    // ═══════════════════════════════════════════════════════════
    //  HELPER: Create Clients
    // ═══════════════════════════════════════════════════════════

    private function createClients(int $orgId, array $clients): array
    {
        $ids = [];
        foreach ($clients as [$name, $email]) {
            $ids[] = DB::table('clients')->insertGetId([
                'org_id'     => $orgId,
                'name'       => $name,
                'email'      => $email,
                'phone'      => '+63 9' . rand(10, 99) . ' ' . rand(100, 999) . ' ' . rand(1000, 9999),
                'created_at' => $this->now->copy()->subDays(rand(5, 90)),
                'updated_at' => $this->now,
            ]);
        }
        return $ids;
    }

    // ═══════════════════════════════════════════════════════════
    //  HELPER: Create Inventory
    // ═══════════════════════════════════════════════════════════

    private function createInventory(int $orgId, array $products, int $oosCount, int $lowCount): array
    {
        $total = count($products);
        $profiles = array_merge(
            array_fill(0, min($oosCount, $total), 'oos'),
            array_fill(0, min($lowCount, $total - $oosCount), 'low'),
            array_fill(0, max(0, $total - $oosCount - $lowCount), 'ok'),
        );
        shuffle($profiles);

        $inventoryMap = []; // id => price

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
                'created_at'          => $this->now->copy()->subDays(rand(10, 120)),
                'updated_at'          => $this->now,
            ]);

            $inventoryMap[$id] = $price;
        }

        return $inventoryMap;
    }

    // ═══════════════════════════════════════════════════════════
    //  HELPER: Create Invoices
    // ═══════════════════════════════════════════════════════════

    private function createInvoices(
        int $orgId,
        array $clientIds,
        array $inventoryMap,
        int $overdue,
        int $paid,
        int $draft,
        int $final,
    ): void {
        $allInvIds = array_keys($inventoryMap);
        if (empty($allInvIds) || empty($clientIds)) {
            return;
        }

        $makeInvoice = function (int $clientId, string $status, Carbon $invDate, Carbon $dueDate, ?string $paidAt = null)
            use ($orgId, $allInvIds, $inventoryMap)
        {
            $this->invoiceSeq[$orgId]++;
            $number  = 'INV-' . str_pad($this->invoiceSeq[$orgId], 6, '0', STR_PAD_LEFT);
            $lineCnt = rand(1, min(5, count($allInvIds)));
            $keys    = (array) array_rand($allInvIds, $lineCnt);
            $picked  = array_map(fn ($k) => $allInvIds[$k], $keys);

            $subtotal = 0;
            $lines = [];
            foreach ($picked as $invId) {
                $qty   = rand(1, 20);
                $price = $inventoryMap[$invId];
                $disc  = (rand(1, 100) <= 20) ? rand(5, 15) : 0;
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
                'terms'              => collect(['net_7', 'net_15', 'net_30', 'net_60'])->random(),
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

        // Overdue: unpaid status, due date in the past
        for ($i = 0; $i < $overdue; $i++) {
            $makeInvoice(
                $clientIds[array_rand($clientIds)],
                'unpaid',
                $this->now->copy()->subDays(rand(35, 90)),
                $this->now->copy()->subDays(rand(1, 25)),
            );
        }

        // Paid
        for ($i = 0; $i < $paid; $i++) {
            $invDate = $this->now->copy()->subDays(rand(5, 150));
            $makeInvoice(
                $clientIds[array_rand($clientIds)],
                'paid',
                $invDate,
                $invDate->copy()->addDays(30),
                $invDate->copy()->addDays(rand(3, 28))->toDateString(),
            );
        }

        // Draft
        for ($i = 0; $i < $draft; $i++) {
            $invDate = $this->now->copy()->subDays(rand(0, 7));
            $makeInvoice(
                $clientIds[array_rand($clientIds)],
                'draft',
                $invDate,
                $invDate->copy()->addDays(30),
            );
        }

        // Unpaid (current, not overdue)
        for ($i = 0; $i < $final; $i++) {
            $invDate = $this->now->copy()->subDays(rand(1, 10));
            $makeInvoice(
                $clientIds[array_rand($clientIds)],
                'unpaid',
                $invDate,
                $this->now->copy()->addDays(rand(5, 25)),
            );
        }
    }

    // ═══════════════════════════════════════════════════════════
    //  HELPER: Service Usage Logs (for service-based org)
    // ═══════════════════════════════════════════════════════════

    private function createServiceUsage(int $orgId, array $clientIds, array $inventoryMap): void
    {
        $invIds = array_keys($inventoryMap);
        $users  = DB::table('users')->where('org_id', $orgId)->pluck('name', 'id');

        for ($i = 0; $i < 40; $i++) {
            $userId = $users->keys()->random();
            DB::table('service_usage_log')->insert([
                'org_id'        => $orgId,
                'client_id'     => $clientIds[array_rand($clientIds)],
                'inventory_id'  => $invIds[array_rand($invIds)],
                'quantity_used' => rand(1, 10),
                'used_by'       => $users[$userId],
                'date'          => $this->now->copy()->subDays(rand(0, 60))->toDateString(),
                'notes'         => collect([
                    'Regular weekly service',
                    'Emergency call-out',
                    'Monthly maintenance visit',
                    'Chemical treatment',
                    'Filter replacement',
                    'Pump repair service',
                    null,
                ])->random(),
                'created_at'    => $this->now,
                'updated_at'    => $this->now,
            ]);
        }
    }

    // ═══════════════════════════════════════════════════════════
    //  PRODUCT CATALOGS (per industry)
    // ═══════════════════════════════════════════════════════════

    private function medicalSupplies(): array
    {
        return [
            // [name, sku, category, unit, price]
            ['Surgical Gloves (Box 100)',          'MED-GLV100', 'PPE',              'box',  320.00],
            ['N95 Mask (Box 20)',                  'MED-N95',    'PPE',              'box',  480.00],
            ['Surgical Mask 3-Ply (Box 50)',       'MED-MSK50',  'PPE',              'box',  150.00],
            ['Face Shield',                        'MED-FSH',    'PPE',              'pcs',  45.00],
            ['Disposable Gown',                    'MED-GWN',    'PPE',              'pcs',  85.00],
            ['Digital Thermometer',                'MED-THERM',  'Diagnostics',      'pcs',  280.00],
            ['Pulse Oximeter',                     'MED-POX',    'Diagnostics',      'pcs',  650.00],
            ['Blood Pressure Monitor',             'MED-BPM',    'Diagnostics',      'pcs',  1200.00],
            ['Stethoscope',                        'MED-STETH',  'Diagnostics',      'pcs',  850.00],
            ['Syringe 5ml (Box 100)',              'MED-SYR5',   'Consumables',      'box',  220.00],
            ['Syringe 10ml (Box 100)',             'MED-SYR10',  'Consumables',      'box',  280.00],
            ['IV Set',                             'MED-IVS',    'Consumables',      'pcs',  45.00],
            ['Bandage Roll (Pack 12)',             'MED-BND12',  'Wound Care',       'pack', 180.00],
            ['Gauze Pad 4x4 (Pack 100)',           'MED-GZP',    'Wound Care',       'pack', 120.00],
            ['Adhesive Tape',                      'MED-TAPE',   'Wound Care',       'roll', 35.00],
            ['Alcohol 70% 1L',                     'MED-ALC1L',  'Antiseptics',      'btl',  95.00],
            ['Povidone Iodine 500ml',              'MED-PVD',    'Antiseptics',      'btl',  120.00],
            ['Hydrogen Peroxide 500ml',            'MED-H2O2',   'Antiseptics',      'btl',  65.00],
            ['Cotton Balls (Pack 100)',             'MED-CTN',    'Consumables',      'pack', 45.00],
            ['Tongue Depressor (Box 100)',          'MED-TDP',    'Consumables',      'box',  55.00],
            ['Disposable Bed Sheet',               'MED-DBSH',   'Linens',           'pcs',  25.00],
            ['Surgical Cap (Box 50)',              'MED-SCAP',   'PPE',              'box',  120.00],
            ['Shoe Cover (Box 50)',                'MED-SHCV',   'PPE',              'box',  95.00],
            ['Nebulizer Mask',                     'MED-NBMK',   'Respiratory',      'pcs',  180.00],
            ['Oxygen Cannula',                     'MED-OXCN',   'Respiratory',      'pcs',  45.00],
            ['Suture Kit',                         'MED-SUTR',   'Surgical',         'kit',  350.00],
            ['Catheter (Pack 10)',                 'MED-CATH',   'Consumables',      'pack', 420.00],
            ['Urine Container (Box 50)',           'MED-URCN',   'Lab Supplies',     'box',  180.00],
            ['Blood Collection Tube (Box 100)',    'MED-BCT',    'Lab Supplies',     'box',  320.00],
            ['Lancet (Box 200)',                   'MED-LNCT',   'Lab Supplies',     'box',  150.00],
            ['Glucometer Test Strip (Box 50)',     'MED-GLTS',   'Diagnostics',      'box',  580.00],
            ['Wheelchair',                         'MED-WCHR',   'Equipment',        'pcs',  4500.00],
            ['Walking Cane',                       'MED-WCNE',   'Equipment',        'pcs',  450.00],
            ['Hot/Cold Pack',                      'MED-HCPK',   'Therapy',          'pcs',  120.00],
            ['Elastic Bandage 3in',                'MED-ELBD',   'Wound Care',       'pcs',  65.00],
        ];
    }

    private function printingSupplies(): array
    {
        return [
            ['Vinyl Sticker Roll (50m)',           'PRT-VNYL50', 'Vinyl',         'roll',  2200.00],
            ['Vinyl Sticker Roll (100m)',          'PRT-VNY100', 'Vinyl',         'roll',  4000.00],
            ['Tarpaulin Roll (50m)',               'PRT-TARP50', 'Large Format',  'roll',  3500.00],
            ['Canvas Roll (30m)',                  'PRT-CNV30',  'Large Format',  'roll',  2800.00],
            ['Photo Paper Glossy A4 (100pk)',      'PRT-PPGA4',  'Paper',         'pack',  450.00],
            ['Photo Paper Matte A4 (100pk)',       'PRT-PPMA4',  'Paper',         'pack',  420.00],
            ['Cardstock A4 (Pack 50)',             'PRT-CRD50',  'Paper',         'pack',  280.00],
            ['Sticker Paper A4 (Pack 100)',        'PRT-STKA4',  'Paper',         'pack',  350.00],
            ['DTF Film A3 (Pack 100)',             'PRT-DTF100', 'Transfer',      'pack',  1200.00],
            ['DTF Powder White 1kg',               'PRT-DTFPW',  'Transfer',      'kg',    650.00],
            ['Sublimation Ink Cyan 100ml',         'PRT-SINC',   'Ink',           'btl',   280.00],
            ['Sublimation Ink Magenta 100ml',      'PRT-SINM',   'Ink',           'btl',   280.00],
            ['Sublimation Ink Yellow 100ml',       'PRT-SINY',   'Ink',           'btl',   280.00],
            ['Sublimation Ink Black 100ml',        'PRT-SINK',   'Ink',           'btl',   280.00],
            ['Eco-Solvent Ink Black 1L',           'PRT-ESIK',   'Ink',           'btl',   1800.00],
            ['Eco-Solvent Ink Cyan 1L',            'PRT-ESIC',   'Ink',           'btl',   1800.00],
            ['Laminating Film Roll (50m)',          'PRT-LAM50',  'Finishing',     'roll',  1500.00],
            ['Foam Board A1',                      'PRT-FBA1',   'Mounting',      'pcs',   120.00],
            ['Sintra Board 4x8 (3mm)',             'PRT-SB3M',   'Mounting',      'pcs',   450.00],
            ['Acrylic Sheet 2x3 (3mm)',            'PRT-ACR3M',  'Mounting',      'pcs',   380.00],
            ['Grommet Kit (Pack 100)',              'PRT-GRMT',   'Hardware',      'pack',  250.00],
            ['Cable Ties (Pack 100)',               'PRT-CBTIE',  'Hardware',      'pack',  55.00],
            ['Double-Sided Tape Roll',             'PRT-DST',    'Adhesives',     'roll',  85.00],
            ['Spray Adhesive Can',                 'PRT-SPADH',  'Adhesives',     'can',   280.00],
            ['X-Stand Banner Kit',                 'PRT-XSTN',   'Display',       'set',   450.00],
            ['Roll-Up Banner Stand',               'PRT-RUBS',   'Display',       'pcs',   650.00],
            ['T-Shirt Blank White (Pack 10)',      'PRT-TSHW',   'Apparel',       'pack',  850.00],
            ['Mug Blank White (Box 36)',           'PRT-MUGW',   'Sublimation',   'box',   1800.00],
            ['Keychain Blank (Pack 50)',            'PRT-KCHN',   'Sublimation',   'pack',  450.00],
            ['Heat Transfer Paper A4 (100pk)',     'PRT-HTPA4',  'Transfer',      'pack',  380.00],
        ];
    }

    private function sariSariProducts(): array
    {
        return [
            ['Coca-Cola 1.5L',                     'SS-COKE15',  'Beverages',     'btl',  65.00],
            ['Sprite 1.5L',                        'SS-SPR15',   'Beverages',     'btl',  65.00],
            ['Royal TruOrange 1.5L',               'SS-RTO15',   'Beverages',     'btl',  60.00],
            ['C2 Green Tea 500ml',                 'SS-C2GT',    'Beverages',     'btl',  25.00],
            ['Kopiko Brown (Sachet x30)',          'SS-KPK30',   'Coffee',        'pack', 165.00],
            ['Nescafe 3in1 (Sachet x30)',          'SS-NSC30',   'Coffee',        'pack', 195.00],
            ['Lucky Me Pancit Canton (Pack 6)',    'SS-LMPC6',   'Instant Noodles','pack', 78.00],
            ['Lucky Me Beef na Beef (Pack 6)',     'SS-LMBF6',   'Instant Noodles','pack', 78.00],
            ['Argentina Corned Beef 260g',         'SS-ARG260',  'Canned Goods',  'can',  58.00],
            ['Century Tuna Flakes 155g',           'SS-CTF155',  'Canned Goods',  'can',  38.00],
            ['Mega Sardines 155g',                 'SS-MSD155',  'Canned Goods',  'can',  22.00],
            ['UFC Banana Ketchup 320ml',           'SS-UFCK',    'Condiments',    'btl',  42.00],
            ['Silver Swan Soy Sauce 1L',           'SS-SWSS',    'Condiments',    'btl',  55.00],
            ['Datu Puti Vinegar 1L',               'SS-DPV1L',   'Condiments',    'btl',  38.00],
            ['Tide Powder Sachet (6pk)',            'SS-TIDE6',   'Detergent',     'pack', 60.00],
            ['Safeguard Soap (3pk)',               'SS-SFG3',    'Personal Care', 'pack', 85.00],
            ['Colgate Toothpaste 75ml',            'SS-CLGT',    'Personal Care', 'tube', 45.00],
            ['Palmolive Shampoo Sachet (12pk)',    'SS-PLM12',   'Personal Care', 'pack', 48.00],
            ['Bear Brand Powdered Milk 300g',      'SS-BBRM',    'Dairy',         'pack', 95.00],
            ['Eden Cheese 160g',                   'SS-EDEN',    'Dairy',         'pcs',  55.00],
            ['Skyflakes Crackers (10pk)',           'SS-SKFL',    'Snacks',        'pack', 55.00],
            ['Boy Bawang Cornick (Pack 10)',        'SS-BBOY',    'Snacks',        'pack', 80.00],
            ['Jack n Jill Chippy (Pack 10)',       'SS-CHPY',    'Snacks',        'pack', 70.00],
            ['Loaded Canister',                    'SS-LOAD',    'Telco',         'pcs',  varies(500, 1500)],
            ['Smart Load Card (Pack 10)',          'SS-SMRT',    'Telco',         'pack', 100.00],
        ];
    }

    private function autoPartsProducts(): array
    {
        return [
            ['Engine Oil 5W-30 (4L)',              'AP-EO5W4L',  'Fluids',       'gal',   580.00],
            ['Engine Oil 10W-40 (4L)',             'AP-EO10W4',  'Fluids',       'gal',   520.00],
            ['Brake Fluid DOT4 (500ml)',           'AP-BF4',     'Fluids',       'btl',   180.00],
            ['Coolant Green 1L',                   'AP-CLG1L',   'Fluids',       'btl',   150.00],
            ['ATF Fluid 1L',                       'AP-ATF1L',   'Fluids',       'btl',   220.00],
            ['Oil Filter (Universal)',             'AP-OFLTR',   'Filters',      'pcs',   180.00],
            ['Air Filter (Universal)',             'AP-AFLTR',   'Filters',      'pcs',   350.00],
            ['Cabin Filter (Universal)',           'AP-CFLTR',   'Filters',      'pcs',   280.00],
            ['Spark Plug NGK (Set 4)',             'AP-SPNGK',   'Ignition',     'set',   480.00],
            ['Spark Plug Denso (Set 4)',           'AP-SPDNS',   'Ignition',     'set',   520.00],
            ['Brake Pad Front (Set)',              'AP-BPFR',    'Brakes',       'set',   850.00],
            ['Brake Pad Rear (Set)',               'AP-BPRR',    'Brakes',       'set',   750.00],
            ['Brake Disc Front',                   'AP-BDFR',    'Brakes',       'pcs',   1200.00],
            ['Wiper Blade 22in',                   'AP-WB22',    'Wiper',        'pcs',   280.00],
            ['Wiper Blade 16in',                   'AP-WB16',    'Wiper',        'pcs',   220.00],
            ['Car Battery 12V 45AH',               'AP-BAT45',   'Electrical',   'pcs',   3800.00],
            ['Headlight Bulb H4',                  'AP-HBH4',    'Electrical',   'pcs',   250.00],
            ['Fuse Kit Assorted',                  'AP-FUSE',    'Electrical',   'kit',   120.00],
            ['Tire Valve Stem (Pack 10)',           'AP-TVS10',   'Tires',        'pack',  85.00],
            ['Tire Patch Kit',                     'AP-TPTCH',   'Tires',        'kit',   65.00],
            ['Serpentine Belt (Universal)',         'AP-SBLTU',   'Belts',        'pcs',   450.00],
            ['Radiator Hose (Universal)',           'AP-RDHSU',   'Cooling',      'pcs',   280.00],
            ['Thermostat (Universal)',              'AP-THERM',   'Cooling',      'pcs',   350.00],
            ['Power Steering Fluid 1L',            'AP-PSF1L',   'Fluids',       'btl',   180.00],
            ['Windshield Washer Fluid 1L',         'AP-WSF1L',   'Fluids',       'btl',   55.00],
        ];
    }

    private function flowerShopProducts(): array
    {
        return [
            ['Red Roses (Bundle 12)',              'FL-RROS12',  'Fresh Flowers', 'bundle', 350.00],
            ['White Roses (Bundle 12)',            'FL-WROS12',  'Fresh Flowers', 'bundle', 350.00],
            ['Sunflowers (Bundle 6)',              'FL-SUN6',    'Fresh Flowers', 'bundle', 280.00],
            ['Tulips Assorted (Bundle 10)',        'FL-TLP10',   'Fresh Flowers', 'bundle', 450.00],
            ['Baby\'s Breath (Bunch)',             'FL-BBRT',    'Fresh Flowers', 'bunch',  120.00],
            ['Carnations Pink (Bundle 12)',        'FL-CPNK',    'Fresh Flowers', 'bundle', 180.00],
            ['Orchid Stem (Single)',               'FL-ORCH1',   'Fresh Flowers', 'stem',   150.00],
            ['Eucalyptus Bunch',                   'FL-EUCL',    'Greens',        'bunch',  95.00],
            ['Fern Leaves (Bunch)',                'FL-FERN',    'Greens',        'bunch',  65.00],
            ['Floral Foam Block',                  'FL-FOAM',    'Supplies',      'pcs',    35.00],
            ['Cellophane Wrap Roll',               'FL-CLPH',    'Wrapping',      'roll',   180.00],
            ['Kraft Paper Roll',                   'FL-KRFT',    'Wrapping',      'roll',   120.00],
            ['Ribbon Satin (Roll)',                'FL-RBNS',    'Wrapping',      'roll',   65.00],
            ['Gift Box Small',                     'FL-GBSM',    'Packaging',     'pcs',    45.00],
            ['Gift Box Large',                     'FL-GBLG',    'Packaging',     'pcs',    85.00],
            ['Vase Ceramic Medium',                'FL-VSCM',    'Vases',         'pcs',    220.00],
            ['Vase Glass Tall',                    'FL-VSGT',    'Vases',         'pcs',    350.00],
            ['Dried Flowers Bouquet',              'FL-DRBQ',    'Dried',         'pcs',    280.00],
            ['Preserved Roses (Box 4)',            'FL-PRVR4',   'Preserved',     'box',    580.00],
            ['Greeting Card Blank (Pack 20)',      'FL-GCRD',    'Accessories',   'pack',   120.00],
            ['Lily Stargazer (Bundle 6)',           'FL-LILY6',   'Fresh Flowers', 'bundle', 320.00],
            ['Chrysanthemum White (Bundle 12)',     'FL-CHRW',    'Fresh Flowers', 'bundle', 160.00],
            ['Lavender Bunch',                     'FL-LVND',    'Fresh Flowers', 'bunch',  180.00],
            ['Peony Pink (Bundle 6)',              'FL-PEON6',   'Fresh Flowers', 'bundle', 520.00],
            ['Hydrangea Blue (Stem)',              'FL-HYDR',    'Fresh Flowers', 'stem',   180.00],
            ['Dahlia Mixed (Bundle 6)',            'FL-DAHL6',   'Fresh Flowers', 'bundle', 280.00],
            ['Gerbera Daisy (Bundle 12)',          'FL-GRBD',    'Fresh Flowers', 'bundle', 240.00],
            ['Tissue Paper Colored (Pack 50)',     'FL-TISU',    'Wrapping',      'pack',   85.00],
            ['Wicker Basket Small',                'FL-WKBS',    'Packaging',     'pcs',    150.00],
            ['Wicker Basket Large',                'FL-WKBL',    'Packaging',     'pcs',    250.00],
            ['Moss Sheet (Pack 5)',                'FL-MOSS',    'Greens',        'pack',   75.00],
            ['Floral Wire (Roll)',                 'FL-FWIR',    'Supplies',      'roll',   45.00],
            ['Floral Tape Green (Pack 3)',         'FL-FTGR',    'Supplies',      'pack',   55.00],
            ['Succulent Pot Small',                'FL-SCPT',    'Plants',        'pcs',    120.00],
        ];
    }

    private function bakeryProducts(): array
    {
        return [
            ['Bread Flour (25kg)',                 'BK-BFLR25',  'Flour',          'sack',  750.00],
            ['Cake Flour (25kg)',                  'BK-CFLR25',  'Flour',          'sack',  850.00],
            ['All Purpose Flour (25kg)',           'BK-AFLR25',  'Flour',          'sack',  680.00],
            ['White Sugar (50kg)',                 'BK-WSGR50',  'Sugar',          'sack',  2200.00],
            ['Brown Sugar (50kg)',                 'BK-BSGR50',  'Sugar',          'sack',  2000.00],
            ['Butter Unsalted (Block 10kg)',       'BK-BTRU',    'Dairy',          'block', 2800.00],
            ['Margarine (10kg)',                   'BK-MARG',    'Dairy',          'block', 1200.00],
            ['Eggs (Tray 30)',                     'BK-EGG30',   'Dairy',          'tray',  210.00],
            ['Fresh Milk (10L)',                   'BK-FMK10',   'Dairy',          'gal',   520.00],
            ['Yeast Instant (500g)',               'BK-YSNT',    'Leavening',      'pack',  95.00],
            ['Baking Powder (1kg)',                'BK-BKPW',    'Leavening',      'can',   120.00],
            ['Vanilla Extract (500ml)',            'BK-VNL5',    'Flavoring',      'btl',   280.00],
            ['Chocolate Chips (1kg)',              'BK-CCHP',    'Chocolate',      'pack',  350.00],
            ['Cocoa Powder (1kg)',                 'BK-CCPW',    'Chocolate',      'pack',  280.00],
            ['Fondant White (1kg)',                'BK-FNDW',    'Decorating',     'pack',  220.00],
            ['Sprinkles Assorted (500g)',          'BK-SPRK',    'Decorating',     'jar',   150.00],
            ['Pastry Box 8in (Pack 25)',           'BK-PBX8',    'Packaging',      'pack',  180.00],
            ['Pastry Box 12in (Pack 25)',          'BK-PBX12',   'Packaging',      'pack',  250.00],
            ['Cupcake Liner (Pack 500)',           'BK-CCLN',    'Packaging',      'pack',  85.00],
            ['Piping Tips Set (12pc)',             'BK-PTIP',    'Tools',          'set',   320.00],
            ['Cake Board 8in (Pack 10)',           'BK-CBD8',    'Packaging',      'pack',  95.00],
            ['Parchment Paper Roll (50m)',         'BK-PRCH',    'Baking',         'roll',  180.00],
            ['Whipping Cream 1L',                  'BK-WHCM',    'Dairy',          'carton',250.00],
            ['Cream Cheese 1kg',                   'BK-CRCH',    'Dairy',          'pack',  380.00],
            ['Food Coloring Gel Set (12)',          'BK-FCGS',    'Decorating',     'set',   420.00],
        ];
    }

    private function phoneRepairParts(): array
    {
        return [
            ['iPhone 15 Screen Assembly',           'TR-IP15SC',  'iPhone',    'pcs',  2800.00],
            ['iPhone 14 Screen Assembly',           'TR-IP14SC',  'iPhone',    'pcs',  2200.00],
            ['iPhone 13 Screen Assembly',           'TR-IP13SC',  'iPhone',    'pcs',  1800.00],
            ['iPhone 12 Battery',                   'TR-IP12BT',  'iPhone',    'pcs',  650.00],
            ['iPhone 13 Battery',                   'TR-IP13BT',  'iPhone',    'pcs',  750.00],
            ['Samsung S24 Screen OLED',             'TR-S24SC',   'Samsung',   'pcs',  3500.00],
            ['Samsung S23 Screen OLED',             'TR-S23SC',   'Samsung',   'pcs',  2800.00],
            ['Samsung A54 Screen',                  'TR-A54SC',   'Samsung',   'pcs',  1200.00],
            ['Samsung A34 Battery',                 'TR-A34BT',   'Samsung',   'pcs',  450.00],
            ['Xiaomi 14 Screen',                    'TR-XI14SC',  'Xiaomi',    'pcs',  1500.00],
            ['Xiaomi Redmi Note 13 Screen',         'TR-XRN13',   'Xiaomi',    'pcs',  800.00],
            ['Lightning Port (iPhone)',             'TR-LPORT',   'Parts',     'pcs',  180.00],
            ['USB-C Port (Universal)',              'TR-USBCP',   'Parts',     'pcs',  150.00],
            ['Pentalobe Screwdriver Set',           'TR-PNTLB',   'Tools',     'set',  120.00],
            ['Suction Cup Tool',                    'TR-SUCTN',   'Tools',     'pcs',  45.00],
            ['Spudger Plastic (Pack 5)',            'TR-SPDGR',   'Tools',     'pack', 35.00],
            ['Heat Gun 850W',                       'TR-HTGN',    'Tools',     'pcs',  1200.00],
            ['Adhesive Tape Strips (Pack 20)',      'TR-ADHTP',   'Parts',     'pack', 120.00],
            ['Tempered Glass iPhone 15',            'TR-TGIP15',  'Accessories','pcs',  85.00],
            ['Tempered Glass Samsung S24',          'TR-TGS24',   'Accessories','pcs',  95.00],
            ['iPhone 14 Battery',                   'TR-IP14BT',  'iPhone',    'pcs',  700.00],
            ['iPhone 15 Battery',                   'TR-IP15BT',  'iPhone',    'pcs',  850.00],
            ['Samsung A14 Screen',                  'TR-A14SC',   'Samsung',   'pcs',  650.00],
            ['Samsung S22 Screen OLED',             'TR-S22SC',   'Samsung',   'pcs',  2400.00],
            ['Xiaomi Redmi Note 12 Screen',         'TR-XRN12',   'Xiaomi',    'pcs',  700.00],
            ['OPPO A78 Screen',                     'TR-OPA78',   'OPPO',      'pcs',  900.00],
            ['Vivo Y36 Screen',                     'TR-VVY36',   'Vivo',      'pcs',  750.00],
            ['iPhone 13 Back Glass',                'TR-IP13BG',  'iPhone',    'pcs',  450.00],
            ['Samsung S23 Battery',                 'TR-S23BT',   'Samsung',   'pcs',  550.00],
            ['Isopropyl Alcohol 99% (500ml)',       'TR-IPA99',   'Supplies',  'btl',  120.00],
            ['Anti-Static Wrist Strap',             'TR-ASWS',    'Tools',     'pcs',  65.00],
            ['Soldering Iron 60W',                  'TR-SLDR',    'Tools',     'pcs',  450.00],
            ['Solder Wire Lead-Free (100g)',        'TR-SLWF',    'Supplies',  'roll', 85.00],
            ['Phone Case Clear (Assorted)',         'TR-PCCLR',   'Accessories','pcs',  45.00],
        ];
    }

    private function laundryProducts(): array
    {
        return [
            ['Laundry Detergent Powder (25kg)',    'LN-DTP25',   'Detergent',   'sack', 850.00],
            ['Fabric Softener (20L)',              'LN-FSF20',   'Softener',    'gal',  480.00],
            ['Bleach (20L)',                        'LN-BLC20',   'Bleach',      'gal',  320.00],
            ['Stain Remover (5L)',                  'LN-STRM5',   'Treatment',   'gal',  280.00],
            ['Laundry Bag Large',                  'LN-BGLG',    'Supplies',    'pcs',  25.00],
            ['Laundry Bag Medium',                 'LN-BGMD',    'Supplies',    'pcs',  20.00],
            ['Clothes Hanger (Pack 20)',            'LN-HNG20',   'Supplies',    'pack', 85.00],
            ['Dryer Sheet (Box 100)',              'LN-DRS100',  'Softener',    'box',  150.00],
            ['Washing Machine Cleaner',             'LN-WMCL',    'Maintenance', 'pcs',  120.00],
            ['Lint Roller (Pack 3)',               'LN-LNTR',    'Supplies',    'pack', 65.00],
            ['Receipt Roll (Pack 5)',              'LN-RCPT',    'Supplies',    'pack', 75.00],
            ['Plastic Packaging (Roll)',            'LN-PLPK',    'Packaging',   'roll', 180.00],
            ['Fabric Conditioner Sachet (Box 50)',  'LN-FCS50',   'Softener',    'box',  220.00],
            ['Oxy Clean Powder (5kg)',              'LN-OXY5',    'Treatment',   'bag',  380.00],
            ['Color Safe Bleach (5L)',              'LN-CSB5',    'Bleach',      'gal',  250.00],
            ['Mesh Wash Bag (Pack 5)',              'LN-MWB5',    'Supplies',    'pack', 95.00],
            ['Laundry Tag Labels (Roll 500)',       'LN-TAG5',    'Supplies',    'roll', 120.00],
            ['Iron Spray Starch (500ml)',           'LN-IRSS',    'Treatment',   'btl',  85.00],
            ['Garment Cover (Pack 10)',             'LN-GCVR',    'Packaging',   'pack', 150.00],
            ['Spot Cleaner Spray (500ml)',          'LN-SPCL',    'Treatment',   'btl',  120.00],
            ['Anti-Bacterial Soak (5L)',            'LN-ABS5',    'Treatment',   'gal',  320.00],
            ['Pressing Cloth (Pack 3)',             'LN-PRCL',    'Supplies',    'pack', 55.00],
            ['Drying Rack Foldable',                'LN-DRYF',    'Equipment',   'pcs',  450.00],
            ['Steam Iron',                          'LN-SIRN',    'Equipment',   'pcs',  1200.00],
            ['Laundry Scale Digital',                'LN-SCLD',    'Equipment',   'pcs',  650.00],
            ['Coin Box Tokens (Pack 50)',           'LN-CBTK',    'Supplies',    'pack', 250.00],
            ['Fragrance Booster Beads (1kg)',       'LN-FBB1',    'Softener',    'pack', 180.00],
            ['Delicate Wash Liquid (5L)',           'LN-DWL5',    'Detergent',   'gal',  350.00],
            ['Laundry Basket Stackable',            'LN-BSTK',    'Equipment',   'pcs',  280.00],
            ['Rubber Gloves (Pack 6)',              'LN-RGLV',    'Supplies',    'pack', 95.00],
            ['Detergent Dispenser',                 'LN-DTDP',    'Equipment',   'pcs',  180.00],
            ['Change Machine Rolls (Pack 5)',       'LN-CMRL',    'Supplies',    'pack', 150.00],
            ['Laundry Cart Rolling',                'LN-LCRT',    'Equipment',   'pcs',  850.00],
            ['Wrinkle Release Spray (500ml)',       'LN-WRRS',    'Treatment',   'btl',  95.00],
        ];
    }

    private function webAgencyProducts(): array
    {
        return [
            ['Domain Registration (.com)',         'WA-DCOM',    'Domains',     'pcs',  600.00],
            ['Domain Registration (.ph)',          'WA-DPH',     'Domains',     'pcs',  1200.00],
            ['SSL Certificate (1yr)',              'WA-SSL1',    'Security',    'pcs',  1500.00],
            ['Web Hosting Basic (1yr)',            'WA-WHB1',    'Hosting',     'pcs',  2400.00],
            ['Web Hosting Pro (1yr)',              'WA-WHP1',    'Hosting',     'pcs',  4800.00],
            ['Cloud Server (1mo)',                 'WA-CS1M',    'Hosting',     'pcs',  3500.00],
            ['Google Workspace License (1yr)',     'WA-GWS1',    'Licenses',    'pcs',  2880.00],
            ['Adobe CC License (1mo)',             'WA-ACC1',    'Licenses',    'pcs',  2800.00],
            ['Figma Pro License (1yr)',            'WA-FGM1',    'Licenses',    'pcs',  7200.00],
            ['Stock Photo Pack (100)',             'WA-SP100',   'Media',       'pack', 2500.00],
            ['Custom Logo Design',                 'WA-LOGO',    'Design',      'pcs',  5000.00],
            ['Landing Page Development',           'WA-LNDP',    'Development', 'pcs',  15000.00],
            ['Full Website Development',           'WA-FWEB',    'Development', 'pcs',  35000.00],
            ['Mobile App Development',             'WA-MAPP',    'Development', 'pcs',  50000.00],
            ['SEO Package (1mo)',                  'WA-SEO1',    'Marketing',   'pcs',  8000.00],
            ['Social Media Mgmt (1mo)',            'WA-SMM1',    'Marketing',   'pcs',  12000.00],
            ['UI/UX Design Package',               'WA-UIXP',    'Design',      'pcs',  20000.00],
            ['Email Template Design',              'WA-EMTL',    'Design',      'pcs',  3000.00],
            ['Website Maintenance (1mo)',           'WA-WMT1',    'Support',     'pcs',  5000.00],
            ['Consulting (per hour)',               'WA-CNHR',    'Services',    'hr',   2000.00],
            ['E-Commerce Setup',                    'WA-ECOM',    'Development', 'pcs',  25000.00],
            ['CMS Integration',                     'WA-CMSI',    'Development', 'pcs',  15000.00],
            ['API Development',                     'WA-APID',    'Development', 'pcs',  20000.00],
            ['Database Design',                     'WA-DBDS',    'Development', 'pcs',  10000.00],
            ['Performance Optimization',            'WA-PERF',    'Services',    'pcs',  8000.00],
            ['Security Audit',                      'WA-SECA',    'Security',    'pcs',  12000.00],
            ['Content Writing (per page)',          'WA-CWPG',    'Content',     'pcs',  1500.00],
            ['Copywriting Package (10 pages)',      'WA-CW10',    'Content',     'pack', 12000.00],
            ['Brand Guidelines Package',            'WA-BRGD',    'Design',      'pcs',  15000.00],
            ['Business Card Design',                'WA-BCDS',    'Design',      'pcs',  2500.00],
            ['Social Media Graphics (10)',          'WA-SMG10',   'Design',      'pack', 5000.00],
            ['Video Editing (per minute)',          'WA-VED1',    'Media',       'min',  2000.00],
            ['Photography Package',                 'WA-PHOT',    'Media',       'pcs',  8000.00],
            ['Domain Privacy Protection (1yr)',     'WA-DPRV',    'Domains',     'pcs',  500.00],
        ];
    }

    private function poolServiceProducts(): array
    {
        return [
            ['Chlorine Granules (10kg)',            'PL-CLRN10',  'Chemicals',     'bag',  850.00],
            ['Chlorine Tablets (5kg)',              'PL-CLRT5',   'Chemicals',     'pail', 650.00],
            ['pH Plus (5kg)',                       'PL-PHPL5',   'Chemicals',     'bag',  420.00],
            ['pH Minus (5kg)',                      'PL-PHMN5',   'Chemicals',     'bag',  380.00],
            ['Algaecide (5L)',                      'PL-ALGC5',   'Chemicals',     'gal',  520.00],
            ['Pool Clarifier (1L)',                'PL-CLAR1',   'Chemicals',     'btl',  280.00],
            ['Pool Shock Treatment (1kg)',          'PL-SHCK1',   'Chemicals',     'pack', 350.00],
            ['Filter Sand (25kg)',                  'PL-FSND25',  'Filtration',    'bag',  450.00],
            ['Filter Cartridge',                    'PL-FLTRC',   'Filtration',    'pcs',  650.00],
            ['Pool Pump Motor 1HP',                'PL-PMPM1',   'Equipment',     'pcs',  8500.00],
            ['Skimmer Net',                        'PL-SKMR',    'Tools',         'pcs',  280.00],
            ['Pool Brush 18in',                    'PL-BRSH18',  'Tools',         'pcs',  350.00],
            ['Vacuum Head',                        'PL-VCHD',    'Tools',         'pcs',  450.00],
            ['Vacuum Hose 10m',                    'PL-VHS10',   'Tools',         'pcs',  850.00],
            ['Test Kit (pH/Chlorine)',              'PL-TSTK',    'Testing',       'kit',  220.00],
            ['Test Strips (Pack 50)',              'PL-TSTR50',  'Testing',       'pack', 180.00],
            ['Pool Light LED Underwater',          'PL-PLLED',   'Equipment',     'pcs',  2500.00],
            ['Tile Grout (5kg)',                   'PL-TLGR5',   'Repair',        'bag',  320.00],
            ['PVC Pipe 2in (3m)',                  'PL-PVC2',    'Plumbing',      'pcs',  85.00],
            ['PVC Elbow 2in',                      'PL-PVEL2',   'Plumbing',      'pcs',  25.00],
            ['Pool Cover (Custom per sqm)',        'PL-PCVR',    'Accessories',   'sqm',  450.00],
            ['Solar Blanket (per sqm)',            'PL-SLRB',    'Accessories',   'sqm',  350.00],
            ['Pool Heater Element',                 'PL-PHTR',    'Equipment',     'pcs',  3500.00],
            ['Sand Filter Valve',                   'PL-SFVL',    'Filtration',    'pcs',  1200.00],
            ['Pressure Gauge',                      'PL-PRSG',    'Filtration',    'pcs',  280.00],
            ['Pool Timer Digital',                  'PL-PTMR',    'Equipment',     'pcs',  850.00],
            ['Chlorine Float Dispenser',            'PL-CFLD',    'Chemicals',     'pcs',  120.00],
            ['Telescoping Pole 5m',                 'PL-TPOL5',   'Tools',         'pcs',  650.00],
            ['Pool Drain Cover',                    'PL-PDCV',    'Plumbing',      'pcs',  180.00],
            ['Return Jet Fitting',                  'PL-RTJT',    'Plumbing',      'pcs',  95.00],
            ['Skimmer Basket Replacement',          'PL-SKBR',    'Filtration',    'pcs',  220.00],
            ['Waterproof Sealant (1L)',             'PL-WSLNT',   'Repair',        'btl',  280.00],
            ['Pool Thermometer',                    'PL-PTHM',    'Testing',       'pcs',  85.00],
            ['Automatic Pool Cleaner',              'PL-APCL',    'Equipment',     'pcs',  6500.00],
        ];
    }

    // ═══════════════════════════════════════════════════════════
    //  SUMMARY
    // ═══════════════════════════════════════════════════════════

    private function printSummary(): void
    {
        $this->command->newLine();
        $this->command->info('═══════════════════════════════════════════════════════════════');
        $this->command->info('  ✅  Realistic Launch Seeder Complete');
        $this->command->info('═══════════════════════════════════════════════════════════════');

        $orgs = DB::table('orgs')
            ->select('orgs.*')
            ->where('orgs.id', '>', 3)          // skip the 3 pre-existing orgs
            ->get();

        $rows = [];
        foreach ($orgs as $org) {
            $userCount    = DB::table('users')->where('org_id', $org->id)->count();
            $clientCount  = DB::table('clients')->where('org_id', $org->id)->count();
            $invCount     = DB::table('inventory')->where('org_id', $org->id)->count();
            $invoiceCount = DB::table('invoices')->where('org_id', $org->id)->count();
            $oosCount     = DB::table('inventory')->where('org_id', $org->id)->where('qty_on_hand', 0)->count();

            $rows[] = [
                $org->id,
                mb_substr($org->name, 0, 25),
                $org->plan,
                $org->subscription_status,
                $userCount,
                $clientCount,
                $invCount . " ({$oosCount} OOS)",
                $invoiceCount,
            ];
        }

        $this->command->table(
            ['ID', 'Organization', 'Plan', 'Status', 'Users', 'Clients', 'Inventory', 'Invoices'],
            $rows
        );

        $this->command->newLine();
        $this->command->info('All users have password: password123');
        $this->command->info('Login with any user email above to explore different orgs.');
        $this->command->newLine();

        $totalOrgs     = count($orgs);
        $totalUsers    = DB::table('users')->where('org_id', '>', 3)->count();
        $totalInvoices = DB::table('invoices')->where('org_id', '>', 3)->count();

        $this->command->table(['Totals', 'Count'], [
            ['New Orgs',     $totalOrgs],
            ['New Users',    $totalUsers],
            ['New Invoices', $totalInvoices],
        ]);
    }
}

/**
 * Helper: random price in a range (for sari-sari store items with variable pricing)
 */
function varies(int $min, int $max): float
{
    return (float) rand($min, $max);
}
