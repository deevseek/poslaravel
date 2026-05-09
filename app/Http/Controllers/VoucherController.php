<?php

namespace App\Http\Controllers;

use App\Http\Requests\VoucherRequest;
use App\Tenancy\Models\SubscriptionPlan;
use App\Tenancy\Models\Voucher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VoucherController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search', ''));

        $vouchers = Voucher::query()
            ->with('paket')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($builder) use ($search): void {
                    $builder->where('kode_voucher', 'like', "%{$search}%")
                        ->orWhere('nama_voucher', 'like', "%{$search}%")
                        ->orWhereHas('paket', function ($paketQuery) use ($search): void {
                            $paketQuery->where('name', 'like', "%{$search}%");
                        });
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('vouchers.index', compact('vouchers', 'search'));
    }

    public function suggestions(Request $request): JsonResponse
    {
        $query = trim((string) $request->input('query', ''));

        $vouchers = Voucher::query()
            ->with('paket:id,name')
            ->when($query !== '', function ($builder) use ($query): void {
                $builder->where(function ($innerQuery) use ($query): void {
                    $innerQuery->where('kode_voucher', 'like', "%{$query}%")
                        ->orWhere('nama_voucher', 'like', "%{$query}%")
                        ->orWhereHas('paket', function ($paketQuery) use ($query): void {
                            $paketQuery->where('name', 'like', "%{$query}%");
                        });
                });
            })
            ->latest()
            ->limit(8)
            ->get()
            ->map(fn (Voucher $voucher): array => [
                'id' => $voucher->id,
                'kode_voucher' => $voucher->kode_voucher,
                'nama_voucher' => $voucher->nama_voucher,
                'paket_name' => $voucher->paket?->name,
            ]);

        return response()->json(['data' => $vouchers]);
    }
    public function create(): View { $plans = SubscriptionPlan::orderBy('name')->get(); return view('vouchers.create', compact('plans')); }
    public function store(VoucherRequest $request): RedirectResponse { Voucher::create($request->validated() + ['is_active' => $request->boolean('is_active')]); return redirect()->route('vouchers.index')->with('success','Voucher berhasil ditambahkan.'); }
    public function edit(Voucher $voucher): View { $plans = SubscriptionPlan::orderBy('name')->get(); return view('vouchers.edit', compact('voucher','plans')); }
    public function update(VoucherRequest $request, Voucher $voucher): RedirectResponse { $voucher->update($request->validated() + ['is_active' => $request->boolean('is_active')]); return redirect()->route('vouchers.index')->with('success','Voucher berhasil diperbarui.'); }
    public function destroy(Voucher $voucher): RedirectResponse { $voucher->delete(); return redirect()->route('vouchers.index')->with('success','Voucher berhasil dihapus.'); }
}
