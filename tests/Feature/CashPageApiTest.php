<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CashPageApiTest extends TestCase
{
    use RefreshDatabase;

    private function cashier(): User
    {
        $user = User::factory()->create();
        $view = Permission::firstOrCreate(
            ['slug' => 'finance.view'],
            ['name' => 'Lihat Keuangan'],
        );
        $create = Permission::firstOrCreate(
            ['slug' => 'finance.create_expense'],
            ['name' => 'Buat Pengeluaran'],
        );
        $role = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin']);
        $role->permissions()->syncWithoutDetaching([$view->id, $create->id]);
        $user->roles()->syncWithoutDetaching([$role->id]);
        $token = Str::random(60);
        $user->forceFill(['api_token' => hash('sha256', $token)])->save();
        $this->withHeader('Authorization', 'Bearer '.$token);
        return $user;
    }

    public function test_cash_page_can_read_active_session_and_expenses_as_cashier(): void
    {
        $this->cashier();
        Category::create(['name' => 'Beli Bahan']);

        $session = $this->postJson('/api/v1/cash-sessions', ['opening_balance' => 100000])
            ->assertCreated()
            ->json('data');

        $this->postJson('/api/v1/finances', [
            'type' => 'expense',
            'category' => 'Beli Bahan',
            'nominal' => 25000,
            'recorded_at' => now()->toDateString(),
        ])->assertCreated();

        $list = $this->getJson('/api/v1/cash-sessions?per_page=50')
            ->assertOk()
            ->json('data');

        $this->assertIsArray($list);
        $this->assertNotEmpty($list);
        $this->assertTrue((bool) $list[0]['active']);
        $this->assertIsString($list[0]['opening_balance']);
        $this->assertArrayHasKey('opened_by', $list[0]);
        $this->assertArrayHasKey('closed_by', $list[0]);

        $expenses = $this->getJson('/api/v1/cash-sessions/'.$session['id'].'/expenses?per_page=100')
            ->assertOk()
            ->json('data');

        $this->assertCount(1, $expenses);
        $this->assertIsString($expenses[0]['nominal']);
        $this->assertSame('Beli Bahan', $expenses[0]['category']);
        $this->assertSame('25000.00', (string) $expenses[0]['nominal']);
        $this->assertSame('1', (string) $expenses[0]['impact_cash']);

        $categories = $this->getJson('/api/v1/categories?per_page=100')
            ->assertOk()
            ->json('data');
        $this->assertIsArray($categories);
        $this->assertNotEmpty($categories);
    }
}
