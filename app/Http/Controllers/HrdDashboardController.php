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

        $totalEmployees = Employee::count();
        $activeEmployees = Employee::where('is_active', true)->count();
        $registeredFaces = Employee::whereNotNull('face_recognition_registered_at')->count();
        $pendingFaces = Employee::where('is_active', true)
            ->whereNull('face_recognition_registered_at')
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
            'faceRecognitionStatus' => $faceRecognitionStatus,
        ]);
    }
}
