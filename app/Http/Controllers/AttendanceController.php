<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\OfficeSetting;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class AttendanceController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $today = now()->toDateString();

        $office = OfficeSetting::first() ?? new OfficeSetting([
            'office_name' => 'Kantor Pusat',
            'latitude' => -7.75960000,
            'longitude' => 110.40900000,
            'radius_meters' => 50,
            'clock_in_time' => '08:00:00',
            'clock_out_time' => '17:00:00',
        ]);

        $todayAttendance = Attendance::where('user_id', $user->id)
            ->whereDate('date', $today)
            ->first();

        $histories = Attendance::where('user_id', $user->id)
            ->orderByDesc('date')
            ->limit(7)
            ->get();

        return view('attendance.index', compact('user', 'office', 'todayAttendance', 'histories'));
    }

    public function clockIn(Request $request)
    {
        $validated = $request->validate([
            'attendance_type' => ['required', 'in:wfo,dinas_luar'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'photo' => ['required', 'string'],
            'notes' => ['required_if:attendance_type,dinas_luar', 'nullable', 'string', 'max:500'],
        ], [
            'notes.required_if' => 'Keterangan lokasi/tujuan wajib diisi jika memilih mode Dinas Luar Kota.',
            'latitude.required' => 'Titik lokasi GPS belum terdeteksi.',
            'photo.required' => 'Foto selfie wajib diambil terlebih dahulu.',
        ]);

        $user = Auth::user();
        $now = now();
        $today = $now->toDateString();

        $existing = Attendance::where('user_id', $user->id)
            ->whereDate('date', $today)
            ->first();

        if ($existing) {
            return back()->withErrors(['attendance' => 'Anda sudah melakukan absen masuk hari ini.']);
        }

        $office = OfficeSetting::first();
        $distance = $office
            ? $this->calculateDistance(
                (float) $validated['latitude'],
                (float) $validated['longitude'],
                (float) $office->latitude,
                (float) $office->longitude
            )
            : 0;

        // Validasi radius HANYA berlaku jika mode WFO
        if ($validated['attendance_type'] === 'wfo' && $office && $distance > $office->radius_meters) {
            return back()
                ->withInput()
                ->withErrors([
                    'location' => "Anda berada di luar radius kantor (jarak {$distance} meter, batas maksimal {$office->radius_meters} meter). Jika sedang bertugas di luar, silakan pilih mode Dinas Luar Kota."
                ]);
        }

        // Cek keterlambatan berdasarkan jam masuk kantor
        $status = 'tepat_waktu';
        if ($office && $office->clock_in_time) {
            $deadline = Carbon::parse($today . ' ' . $office->clock_in_time);
            if ($now->greaterThan($deadline)) {
                $status = 'terlambat';
            }
        }

        $photoPath = $this->saveSelfie($validated['photo']);

        Attendance::create([
            'user_id' => $user->id,
            'date' => $today,
            'attendance_type' => $validated['attendance_type'],
            'status' => $status,
            'clock_in_at' => $now,
            'clock_in_lat' => $validated['latitude'],
            'clock_in_lng' => $validated['longitude'],
            'clock_in_distance' => $distance,
            'clock_in_photo' => $photoPath,
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()->route('absensi.index')->with('success', 'Absen masuk berhasil dicatat!');
    }

    public function clockOut(Request $request)
    {
        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'photo' => ['required', 'string'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'latitude.required' => 'Titik lokasi GPS belum terdeteksi.',
            'photo.required' => 'Foto selfie wajib diambil terlebih dahulu.',
        ]);

        $user = Auth::user();
        $now = now();
        $today = $now->toDateString();

        $attendance = Attendance::where('user_id', $user->id)
            ->whereDate('date', $today)
            ->first();

        if (!$attendance) {
            return back()->withErrors(['attendance' => 'Anda belum melakukan absen masuk hari ini.']);
        }

        if ($attendance->clock_out_at) {
            return back()->withErrors(['attendance' => 'Anda sudah melakukan absen pulang hari ini.']);
        }

        $office = OfficeSetting::first();
        $distance = $office
            ? $this->calculateDistance(
                (float) $validated['latitude'],
                (float) $validated['longitude'],
                (float) $office->latitude,
                (float) $office->longitude
            )
            : 0;

        // Jika saat masuk memilih WFO, absen pulang juga dicek radius kantornya
        if ($attendance->attendance_type === 'wfo' && $office && $distance > $office->radius_meters) {
            return back()->withErrors([
                'location' => "Anda berada di luar radius kantor (jarak {$distance} meter, maksimal {$office->radius_meters} meter) untuk absen pulang WFO."
            ]);
        }

        $photoPath = $this->saveSelfie($validated['photo']);

        $updatedNotes = $attendance->notes;
        if (!empty($validated['notes'])) {
            $updatedNotes = $updatedNotes
                ? $updatedNotes . ' | Pulang: ' . $validated['notes']
                : $validated['notes'];
        }

        $attendance->update([
            'clock_out_at' => $now,
            'clock_out_lat' => $validated['latitude'],
            'clock_out_lng' => $validated['longitude'],
            'clock_out_distance' => $distance,
            'clock_out_photo' => $photoPath,
            'notes' => $updatedNotes,
        ]);

        return redirect()->route('absensi.index')->with('success', 'Absen pulang berhasil dicatat! Terima kasih atas kerja keras Anda hari ini.');
    }

    private function saveSelfie(string $base64Image): string
    {
        if (preg_match('/^data:image\/(\w+);base64,/', $base64Image, $type)) {
            $data = substr($base64Image, strpos($base64Image, ',') + 1);
            $extension = strtolower($type[1]);

            if (!in_array($extension, ['jpg', 'jpeg', 'png', 'webp'])) {
                $extension = 'jpg';
            }

            $decoded = base64_decode($data);
            $path = 'selfies/' . now()->format('Y-m') . '/' . uniqid('selfie_') . '.' . $extension;

            Storage::disk('public')->put($path, $decoded);

            return $path;
        }

        abort(422, 'Format foto selfie tidak valid.');
    }

    private function calculateDistance(float $lat1, float $lon1, float $lat2, float $lon2): int
    {
        $earthRadius = 6371000; // meter

        $latDelta = deg2rad($lat2 - $lat1);
        $lonDelta = deg2rad($lon2 - $lon1);

        $a = sin($latDelta / 2) * sin($latDelta / 2) +
            cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
            sin($lonDelta / 2) * sin($lonDelta / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return (int) round($earthRadius * $c);
    }
}