<?php

namespace App\Console\Commands;

use App\Models\CashSession;
use App\Models\EmployeePartLoan;
use App\Models\Finance;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CorrectEmployeePartLoanFinanceCommand extends Command
{
    protected $signature = 'employee-part-loans:fix-finance-posting {--dry-run : Preview changes without writing to the database}';

    protected $description = 'Repair Bon Sparepart Karyawan finance postings into revenue, HPP, and receivable records idempotently.';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $loans = EmployeePartLoan::query()
            ->with(['employee', 'items'])
            ->whereIn('status', [
                EmployeePartLoan::STATUS_ISSUED,
                EmployeePartLoan::STATUS_PARTIALLY_PAID,
                EmployeePartLoan::STATUS_PAID,
                EmployeePartLoan::STATUS_RETURNED,
            ])
            ->get();

        $this->info(($dryRun ? 'Previewing' : 'Repairing').' finance posting for '.$loans->count().' employee part loan(s).');

        $repaired = 0;

        foreach ($loans as $loan) {
            $legacyExpenseCount = $this->legacyExpenseQuery($loan)->count();
            $legacyRevenueCount = $this->legacyRevenueQuery($loan)->count();
            $needsRepair = $legacyExpenseCount > 0
                || $legacyRevenueCount > 0
                || ! $this->postingExists('employee_part_loan_revenue', 'Pendapatan Bon Sparepart Karyawan', $loan->id)
                || ! $this->postingExists('employee_part_loan_hpp', 'HPP Bon Sparepart Karyawan', $loan->id)
                || ! $this->postingExists('employee_part_loan_receivable', 'Piutang Bon Sparepart Karyawan', $loan->id);

            if (! $needsRepair) {
                continue;
            }

            $repaired++;
            $this->line(sprintf(
                '- %s: charge=%s cost=%s legacy_expense=%d legacy_revenue=%d',
                $loan->loan_number,
                number_format((float) $loan->total_charge_price, 2, '.', ''),
                number_format((float) $loan->total_cost_price, 2, '.', ''),
                $legacyExpenseCount,
                $legacyRevenueCount,
            ));

            if ($dryRun) {
                continue;
            }

            DB::transaction(function () use ($loan): void {
                $date = $loan->issued_date?->toDateString() ?: now()->toDateString();
                $employeeName = $loan->employee?->name ?? 'Karyawan';
                $session = CashSession::active()->latest('opened_at')->first();
                $createdBy = $loan->issued_by ?? $loan->created_by;

                $this->legacyRevenueQuery($loan)->get()->each(function (Finance $legacyRevenue) use ($loan): void {
                    if ($this->postingExists('employee_part_loan_revenue', 'Pendapatan Bon Sparepart Karyawan', $loan->id)) {
                        $legacyRevenue->delete();

                        return;
                    }

                    $legacyRevenue->update(['source' => 'employee_part_loan_revenue']);
                });

                $this->legacyExpenseQuery($loan)->delete();

                $this->upsertPosting($loan, 'employee_part_loan_revenue', 'Pendapatan Bon Sparepart Karyawan', [
                    'cash_session_id' => $session?->id,
                    'type' => 'income',
                    'nominal' => $loan->total_charge_price,
                    'note' => 'Pendapatan bon sparepart karyawan '.$employeeName.' - '.$loan->loan_number,
                    'recorded_at' => $date,
                    'impact_cash' => false,
                    'debt_direction' => null,
                    'created_by' => $createdBy,
                ]);

                $this->upsertPosting($loan, 'employee_part_loan_hpp', 'HPP Bon Sparepart Karyawan', [
                    'cash_session_id' => $session?->id,
                    'type' => 'expense',
                    'nominal' => $loan->total_cost_price,
                    'note' => 'HPP bon sparepart karyawan '.$employeeName.' - '.$loan->loan_number,
                    'recorded_at' => $date,
                    'impact_cash' => false,
                    'debt_direction' => null,
                    'created_by' => $createdBy,
                ]);

                $this->upsertPosting($loan, 'employee_part_loan_receivable', 'Piutang Bon Sparepart Karyawan', [
                    'cash_session_id' => $session?->id,
                    'type' => 'income',
                    'nominal' => $loan->total_charge_price,
                    'note' => 'Piutang bon sparepart karyawan '.$employeeName.' - '.$loan->loan_number,
                    'recorded_at' => $date,
                    'impact_cash' => false,
                    'debt_direction' => 'in',
                    'created_by' => $createdBy,
                ]);
            });
        }

        $this->info(($dryRun ? 'Would repair' : 'Repaired').' '.$repaired.' loan(s).');

        return self::SUCCESS;
    }

    private function legacyExpenseQuery(EmployeePartLoan $loan)
    {
        return Finance::query()
            ->where('reference_type', 'employee_part_loan')
            ->where('reference_id', $loan->id)
            ->where('type', 'expense')
            ->where('category', 'Bon Sparepart Karyawan')
            ->where(function ($query) use ($loan) {
                $query->where('source', 'employee_part_loan')
                    ->orWhere('nominal', (float) $loan->total_charge_price);
            });
    }

    private function legacyRevenueQuery(EmployeePartLoan $loan)
    {
        return Finance::query()
            ->where('source', 'employee_part_loan')
            ->where('reference_type', 'employee_part_loan')
            ->where('reference_id', $loan->id)
            ->where('type', 'income')
            ->where('category', 'Pendapatan Bon Sparepart Karyawan');
    }

    private function postingExists(string $source, string $category, int $loanId): bool
    {
        return Finance::query()
            ->where('source', $source)
            ->where('reference_type', 'employee_part_loan')
            ->where('reference_id', $loanId)
            ->where('category', $category)
            ->exists();
    }

    private function upsertPosting(EmployeePartLoan $loan, string $source, string $category, array $values): void
    {
        Finance::query()->updateOrCreate([
            'source' => $source,
            'reference_type' => 'employee_part_loan',
            'reference_id' => $loan->id,
            'category' => $category,
        ], $values);
    }
}
