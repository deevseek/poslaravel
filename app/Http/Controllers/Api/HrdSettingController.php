<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\FaceRecognitionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HrdSettingController extends Controller
{
    /**
     * @var array<int, string>
     */
    private array $settingKeys = [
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
        Setting::HRD_MAX_LATE_CHECKIN_HOURS,
    ];

    public function __construct(
        private readonly FaceRecognitionService $faceRecognition,
    ) {
    }

    public function index(): JsonResponse
    {
        $settings = Setting::query()
            ->whereIn('key', $this->settingKeys)
            ->pluck('value', 'key');

        return response()->json([
            'data' => [
                'settings' => $settings,
                'faceRecognitionStatus' => $this->faceRecognition->statusSummary(),
                'shiftCount' => Setting::configuredShiftCount(),
                'shiftSchedules' => Setting::getShiftSchedules(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validateHrdSettings($request);

        return response()->json([
            'message' => 'Pengaturan HRD berhasil diperbarui.',
            'data' => $data,
        ], 201);
    }

    public function show(string $hrdSetting): JsonResponse
    {
        $setting = $this->findHrdSetting($hrdSetting);

        return response()->json([
            'data' => $setting,
        ]);
    }

    public function update(Request $request, string $hrdSetting): JsonResponse
    {
        $this->findHrdSetting($hrdSetting);
        $data = $this->validateHrdSettings($request);

        return response()->json([
            'message' => 'Pengaturan HRD berhasil diperbarui.',
            'data' => $data,
        ]);
    }

    public function destroy(string $hrdSetting): JsonResponse
    {
        $setting = $this->findHrdSetting($hrdSetting);
        $setting->delete();

        return response()->json([
            'message' => 'Deleted.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateHrdSettings(Request $request): array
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

        return Setting::query()
            ->whereIn('key', $this->settingKeys)
            ->pluck('value', 'key')
            ->toArray();
    }

    private function findHrdSetting(string $keyOrId): Setting
    {
        $query = Setting::query()->whereIn('key', $this->settingKeys);

        if (is_numeric($keyOrId)) {
            return $query->where('id', (int) $keyOrId)->firstOrFail();
        }

        return $query->where('key', $keyOrId)->firstOrFail();
    }
}
