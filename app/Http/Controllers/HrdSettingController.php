<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\FaceRecognitionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HrdSettingController extends Controller
{
    public function __construct(
        private readonly FaceRecognitionService $faceRecognition,
    )
    {
    }

    public function index(): View
    {
        $keys = [
            Setting::HRD_SHIFT_COUNT,
            Setting::HRD_WORK_START,
            Setting::HRD_WORK_END,
            Setting::HRD_SHIFT_1_START,
            Setting::HRD_SHIFT_1_END,
            Setting::HRD_SHIFT_2_START,
            Setting::HRD_SHIFT_2_END,
            Setting::HRD_SHIFT_3_START,
            Setting::HRD_SHIFT_3_END,
            Setting::HRD_FACE_RECOGNITION_ENABLED,
            Setting::HRD_PAYROLL_BY_ATTENDANCE_ENABLED,
            Setting::HRD_PAYROLL_AUTO_DEDUCTION_ENABLED,
            Setting::HRD_PAYROLL_AUTO_CASH_ADVANCE_DEDUCTION_ENABLED,
            Setting::HRD_PAYROLL_AUTO_PART_LOAN_DEDUCTION_ENABLED,
            Setting::HRD_MAX_LATE_CHECKIN_HOURS,
        ];

        $settings = Setting::whereIn('key', $keys)->pluck('value', 'key');
        $faceRecognitionStatus = $this->faceRecognition->statusSummary();

        return view('hrd.settings', [
            'settings' => $settings,
            'faceRecognitionStatus' => $faceRecognitionStatus,
            'shiftCount' => Setting::configuredShiftCount(),
            'shiftSchedules' => Setting::getShiftSchedules(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            Setting::HRD_SHIFT_COUNT => ['required', 'integer', 'between:1,3'],
            Setting::HRD_SHIFT_1_START => ['required', 'date_format:H:i'],
            Setting::HRD_SHIFT_1_END => ['required', 'date_format:H:i', 'different:'.Setting::HRD_SHIFT_1_START],
            Setting::HRD_SHIFT_2_START => ['required_if:'.Setting::HRD_SHIFT_COUNT.',2,3', 'nullable', 'date_format:H:i'],
            Setting::HRD_SHIFT_2_END => ['required_if:'.Setting::HRD_SHIFT_COUNT.',2,3', 'nullable', 'date_format:H:i', 'different:'.Setting::HRD_SHIFT_2_START],
            Setting::HRD_SHIFT_3_START => ['required_if:'.Setting::HRD_SHIFT_COUNT.',3', 'nullable', 'date_format:H:i'],
            Setting::HRD_SHIFT_3_END => ['required_if:'.Setting::HRD_SHIFT_COUNT.',3', 'nullable', 'date_format:H:i', 'different:'.Setting::HRD_SHIFT_3_START],
            Setting::HRD_FACE_RECOGNITION_ENABLED => ['nullable', 'boolean'],
            Setting::HRD_PAYROLL_BY_ATTENDANCE_ENABLED => ['nullable', 'boolean'],
            Setting::HRD_PAYROLL_AUTO_DEDUCTION_ENABLED => ['nullable', 'boolean'],
            Setting::HRD_PAYROLL_AUTO_CASH_ADVANCE_DEDUCTION_ENABLED => ['nullable', 'boolean'],
            Setting::HRD_PAYROLL_AUTO_PART_LOAN_DEDUCTION_ENABLED => ['nullable', 'boolean'],
            Setting::HRD_MAX_LATE_CHECKIN_HOURS => ['required', 'integer', 'between:0,12'],
        ]);

        $shiftCount = (int) $validated[Setting::HRD_SHIFT_COUNT];

        Setting::setValue(Setting::HRD_SHIFT_COUNT, $shiftCount);
        Setting::setValue(Setting::HRD_WORK_START, $validated[Setting::HRD_SHIFT_1_START]);
        Setting::setValue(Setting::HRD_WORK_END, $validated[Setting::HRD_SHIFT_1_END]);

        Setting::setValue(
            Setting::HRD_FACE_RECOGNITION_ENABLED,
            ! empty($validated[Setting::HRD_FACE_RECOGNITION_ENABLED]) ? '1' : '0'
        );
        Setting::setValue(
            Setting::HRD_PAYROLL_BY_ATTENDANCE_ENABLED,
            ! empty($validated[Setting::HRD_PAYROLL_BY_ATTENDANCE_ENABLED]) ? '1' : '0'
        );
        Setting::setValue(
            Setting::HRD_PAYROLL_AUTO_DEDUCTION_ENABLED,
            ! empty($validated[Setting::HRD_PAYROLL_AUTO_DEDUCTION_ENABLED]) ? '1' : '0'
        );
        Setting::setValue(
            Setting::HRD_PAYROLL_AUTO_CASH_ADVANCE_DEDUCTION_ENABLED,
            ! empty($validated[Setting::HRD_PAYROLL_AUTO_CASH_ADVANCE_DEDUCTION_ENABLED]) ? '1' : '0'
        );
        Setting::setValue(
            Setting::HRD_PAYROLL_AUTO_PART_LOAN_DEDUCTION_ENABLED,
            ! empty($validated[Setting::HRD_PAYROLL_AUTO_PART_LOAN_DEDUCTION_ENABLED]) ? '1' : '0'
        );
        Setting::setValue(
            Setting::HRD_MAX_LATE_CHECKIN_HOURS,
            (int) $validated[Setting::HRD_MAX_LATE_CHECKIN_HOURS]
        );
        for ($shift = 1; $shift <= 3; $shift++) {
            $startKey = constant(Setting::class.'::HRD_SHIFT_'.$shift.'_START');
            $endKey = constant(Setting::class.'::HRD_SHIFT_'.$shift.'_END');

            if ($shift <= $shiftCount) {
                Setting::setValue($startKey, $validated[$startKey]);
                Setting::setValue($endKey, $validated[$endKey]);
            }
        }

        return redirect()
            ->route('hrd-settings.index')
            ->with('success', 'Pengaturan HRD berhasil diperbarui.');
    }
}
