<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\LeaveRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeaveRequestController extends Controller
{
    protected function canAccessLeaveRequestPage(Request $request): bool
    {
        $user = $request->user();

        return $user->can('leave.approve') || $user->can('leave.request');
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()->can('leave.request'), 403);

        return view('leave-requests.create');
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($this->canAccessLeaveRequestPage($request), 403);

        $isHrd = $user->can('leave.approve');
        $employee = $user->employee;

        $requests = LeaveRequest::with(['employee', 'approver'])
            ->when(! $isHrd, function ($query) use ($employee) {
                $query->where('employee_id', $employee?->id ?? 0);
            })
            ->orderByDesc('leave_date')
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        return view('leave-requests.index', [
            'requests' => $requests,
            'isHrd' => $isHrd,
            'canCreateLeaveRequest' => $user->can('leave.request'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('leave.request'), 403);

        $employee = $request->user()?->employee;

        if (! $employee) {
            return back()->with('error', 'Akun login belum terhubung dengan data karyawan.');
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
            return back()->with('error', 'Pengajuan ijin untuk tanggal tersebut sudah ada.');
        }

        LeaveRequest::create([
            'employee_id' => $employee->id,
            'leave_date' => $validated['leave_date'],
            'leave_type' => $validated['leave_type'],
            'reason' => $validated['reason'],
            'doctor_note_path' => $request->file('doctor_note')?->store('doctor-notes', 'public'),
            'status' => 'pending',
        ]);

        return redirect()
            ->route('leave-requests.index')
            ->with('success', 'Pengajuan ijin berhasil dikirim dan menunggu persetujuan HRD.');
    }

    public function approve(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        abort_unless($request->user()->can('leave.approve'), 403);

        if ($leaveRequest->status !== 'pending') {
            return back()->with('error', 'Pengajuan ini sudah diproses sebelumnya.');
        }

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

        return back()->with('success', 'Pengajuan ijin disetujui dan dicatat ke absensi.');
    }

    public function reject(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        abort_unless($request->user()->can('leave.approve'), 403);

        if ($leaveRequest->status !== 'pending') {
            return back()->with('error', 'Pengajuan ini sudah diproses sebelumnya.');
        }

        $validated = $request->validate([
            'rejection_note' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $leaveRequest->update([
            'status' => 'rejected',
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
            'rejection_note' => $validated['rejection_note'],
        ]);

        return back()->with('success', 'Pengajuan ijin ditolak.');
    }
}
