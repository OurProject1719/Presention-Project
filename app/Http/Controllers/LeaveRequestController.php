<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\LeaveRequest;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LeaveRequestController extends Controller
{
    /**
     * Karyawan mengirim pengajuan Izin / Sakit / Cuti
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'type' => 'required|in:izin,sakit,cuti',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'required|string|max:1000',
            'attachment' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
        ], [
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
            'attachment.mimes' => 'Lampiran harus berupa file JPG, PNG, atau PDF.',
            'attachment.max' => 'Ukuran file lampiran maksimal 2 MB.',
        ]);

        // Cek apakah ada pengajuan aktif (pending/approved) yang bertabrakan tanggalnya
        $overlap = LeaveRequest::where('user_id', Auth::id())
            ->whereIn('status', ['pending', 'approved'])
            ->where(function ($query) use ($validated) {
                $query->whereBetween('start_date', [$validated['start_date'], $validated['end_date']])
                    ->orWhereBetween('end_date', [$validated['start_date'], $validated['end_date']])
                    ->orWhere(function ($q) use ($validated) {
                        $q->where('start_date', '<=', $validated['start_date'])
                          ->where('end_date', '>=', $validated['end_date']);
                    });
            })
            ->exists();

        if ($overlap) {
            return back()->with('error', 'Anda sudah memiliki pengajuan izin/cuti pada rentang tanggal tersebut.');
        }

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('leave-attachments', 'public');
        }

        LeaveRequest::create([
            'user_id' => Auth::id(),
            'type' => $validated['type'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'reason' => $validated['reason'],
            'attachment' => $attachmentPath,
            'status' => 'pending',
        ]);

        $label = ucfirst($validated['type']);
        return back()->with('success', "Pengajuan {$label} berhasil dikirim dan menunggu persetujuan Admin.");
    }

    /**
     * Halaman Admin: Daftar seluruh pengajuan Izin / Sakit / Cuti
     */
    public function adminIndex(Request $request)
    {
        $status = $request->get('status', 'all');

        $query = LeaveRequest::with(['user', 'reviewer'])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at');

        if (in_array($status, ['pending', 'approved', 'rejected'])) {
            $query->where('status', $status);
        }

        $leaveRequests = $query->get();

        $pendingCount = LeaveRequest::where('status', 'pending')->count();
        $approvedCount = LeaveRequest::where('status', 'approved')->count();
        $rejectedCount = LeaveRequest::where('status', 'rejected')->count();

        return view('admin.leaves', compact(
            'leaveRequests',
            'status',
            'pendingCount',
            'approvedCount',
            'rejectedCount'
        ));
    }

    /**
     * Admin menyetujui pengajuan & mencatat otomatis ke rekap absensi
     */
    public function approve(Request $request, LeaveRequest $leaveRequest)
    {
        if ($leaveRequest->status !== 'pending') {
            return back()->with('error', 'Pengajuan ini sudah diproses sebelumnya.');
        }

        $request->validate([
            'admin_note' => 'nullable|string|max:500',
        ]);

        $leaveRequest->update([
            'status' => 'approved',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
            'admin_note' => $request->admin_note,
        ]);

        // Sinkronisasi otomatis ke tabel attendances per hari
        $period = CarbonPeriod::create($leaveRequest->start_date, $leaveRequest->end_date);
        foreach ($period as $date) {
            $existing = Attendance::where('user_id', $leaveRequest->user_id)
                ->whereDate('date', $date->toDateString())
                ->first();

            if (!$existing) {
                Attendance::create([
                    'user_id' => $leaveRequest->user_id,
                    'date' => $date->toDateString(),
                    'attendance_type' => $leaveRequest->type,
                    'status' => $leaveRequest->type,
                    'notes' => '[' . strtoupper($leaveRequest->type) . '] ' . $leaveRequest->reason,
                ]);
            }
        }

        return back()->with('success', "Pengajuan {$leaveRequest->type_label} milik {$leaveRequest->user->name} telah disetujui.");
    }

    /**
     * Admin menolak pengajuan
     */
    public function reject(Request $request, LeaveRequest $leaveRequest)
    {
        if ($leaveRequest->status !== 'pending') {
            return back()->with('error', 'Pengajuan ini sudah diproses sebelumnya.');
        }

        $request->validate([
            'admin_note' => 'nullable|string|max:500',
        ]);

        $leaveRequest->update([
            'status' => 'rejected',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
            'admin_note' => $request->admin_note ?: 'Pengajuan tidak disetujui oleh Admin.',
        ]);

        return back()->with('success', "Pengajuan {$leaveRequest->type_label} milik {$leaveRequest->user->name} telah ditolak.");
    }
}