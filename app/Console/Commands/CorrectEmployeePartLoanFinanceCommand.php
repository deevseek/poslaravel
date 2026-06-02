<?php

namespace App\Console\Commands;

use App\Models\CashSession;
use App\Models\EmployeePartLoan;
use App\Models\Finance;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CorrectEmployeePartLoanFinanceCommand extends Command
{
    protected $signature = 'employee-part-loans:correct-finance {--apply : Apply changes instead of dry-run} {--mode=reversal : Correction mode: reversal or update}';

    protected $description = 'Correct legacy Bon Sparepart Karyawan finance postings into income, HPP, and receivable records idempotently.';

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');
        $mode = strtolower((string) $this->option('mode'));

        if (! in_array($mode, ['reversal', 'update'], true)) {
            $this->error('Mode harus reversal atau update.');

            return self::FAILURE;
        }

        $loans = EmployeePartLoan::query()
            ->with(['employee', 'items'])
            ->whereNotNull('issued_date')
            ->whereIn('status', [
                EmployeePartLoan::STATUS_ISSUED,
                EmployeePartLoan::STATUS_PARTIALLY_PAID,
                EmployeePartLoan::STATUS_PAID,
                EmployeePartLoan::STATUS_RETURNED,
            ])
            ->get();

        $this->info(($apply ? 'Applying' : 'Dry-run').' finance correction for '.$loans->count().' employee part loan(s).');

        $changed = 0;

        foreach ($loans as $loan) {
            $legacy = Finance::query()
                ->where('source', 'employee_part_loan')
                ->where('reference_type', 'employee_part_loan')
                ->where('reference_id', $loan->id)
                ->where('type', 'expense')
                ->where('category', 'Bon Sparepart Karyawan')
                ->first();

            $needsCorrection = $legacy !== null
                || ! $this->postingExists('employee_part_loan', 'Pendapatan Bon Sparepart Karyawan', $loan->id)
                || ! $this->postingExists('employee_part_loan_hpp', 'HPP Bon Sparepart Karyawan', $loan->id)
                || ! $this->postingExists('employee_part_loan_receivable', 'Piutang Bon Sparepart Karyawan', $loan->id);

            if (! $needsCorrection) {
                continue;
            }

            $changed++;
            $this->line(sprintf(
                '- %s: charge=%s cost=%s legacy=%s',
                $loan->loan_number,
                number_format((float) $loan->total_charge_price, 2, '.', ''),
                number_format((float) $loan->total_cost_price, 2, '.', ''),
                $legacy ? 'yes' : 'no'
            ));

            if (! $apply) {
                continue;
            }

            DB::transaction(function () use ($loan, $legacy, $mode): void {
                $date = $loan->issued_date?->toDateString() ?: now()->toDateString();
                $employeeName = $loan->employee?->name ?? 'Karyawan';
                $session = CashSession::active()->latest('opened_at')->first();

                if ($legacy && $mode === 'update') {
                    $legacy->update([
                        'type' => 'income',
                        'category' => 'Pendapatan Bon Sparepart Karyawan',
                        'nominal' => $loan->total_charge_price,
                        'note' => 'Pendapatan bon sparepart karyawan '.$employeeName.' - '.$loan->loan_number,
                        'recorded_at' => $date,
                        'impact_cash' => false,
                        'debt_direction' => null,
                    ]);
                } else {
                    $this->upsertPosting($loan, 'employee_part_loan', 'Pendapatan Bon Sparepart Karyawan', [
                        'cash_session_id' => $session?->id,
                        'type' => 'income',
                        'nominal' => $loan->total_charge_price,
                        'note' => 'Pendapatan bon sparepart karyawan '.$employeeName.' - '.$loan->loan_number,
                        'recorded_at' => $date,
                        'impact_cash' => false,
                        'debt_direction' => null,
                    ]);

                    if ($legacy) {
                        $this->upsertPosting($loan, 'employee_part_loan_legacy_reversal', 'Bon Sparepart Karyawan', [
                            'cash_session_id' => $legacy->cash_session_id ?? $session?->id,
                            'type' => 'expense',
                            'nominal' => -1 * (float) $legacy->nominal,
                            'note' => 'Reversal salah catat bon sparepart karyawan '.$employeeName.' - '.$loan->loan_number,
                            'recorded_at' => $date,
                            'impact_cash' => false,
                            'debt_direction' => null,
                        ]);
                    }
                }

                $this->upsertPosting($loan, 'employee_part_loan_hpp', 'HPP Bon Sparepart Karyawan', [
                    'cash_session_id' => $session?->id,
                    'type' => 'expense',
                    'nominal' => $loan->total_cost_price,
                    'note' => 'HPP bon sparepart karyawan '.$employeeName.' - '.$loan->loan_number,
                    'recorded_at' => $date,
                    'impact_cash' => false,
                    'debt_direction' => null,
                ]);

                $this->upsertPosting($loan, 'employee_part_loan_receivable', 'Piutang Bon Sparepart Karyawan', [
                    'cash_session_id' => $session?->id,
                    'type' => 'income',
                    'nominal' => $loan->total_charge_price,
                    'note' => 'Piutang bon sparepart karyawan '.$employeeName.' - '.$loan->loan_number,
                    'recorded_at' => $date,
                    'impact_cash' => false,
                    'debt_direction' => 'in',
                ]);
            });
        }

        $this->info(($apply ? 'Corrected' : 'Would correct').' '.$changed.' loan(s).');

        return self::SUCCESS;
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
