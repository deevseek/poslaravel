<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\LeaveRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LeaveRequestController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->can('leave.approve') || $user->can('leave.request'), 403);

        $isHrd = $user->can('leave.approve');
        $employee = $user->employee;

        $query = LeaveRequest::with(['employee.user', 'approver'])
            ->when(! $isHrd, function ($builder) use ($employee): void {
                $builder->where('employee_id', $employee?->id ?? 0);
            });

        if ($request->filled('search')) {
            $search = mb_strtolower(trim((string) $request->input('search')));
            $like = "%{$search}%";

            $query->where(function ($builder) use ($like): void {
                $builder->whereRaw('LOWER(reason) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(status) LIKE ?', [$like]);
            });
        }

        if ($request->filled('status') && in_array($request->input('status'), ['pending', 'approved', 'rejected'], true)) {
            $query->where('status', $request->input('status'));
        }

        $requests = $query->orderByDesc('leave_date')
            ->orderByDesc('created_at')
            ->paginate($request->integer('per_page', 15));

        return response()->json([
            'data' => $requests->items(),
            'meta' => [
                'current_page' => $requests->currentPage(),
                'last_page' => $requests->lastPage(),
                'per_page' => $requests->perPage(),
                'total' => $requests->total(),
                'from' => $requests->firstItem(),
                'to' => $requests->lastItem(),
            ],
            'links' => [
                'first' => $requests->url(1),
                'last' => $requests->url($requests->lastPage()),
                'prev' => $requests->previousPageUrl(),
                'next' => $requests->nextPageUrl(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('leave.request'), 403);

        $employee = $request->user()?->employee;
        if (! $employee) {
            return response()->json([
                'message' => 'Akun login belum terhubung dengan data karyawan.',
            ], 422);
        }

        $validated = $request->validate([
            'leave_date' => ['required', 'date', 'after_or_equal:today'],
            'leave_type' => ['required', 'in:sick,family,other'],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
            'doctor_note' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048', 'required_if:leave_type,sick'],
        ]);

        $alreadyRequested = LeaveRequest::query()
            ->where('employee_id', $employee->id)
            ->where('leave_date', $validated['leave_date'])
            ->whereIn('status', ['pending', 'approved'])
            ->exists();

        if ($alreadyRequested) {
            return response()->json([
                'message' => 'Pengajuan ijin untuk tanggal tersebut sudah ada.',
            ], 422);
        }

        $leaveRequest = LeaveRequest::create([
            'employee_id' => $employee->id,
            'leave_date' => $validated['leave_date'],
            'leave_type' => $validated['leave_type'],
            'reason' => $validated['reason'],
            'doctor_note_path' => $request->file('doctor_note')?->store('doctor-notes', 'public'),
            'status' => 'pending',
        ]);

        return response()->json([
            'message' => 'Pengajuan ijin berhasil dikirim dan menunggu persetujuan HRD.',
            'data' => $leaveRequest->load(['employee.user', 'approver']),
        ], 201);
    }

    public function show(Request $request, LeaveRequest $leaveRequest): JsonResponse
    {
        $this->ensureCanView($request, $leaveRequest);

        return response()->json([
            'data' => $leaveRequest->load(['employee.user', 'approver']),
        ]);
    }

    public function update(Request $request, LeaveRequest $leaveRequest): JsonResponse
    {
        abort_unless($request->user()->can('leave.approve'), 403);

        if ($leaveRequest->status !== 'pending') {
            return response()->json([
                'message' => 'Pengajuan ini sudah diproses sebelumnya.',
            ], 422);
        }

        $validated = $request->validate([
            'status' => ['required', 'in:approved,rejected'],
            'rejection_note' => ['required_if:status,rejected', 'nullable', 'string', 'min:5', 'max:500'],
        ]);

        if ($validated['status'] === 'approved') {
            $leaveRequest->update([
                'status' => 'approved',
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
                'rejection_note' => null,
            ]);

            Attendance::updateOrCreate(
                [
                    'employee_id' => $leaveRequest->employee_id,
                    'attendance_date' => $leaveRequest->leave_date->toDateString(),
                ],
                [
                    'check_in_time' => null,
                    'check_out_time' => null,
                    'method' => 'izin',
                    'status' => $leaveRequest->leave_type === 'sick' ? 'Izin Sakit' : 'Alpha',
                    'late_minutes' => 0,
                    'note' => $leaveRequest->reason,
                    'shift_number' => 1,
                ]
            );

            return response()->json([
                'message' => 'Pengajuan ijin disetujui dan dicatat ke absensi.',
                'data' => $leaveRequest->fresh(['employee.user', 'approver']),
            ]);
        }

        $leaveRequest->update([
            'status' => 'rejected',
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
            'rejection_note' => $validated['rejection_note'],
        ]);

        return response()->json([
            'message' => 'Pengajuan ijin ditolak.',
            'data' => $leaveRequest->fresh(['employee.user', 'approver']),
        ]);
    }

    public function destroy(Request $request, LeaveRequest $leaveRequest): JsonResponse
    {
        $user = $request->user();
        $isHrd = $user->can('leave.approve');

        if (! $isHrd) {
            abort_unless($user->can('leave.request'), 403);

            if ((int) $leaveRequest->employee_id !== (int) ($user->employee?->id ?? 0)) {
                abort(403);
            }
        }

        if ($leaveRequest->status !== 'pending') {
            return response()->json([
                'message' => 'Hanya pengajuan dengan status pending yang dapat dihapus.',
            ], 422);
        }

        $leaveRequest->delete();

        return response()->json([
            'message' => 'Deleted.',
        ]);
    }

    private function ensureCanView(Request $request, LeaveRequest $leaveRequest): void
    {
        $user = $request->user();
        $isHrd = $user->can('leave.approve');

        abort_unless($isHrd || $user->can('leave.request'), 403);

        if (! $isHrd && (int) $leaveRequest->employee_id !== (int) ($user->employee?->id ?? 0)) {
            abort(403);
        }
    }
}
