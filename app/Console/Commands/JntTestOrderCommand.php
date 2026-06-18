<?php
namespace App\Console\Commands;
use App\Models\JntAreaMapping; use App\Tenancy\Support\TenantManager;
class JntTestOrderCommand extends BaseJntTestCommand { protected $signature='jnt:test-order {--tenant=} {--mapping-id=}'; protected $description='Show safe test J&T order context for a tenant.'; public function handle(TenantManager $tenantManager): int { $this->switchTenant($tenantManager); $m=JntAreaMapping::findOrFail($this->option('mapping-id')); $this->warn('Buat shipment transaksi tenant lalu gunakan create billing untuk order nyata. Mapping: '.$m->id.' '.$m->destination_code.'/'.$m->receiver_area); return self::SUCCESS; } }
