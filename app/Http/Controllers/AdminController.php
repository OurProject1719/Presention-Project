<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\OfficeSetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function dashboard(Request $request)
    {
        $date = $request->input('date', now()->toDateString());
        $type = $request->input('type', 'all');

        $query = Attendance::with('user')
            ->whereDate('date', $date)
            ->orderByDesc('clock_in_at');

        if (in_array($type, ['wfo', 'dinas_luar'])) {
            $query->where('attendance_type', $type);
        }

        $attendances = $query->get();

        $totalEmployees = User::where('role', 'karyawan')->count();
        $presentCount = Attendance::whereDate('date', $date)->count();
        $lateCount = Attendance::whereDate('date', $date)->where('status', 'terlambat')->count();
        $dinasLuarCount = Attendance::whereDate('date', $date)->where('attendance_type', 'dinas_luar')->count();

        return view('admin.dashboard', compact(
            'attendances',
            'date',
            'type',
            'totalEmployees',
            'presentCount',
            'lateCount',
            'dinasLuarCount'
        ));
    }

    public function office()
    {
        $office = OfficeSetting::first() ?? new OfficeSetting([
            'office_name' => 'Kantor Pusat',
            'latitude' => -7.75960000,
            'longitude' => 110.40900000,
            'radius_meters' => 50,
            'clock_in_time' => '08:00:00',
            'clock_out_time' => '17:00:00',
        ]);

        return view('admin.office', compact('office'));
    }

    public function updateOffice(Request $request)
    {
        $validated = $request->validate([
            'office_name' => ['required', 'string', 'max:100'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'radius_meters' => ['required', 'integer', 'min:10', 'max:10000'],
            'clock_in_time' => ['required', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'clock_out_time' => ['required', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
        ]);

        OfficeSetting::updateOrCreate(
            ['id' => 1],
            [
                'office_name' => $validated['office_name'],
                'latitude' => $validated['latitude'],
                'longitude' => $validated['longitude'],
                'radius_meters' => $validated['radius_meters'],
                'clock_in_time' => Carbon::parse($validated['clock_in_time'])->format('H:i:s'),
                'clock_out_time' => Carbon::parse($validated['clock_out_time'])->format('H:i:s'),
            ]
        );

        return redirect()->route('admin.office')->with('success', 'Pengaturan lokasi dan jam kerja kantor berhasil diperbarui.');
    }
}