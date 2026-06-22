<?php

namespace Tests\Feature;

use App\Models\CashAccount;
use App\Models\Finance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceManualEditTest extends TestCase
{
    use RefreshDatabase;

    public function test_manual_finance_transaction_can_be_updated_and_cash_balance_is_adjusted(): void
    {
        $this->withoutMiddleware();

        CashAccount::create(['name' => 'Kas Toko', 'balance' => 100000]);
        $finance = Finance::create([
            'type' => 'expense',
            'category' => 'Operasional',
            'nominal' => 25000,
            'note' => 'Salah input',
            'recorded_at' => '2026-06-20',
            'impact_cash' => true,
        ]);

        $response = $this->put(route('finances.manual.update', $finance), [
            'category' => 'Listrik',
            'nominal' => 15000,
            'note' => 'Koreksi biaya listrik',
            'recorded_at' => '2026-06-21',
        ]);

        $response->assertRedirect(route('finances.index'));
        $this->assertDatabaseHas('finances', [
            'id' => $finance->id,
            'category' => 'Listrik',
            'nominal' => 15000,
            'note' => 'Koreksi biaya listrik',
            'recorded_at' => '2026-06-21 00:00:00',
            'impact_cash' => true,
        ]);
        $this->assertSame(110000.0, (float) CashAccount::where('name', 'Kas Toko')->value('balance'));
    }

    public function test_automatic_finance_transaction_cannot_be_updated_from_manual_edit_route(): void
    {
        $this->withoutMiddleware();

        $finance = Finance::create([
            'type' => 'income',
            'category' => 'Penjualan',
            'source' => 'pos',
            'reference_id' => 123,
            'reference_type' => 'pos',
            'nominal' => 50000,
            'recorded_at' => '2026-06-20',
            'impact_cash' => true,
        ]);

        $response = $this->put(route('finances.manual.update', $finance), [
            'category' => 'Koreksi',
            'nominal' => 40000,
            'recorded_at' => '2026-06-21',
        ]);

        $response->assertRedirect(route('finances.index'));
        $this->assertDatabaseHas('finances', [
            'id' => $finance->id,
            'category' => 'Penjualan',
            'nominal' => 50000,
            'source' => 'pos',
        ]);
    }
}
