<?php

namespace App\Http\Controllers;

use App\Models\Warranty;
use App\Models\WarrantyClaim;
use App\Models\Service;
use App\Models\ServiceJob;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class WarrantyClaimController extends Controller
{
    public function store(Request $request, Warranty $warranty): RedirectResponse
    {
        $validated = $request->validate([
            'claim_date' => ['required', 'date'],
            'technician_notes' => ['required', 'string'],
        ]);

        if (! $warranty->canBeClaimed()) {
            return back()->with('error', 'Garansi tidak dapat diklaim saat ini.');
        }

        $hasActiveClaim = $warranty->claims()
            ->whereIn('status', WarrantyClaim::activeStatuses())
            ->exists();

        if ($hasActiveClaim) {
            return back()->with('error', 'Garansi ini masih memiliki klaim aktif.');
        }

        DB::transaction(function () use ($validated, $warranty, $request) {
            $claim = $warranty->claims()->create([
                'claim_date' => $validated['claim_date'],
                'technician_notes' => $validated['technician_notes'],
                'status' => WarrantyClaim::STATUS_SUBMITTED,
            ]);

            $claim->logs()->create([
                'old_status' => null,
                'new_status' => WarrantyClaim::STATUS_SUBMITTED,
                'changed_by' => $request->user()?->id,
                'notes' => $validated['technician_notes'],
                'created_at' => now(),
            ]);
        });

        return back()->with('success', 'Klaim garansi ditambahkan.');
    }

    public function diagnose(Request $request, WarrantyClaim $warrantyClaim): RedirectResponse
    {
        if ($warrantyClaim->status !== WarrantyClaim::STATUS_SUBMITTED) {
            return back()->with('error', 'Klaim tidak dapat didiagnosis dari status saat ini.');
        }

        $validated = $request->validate([
            'technician_notes' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($validated, $warrantyClaim, $request) {
            if (! empty($validated['technician_notes'])) {
                $warrantyClaim->update(['technician_notes' => $validated['technician_notes']]);
            }

            $warrantyClaim->transitionStatus(
                WarrantyClaim::STATUS_DIAGNOSIS,
                $validated['notes'] ?? null,
                $request->user()?->id
            );
        });

        return back()->with('success', 'Klaim garansi diproses untuk diagnosis.');
    }

    public function approve(Request $request, WarrantyClaim $warrantyClaim): RedirectResponse
    {
        Gate::authorize('warranty-claim-approve');

        if ($warrantyClaim->status !== WarrantyClaim::STATUS_DIAGNOSIS) {
            return back()->with('error', 'Klaim harus berada pada tahap diagnosis untuk disetujui.');
        }

        if ($warrantyClaim->serviceJob) {
            return back()->with('error', 'Service job sudah dibuat untuk klaim ini.');
        }

        if (! $warrantyClaim->warranty->customer_id) {
            return back()->with('error', 'Customer garansi belum ditentukan untuk membuat service.');
        }

        $validated = $request->validate([
            'technician_id' => ['nullable', 'exists:users,id'],
            'problem_description' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($validated, $warrantyClaim, $request) {
            $warrantyClaim->update([
                'approved_by' => $request->user()?->id,
                'approved_at' => now(),
            ]);

            $warrantyClaim->transitionStatus(
                WarrantyClaim::STATUS_APPROVED,
                $validated['notes'] ?? null,
                $request->user()?->id
            );

            $warrantyClaim->serviceJob()->create([
                'technician_id' => $validated['technician_id'] ?? null,
                'problem_description' => $validated['problem_description'] ?? $warrantyClaim->technician_notes,
                'status' => ServiceJob::STATUS_OPEN,
            ]);

            $warrantyClaim->transitionStatus(
                WarrantyClaim::STATUS_IN_SERVICE,
                'Service job dibuat.',
                $request->user()?->id
            );

            $warrantyClaim->warranty->lockForService();

            if (! $warrantyClaim->service) {
                $warranty = $warrantyClaim->warranty;
                $service = Service::create([
                    'customer_id' => $warranty->customer_id,
                    'warranty_claim_id' => $warrantyClaim->id,
                    'device' => $this->warrantyDeviceLabel($warranty),
                    'model' => '-',
                    'serial_number' => '-',
                    'accessories' => '-',
                    'complaint' => $validated['problem_description']
                        ?? $warrantyClaim->technician_notes
                        ?? '',
                    'deposit' => 0,
                    'status' => Service::STATUS_DIKERJAKAN,
                    'received_at' => now(),
                ]);

                $service->addLog(sprintf(
                    'Service garansi dibuat otomatis dari klaim garansi #%s.',
                    $warrantyClaim->id
                ));
            }
        });

        return back()->with('success', 'Klaim garansi disetujui dan service job dibuat.');
    }

    public function reject(Request $request, WarrantyClaim $warrantyClaim): RedirectResponse
    {
        Gate::authorize('warranty-claim-approve');

        if ($warrantyClaim->status !== WarrantyClaim::STATUS_DIAGNOSIS) {
            return back()->with('error', 'Klaim harus berada pada tahap diagnosis untuk ditolak.');
        }

        $validated = $request->validate([
            'rejected_reason' => ['required', 'string'],
            'notes' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($validated, $warrantyClaim, $request) {
            $warrantyClaim->update([
                'rejected_reason' => $validated['rejected_reason'],
            ]);

            $warrantyClaim->transitionStatus(
                WarrantyClaim::STATUS_REJECTED,
                $validated['notes'] ?? $validated['rejected_reason'],
                $request->user()?->id
            );

            if ($warrantyClaim->warranty->status !== Warranty::STATUS_EXPIRED) {
                $warrantyClaim->warranty->update(['status' => Warranty::STATUS_ACTIVE]);
            }
        });

        return back()->with('success', 'Klaim garansi ditolak.');
    }

    public function resolve(Request $request, WarrantyClaim $warrantyClaim): RedirectResponse
    {
        if ($warrantyClaim->status !== WarrantyClaim::STATUS_IN_SERVICE) {
            return back()->with('error', 'Klaim harus berstatus in service untuk diselesaikan.');
        }

        $validated = $request->validate([
            'notes' => ['nullable', 'string'],
        ]);

        $serviceJob = $warrantyClaim->serviceJob;

        if (! $serviceJob || $serviceJob->status !== ServiceJob::STATUS_COMPLETED) {
            return back()->with('error', 'Service job belum selesai.');
        }

        DB::transaction(function () use ($validated, $warrantyClaim, $request) {
            $warrantyClaim->transitionStatus(
                WarrantyClaim::STATUS_RESOLVED,
                $validated['notes'] ?? null,
                $request->user()?->id
            );
        });

        return back()->with('success', 'Klaim garansi dinyatakan selesai.');
    }

    public function close(Request $request, WarrantyClaim $warrantyClaim): RedirectResponse
    {
        $validated = $request->validate([
            'notes' => ['nullable', 'string'],
        ]);

        if ($warrantyClaim->status !== WarrantyClaim::STATUS_RESOLVED) {
            return back()->with('error', 'Klaim harus berstatus resolved sebelum ditutup.');
        }

        DB::transaction(function () use ($validated, $warrantyClaim, $request) {
            $warrantyClaim->transitionStatus(
                WarrantyClaim::STATUS_CLOSED,
                $validated['notes'] ?? null,
                $request->user()?->id
            );

            $warrantyClaim->update(['closed_at' => now()]);

            $warranty = $warrantyClaim->warranty;
            $claimsUsed = $warranty->claims_used + 1;
            $status = $warranty->max_claims !== null && $claimsUsed < $warranty->max_claims
                ? Warranty::STATUS_ACTIVE
                : Warranty::STATUS_CLAIMED;

            $warranty->update([
                'claims_used' => $claimsUsed,
                'status' => $status,
            ]);
        });

        return back()->with('success', 'Klaim garansi ditutup.');
    }

    private function warrantyDeviceLabel(Warranty $warranty): string
    {
        $description = trim((string) $warranty->description);
        $baseLabel = 'GARANSI ' . strtoupper($warranty->type);

        if ($description === '') {
            return $baseLabel;
        }

        if ($warranty->type === Warranty::TYPE_PRODUCT) {
            $description = preg_replace('/^Garansi produk\s*/i', '', $description) ?? $description;
            $description = preg_replace('/\s*\(Qty:.*\)$/i', '', $description) ?? $description;
        }

        if ($warranty->type === Warranty::TYPE_SERVICE) {
            $description = preg_replace('/^Garansi layanan untuk\s*/i', '', $description) ?? $description;
        }

        $description = trim($description);

        if ($description === '') {
            return $baseLabel;
        }

        return $baseLabel . ' ' . strtoupper($description);
    }
}
