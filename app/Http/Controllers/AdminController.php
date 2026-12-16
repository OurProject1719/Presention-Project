<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\OfficeSetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use App\Services\AttendanceExcelExport;

class AdminController extends Controller
{
    public function dashboard(Request $request)
    {
        $startDate = $request->input('start_date', now()->toDateString());
        $endDate = $request->input('end_date', $startDate);
        $type = $request->input('type', 'all');

        $baseQuery = Attendance::whereDate('date', '>=', $startDate)
            ->whereDate('date', '<=', $endDate);

        $query = (clone $baseQuery)
            ->with('user')
            ->orderByDesc('date')
            ->orderByDesc('clock_in_at');

        if (in_array($type, ['wfo', 'dinas_luar'])) {
            $query->where('attendance_type', $type);
        }

        $attendances = $query->get();

        $totalEmployees = User::where('role', 'karyawan')->count();
        $presentCount = (clone $baseQuery)->count();
        $lateCount = (clone $baseQuery)->where('status', 'terlambat')->count();
        $dinasLuarCount = (clone $baseQuery)->where('attendance_type', 'dinas_luar')->count();

        return view('admin.dashboard', compact(
            'attendances',
            'startDate',
            'endDate',
            'type',
            'totalEmployees',
            'presentCount',
            'lateCount',
            'dinasLuarCount'
        ));
    }

    public function exportExcel(Request $request, AttendanceExcelExport $exporter)
{
    $startDate = $request->input('start_date', now()->toDateString());
    $endDate = $request->input('end_date', $startDate);
    $type = $request->input('type', 'all');

    $query = Attendance::with('user')
        ->whereDate('date', '>=', $startDate)
        ->whereDate('date', '<=', $endDate)
        ->orderBy('date')
        ->orderBy('clock_in_at');

    if (in_array($type, ['wfo', 'dinas_luar'])) {
        $query->where('attendance_type', $type);
    }

    $attendances = $query->get();
    $filePath = $exporter->generate($attendances, $startDate, $endDate, $type);
    $filename = "Rekap-Absensi_{$startDate}_sd_{$endDate}.xlsx";

    return response()->download($filePath, $filename, [
        'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    ])->deleteFileAfterSend(true);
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

    public function employees()
    {
        $users = User::orderByRaw("CASE WHEN role = 'admin' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get();

        return view('admin.employees', compact('users'));
    }

    public function storeEmployee(Request $request)
    {
        $validated = $request->validate([
            'nip' => ['required', 'string', 'max:30', 'unique:users,nip'],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'position' => ['required', 'string', 'max:100'],
            'role' => ['required', 'in:karyawan,admin'],
            'password' => ['required', 'string', 'min:6'],
        ], [
            'nip.unique' => 'NIP sudah terdaftar pada akun lain.',
            'email.unique' => 'Email sudah digunakan oleh akun lain.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
        ]);

        User::create([
            'nip' => $validated['nip'],
            'name' => $validated['name'],
            'email' => $validated['email'],
            'position' => $validated['position'],
            'role' => $validated['role'],
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()->route('admin.employees')->with('success', 'Akun pengguna baru berhasil ditambahkan.');
    }

    public function updateEmployee(Request $request, User $user)
    {
        $validated = $request->validate([
            'nip' => ['required', 'string', 'max:30', Rule::unique('users', 'nip')->ignore($user->id)],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', Rule::unique('users', 'email')->ignore($user->id)],
            'position' => ['required', 'string', 'max:100'],
            'role' => ['required', 'in:karyawan,admin'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        $data = [
            'nip' => $validated['nip'],
            'name' => $validated['name'],
            'email' => $validated['email'],
            'position' => $validated['position'],
            'role' => $validated['role'],
        ];

        if (!empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        return redirect()->route('admin.employees')->with('success', "Data {$user->name} berhasil diperbarui.");
    }

    public function destroyEmployee(User $user)
    {
        if ($user->id === Auth::id()) {
            return back()->withErrors(['delete' => 'Anda tidak dapat menghapus akun Anda sendiri yang sedang login.']);
        }

        $name = $user->name;
        $user->delete();

        return redirect()->route('admin.employees')->with('success', "Akun {$name} berhasil dihapus.");
    }
}