<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Setting;
use App\Services\FaceRecognitionService;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class HrdDashboardController extends Controller
{
    public function __construct(
        private readonly FaceRecognitionService $faceRecognition,
    )
    {
    }

    public function index(): View
    {
        $today = Carbon::today()->toDateString();
        $faceRecognitionEnabled = Setting::faceRecognitionEnabled();

        $totalEmployees = Employee::count();
        $activeEmployees = Employee::where('is_active', true)->count();
        $registeredFaces = $faceRecognitionEnabled
            ? Employee::whereNotNull('face_recognition_registered_at')->count()
            : Employee::whereNotNull('face_recognition_scan_path')->count();
        $pendingFaces = $faceRecognitionEnabled
            ? Employee::where('is_active', true)
                ->whereNull('face_recognition_registered_at')
                ->count()
            : Employee::where('is_active', true)
                ->whereNull('face_recognition_scan_path')
                ->count();

        $attendanceToday = Attendance::where('attendance_date', $today)->count();
        $checkedOutToday = Attendance::where('attendance_date', $today)
            ->whereNotNull('check_out_time')
            ->count();

        $shiftCount = Setting::configuredShiftCount();
        $shiftSchedules = Setting::getShiftSchedules();
        $workStart = $shiftSchedules[1]['start'];
        $workEnd = $shiftSchedules[1]['end'];

        $faceRecognitionStatus = $this->faceRecognition->statusSummary();

        if (! $faceRecognitionEnabled) {
            $faceRecognitionStatus['healthy'] = false;
            $faceRecognitionStatus['status'] = 'disabled';
            $faceRecognitionStatus['message'] = 'Face recognition dimatikan untuk tenant ini. Absensi berjalan dengan foto akun login.';
        }

        return view('hrd.index', [
            'totalEmployees' => $totalEmployees,
            'activeEmployees' => $activeEmployees,
            'registeredFaces' => $registeredFaces,
            'pendingFaces' => $pendingFaces,
            'attendanceToday' => $attendanceToday,
            'checkedOutToday' => $checkedOutToday,
            'workStart' => $workStart,
            'workEnd' => $workEnd,
            'shiftCount' => $shiftCount,
            'faceRecognitionEnabled' => $faceRecognitionEnabled,
            'faceRecognitionStatus' => $faceRecognitionStatus,
        ]);
    }
}
