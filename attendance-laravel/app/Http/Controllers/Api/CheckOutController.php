<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Services\AttendanceService;
use App\Services\GeofenceService;
use App\Services\ScheduleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CheckOutController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $request->validate([
            'token'     => 'required|string|size:64',
            'latitude'  => 'required|numeric',
            'longitude' => 'required|numeric',
            'accuracy'  => 'nullable|numeric',
        ]);

        $employee = Employee::findByToken($request->token);
        if (!$employee) {
            return response()->json(['success' => false, 'message' => 'رمز غير صالح أو الموظف غير مفعّل'], 403);
        }

        $schedule = ScheduleService::getBranchSchedule($employee->branch_id);
        $nowTime  = now()->format('H:i');
        if (!AttendanceService::isWithinTimeWindow($nowTime, $schedule['check_out_start_time'], $schedule['check_out_end_time'])) {
            return response()->json([
                'success' => false,
                'message' => "وقت تسجيل الانصراف المسموح به: {$schedule['check_out_start_time']} - {$schedule['check_out_end_time']}. الوقت الحالي: {$nowTime}",
            ]);
        }

        $geoCheck = GeofenceService::isWithinGeofence($request->latitude, $request->longitude, $employee->branch_id);
        if (!$geoCheck['allowed']) {
            return response()->json([
                'success'  => false,
                'message'  => $geoCheck['message'],
                'distance' => $geoCheck['distance'],
            ]);
        }

        $result = AttendanceService::record($employee->id, 'out', $request->latitude, $request->longitude, $request->accuracy ?? 0);

        return response()->json(array_merge($result, [
            'employee_name' => $employee->name,
            'timestamp'     => now()->toDateTimeString(),
            'distance'      => $geoCheck['distance'] ?? 0,
        ]));
    }
}
