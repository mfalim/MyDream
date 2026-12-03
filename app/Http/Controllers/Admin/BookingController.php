<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Event;
use App\Models\EventMember;
use App\Models\Package;
use App\Models\Schedule;
use App\Models\Vendor;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    public function index()
    {
        $events = Event::with(['booking.client', 'schedules.vendor', 'eventMembers.member'])
            ->orderBy('event_date', 'desc')
            ->get();

        return view('admin.event.event_days', compact('events'));
    }

    public function create()
    {
        $vendors = Vendor::all();
        $packages = Package::with('vendors')->get();
        $bookings = Booking::with(['client', 'package'])->where('status', 'approved')->get();
        $members = \App\Models\Member::whereIn('status', ['active', 'aktif', 'standby'])->orderBy('name')->get();

        return view('admin.event.event_form', compact('vendors', 'packages', 'bookings', 'members'));
    }

    /** Aturan validasi jadwal vendor yang dipakai bersama oleh store() dan update(). */
    private function scheduleRules(): array
    {
        return [
            'vendor_id' => 'nullable|array',
            'vendor_id.*' => 'nullable|exists:vendors,id',
            'vendor_status' => 'nullable|array',
            'vendor_status.*' => 'nullable|in:pending,approved,rejected',
            'vendor_start_date' => 'nullable|array',
            'vendor_start_date.*' => 'nullable|date_format:Y-m-d',
            'vendor_end_date' => 'nullable|array',
            'vendor_end_date.*' => 'nullable|date_format:Y-m-d',
            'vendor_start_time' => 'nullable|array',
            'vendor_start_time.*' => 'nullable|date_format:H:i',
            'vendor_end_time' => 'nullable|array',
            'vendor_end_time.*' => 'nullable|date_format:H:i',
            'vendor_member_id' => 'nullable|array',
            'vendor_member_id.*' => 'nullable|exists:members,id',
            'package_vendor_id' => 'nullable|array',
            'package_vendor_member_id' => 'nullable|array',
            'package_vendor_member_id.*' => 'nullable|exists:members,id',
            'package_vendor_status' => 'nullable|array',
            'package_vendor_status.*' => 'nullable|in:pending,approved,rejected',
            'package_vendor_start_date' => 'nullable|array',
            'package_vendor_start_date.*' => 'nullable|date_format:Y-m-d',
            'package_vendor_end_date' => 'nullable|array',
            'package_vendor_end_date.*' => 'nullable|date_format:Y-m-d',
            'package_vendor_start_time' => 'nullable|array',
            'package_vendor_start_time.*' => 'nullable|date_format:H:i',
            'package_vendor_end_time' => 'nullable|array',
            'package_vendor_end_time.*' => 'nullable|date_format:H:i',
            'team_member_id' => 'nullable|array',
            'team_member_id.*' => 'nullable|exists:members,id',
            'team_member_role' => 'nullable|array',
            'team_member_role.*' => 'nullable|string|max:100',
        ];
    }

    private function scheduleMessages(): array
    {
        return [
            'vendor_start_time.*.date_format' => 'Format waktu harus HH:MM',
            'vendor_end_time.*.date_format' => 'Format waktu harus HH:MM',
            'vendor_start_date.*.date_format' => 'Format tanggal jadwal tidak valid',
            'vendor_end_date.*.date_format' => 'Format tanggal jadwal tidak valid',
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai acara',
        ];
    }

    public function store(Request $request)
    {
        $request->validate(array_merge([
            'booking_id' => 'required|exists:bookings,id',
            'event_name' => 'required|string|max:255',
            'event_photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:10240',
            'event_type' => 'nullable|string|max:100',
            'event_date' => 'required|date|after_or_equal:today',
            'end_date' => 'nullable|date|after_or_equal:event_date',
            'guest_count' => 'nullable|integer|min:1|max:10000',
            'event_notes' => 'nullable|string|max:2000',
            'event_status' => 'nullable|string|in:draft,scheduled,upcoming,ongoing,completed,cancelled',
            'package_id' => 'nullable|exists:packages,id',
        ], $this->scheduleRules()), array_merge([
            'booking_id.required' => 'Booking harus dipilih',
            'booking_id.exists' => 'Booking tidak valid',
            'event_name.required' => 'Nama event harus diisi',
            'event_name.max' => 'Nama event maksimal 255 karakter',
            'event_photo.image' => 'File harus berupa gambar',
            'event_photo.mimes' => 'Format gambar harus jpg, jpeg, png, atau webp',
            'event_photo.max' => 'Ukuran gambar maksimal 2MB',
            'event_date.required' => 'Tanggal event harus diisi',
            'event_date.after_or_equal' => 'Tanggal event tidak boleh kurang dari hari ini',
            'guest_count.min' => 'Jumlah tamu minimal 1',
            'guest_count.max' => 'Jumlah tamu maksimal 10000',
            'event_notes.max' => 'Catatan maksimal 2000 karakter',
        ], $this->scheduleMessages()));

        $status = Event::normalizeStatus($request->event_status ?? 'upcoming') ?? 'upcoming';

        $photoPath = null;
        if ($request->hasFile('event_photo')) {
            $photoPath = $request->file('event_photo')->store('events', 'public');
        }

        $event = DB::transaction(function () use ($request, $status, $photoPath) {
            $event = Event::create([
                'booking_id' => $request->booking_id,
                'name' => $request->event_name,
                'photo' => $photoPath,
                'event_type' => $request->event_type,
                'event_date' => $request->event_date,
                'end_date' => $request->end_date ?: $request->event_date,
                'guest_count' => $request->guest_count,
                'start_time' => null,
                'end_time' => null,
                'package_id' => $request->package_id,
                'notes' => $request->event_notes,
                'status' => $status,
            ]);

            $this->syncVendorSchedules($event, $request, collect());

            return $event;
        });

        $teamAssignments = [];
        if ($request->has('team_member_id') && is_array($request->team_member_id)) {
            foreach ($request->team_member_id as $index => $memberId) {
                if ($memberId) {
                    $teamAssignments[] = [
                        'member_id' => $memberId,
                        'role' => $request->team_member_role[$index] ?? 'Team Member',
                    ];
                }
            }
        }

        $this->syncTeamMemberSchedules($event, $teamAssignments);

        return redirect()->route('admin.events.index')->with('success', 'Event created successfully!');
    }

    public function edit($id)
    {
        $event = Event::with(['booking.client', 'booking.package', 'schedules.vendor', 'schedules.member', 'eventMembers.member'])->findOrFail($id);
        $vendors = Vendor::with('category')->get();
        $packages = Package::with('vendors.category')->get();
        $members = \App\Models\Member::whereIn('status', ['active', 'aktif', 'standby'])->orderBy('name')->get();
        $bookings = Booking::with(['client', 'package'])->where('status', 'approved')->get();

        return view('admin.event.event_edit', compact('event', 'vendors', 'packages', 'members', 'bookings'));
    }

    public function update(Request $request, $id)
    {
        $event = Event::with('schedules')->findOrFail($id);
        $request->validate(array_merge([
            'event_name' => 'required|string|max:255',
            'event_photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:10240',
            'event_type' => 'nullable|string|max:100',
            'event_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:event_date',
            'guest_count' => 'nullable|integer|min:1|max:10000',
            'event_notes' => 'nullable|string|max:2000',
            'event_status' => 'nullable|string|in:draft,scheduled,upcoming,ongoing,completed,cancelled',
            'package_id' => 'nullable|exists:packages,id',
        ], $this->scheduleRules()), array_merge([
            'event_name.required' => 'Nama event harus diisi',
            'event_name.max' => 'Nama event maksimal 255 karakter',
            'event_photo.image' => 'File harus berupa gambar',
            'event_photo.mimes' => 'Format gambar harus jpg, jpeg, png, atau webp',
            'event_photo.max' => 'Ukuran gambar maksimal 2MB',
            'event_date.required' => 'Tanggal event harus diisi',
            'guest_count.min' => 'Jumlah tamu minimal 1',
            'guest_count.max' => 'Jumlah tamu maksimal 10000',
            'event_notes.max' => 'Catatan maksimal 2000 karakter',
        ], $this->scheduleMessages()));

        $photoPath = $event->photo;
        if ($request->hasFile('event_photo')) {
            if ($event->photo && \Storage::disk('public')->exists($event->photo)) {
                \Storage::disk('public')->delete($event->photo);
            }
            $photoPath = $request->file('event_photo')->store('events', 'public');
        }

        $wasCompleted = $event->status === 'completed';
        $nextStatus = Event::normalizeStatus($request->event_status ?? $event->status) ?? $event->status;

        // Bila tanggal selesai dikosongkan, pertahankan durasi lama saat tanggal mulai digeser.
        $newStart = Carbon::parse($request->event_date)->startOfDay();
        $newEnd = $request->end_date
            ? Carbon::parse($request->end_date)->startOfDay()
            : $newStart->copy()->addDays(max(0, $event->duration_days - 1));

        DB::transaction(function () use ($request, $event, $photoPath, $nextStatus, $newEnd) {
            $event->update([
                'name' => $request->event_name,
                'photo' => $photoPath,
                'event_type' => $request->event_type,
                'event_date' => $request->event_date,
                'end_date' => $newEnd->toDateString(),
                'guest_count' => $request->guest_count,
                'package_id' => $request->package_id,
                'notes' => $request->event_notes,
                'status' => $nextStatus,
            ]);

            $existingSchedules = $event->schedules()->orderBy('start_time')->orderBy('id')->get();
            $event->schedules()->delete();

            $this->syncVendorSchedules($event, $request, $existingSchedules);
        });

        if (! $wasCompleted && $nextStatus === 'completed' && $event->booking) {
            app(NotificationService::class)->notifyBookingClient(
                $event->booking,
                'booking',
                'Acara Selesai — Bagikan Ulasan Anda',
                "Terima kasih telah mempercayakan {$event->title} bersama MyDream. Yuk bagikan ulasan pengalaman Anda!",
                '/my-rundown'
            );
        }

        $teamAssignments = [];
        if ($request->has('team_member_id') && is_array($request->team_member_id)) {
            foreach ($request->team_member_id as $index => $memberId) {
                if ($memberId) {
                    $teamAssignments[] = [
                        'member_id' => (int) $memberId,
                        'role' => $request->team_member_role[$index] ?? 'Team Member',
                    ];
                }
            }
        }

        $this->syncTeamMemberSchedules($event, $teamAssignments);

        $referrer = session('event_detail_referrer');
        session()->forget('event_detail_referrer');

        if ($referrer && str_contains($referrer, 'calendar')) {
            return redirect()->route('admin.calendar')->with('success', 'Event updated successfully!');
        }

        return redirect()->route('admin.events.index')->with('success', 'Event updated successfully!');
    }

    /**
     * Membangun jadwal vendor (schedules) dari form: baris vendor paket + baris vendor kustom / sesi tambahan.
     * Setiap jadwal disimpan sebagai DATETIME penuh dan wajib berada di dalam [event_date .. end_date].
     * Vendor yang sama boleh punya beberapa sesi (hari berbeda); nilai kontrak hanya melekat pada sesi pertama.
     */
    private function syncVendorSchedules(Event $event, Request $request, $existingSchedules): void
    {
        $event->loadMissing('booking');
        $existingByVendor = $existingSchedules->groupBy('vendor_id')->map(fn ($group) => $group->values());

        $rows = [];

        if ($request->package_id) {
            $selectedPackage = Package::with('vendors')->find($request->package_id);

            $startTimes = $request->package_vendor_start_time ?? [];
            $endTimes = $request->package_vendor_end_time ?? [];
            $startDates = $request->package_vendor_start_date ?? [];
            $endDates = $request->package_vendor_end_date ?? [];
            $members = $request->package_vendor_member_id ?? [];
            $statuses = $request->package_vendor_status ?? [];

            foreach ($selectedPackage?->vendors ?? [] as $index => $vendor) {
                $rows[] = [
                    'vendor_id' => $vendor->id,
                    'member_given' => array_key_exists($index, $members),
                    'member_id' => ($members[$index] ?? null) ?: null,
                    'status' => $statuses[$index] ?? null,
                    'start_date' => $startDates[$index] ?? null,
                    'start_time' => $startTimes[$index] ?? null,
                    'end_date' => $endDates[$index] ?? null,
                    'end_time' => $endTimes[$index] ?? null,
                    'is_custom_row' => false,
                ];
            }
        }

        // Baris vendor kustom (tanpa paket) atau sesi tambahan vendor (pada paket).
        foreach ((array) $request->vendor_id as $index => $vendorId) {
            if (! $vendorId) {
                continue;
            }

            $rows[] = [
                'vendor_id' => (int) $vendorId,
                'member_given' => true,
                'member_id' => ($request->vendor_member_id[$index] ?? null) ?: null,
                'status' => $request->vendor_status[$index] ?? null,
                'start_date' => $request->vendor_start_date[$index] ?? null,
                'start_time' => $request->vendor_start_time[$index] ?? null,
                'end_date' => $request->vendor_end_date[$index] ?? null,
                'end_time' => $request->vendor_end_time[$index] ?? null,
                'is_custom_row' => true,
            ];
        }

        $seen = [];
        $starts = [];
        $ends = [];
        $vendorCache = [];

        foreach ($rows as $row) {
            $vendorId = (int) $row['vendor_id'];
            $occurrence = $seen[$vendorId] = ($seen[$vendorId] ?? -1) + 1;
            $existing = $existingByVendor->get($vendorId)?->get($occurrence);
            $vendor = $vendorCache[$vendorId] ??= Vendor::find($vendorId);

            [$start, $end] = $event->resolveScheduleWindow(
                $row['start_date'] ?: $existing?->start_time?->toDateString(),
                ($row['start_time'] ?: $existing?->start_time?->format('H:i')) ?: '09:00',
                $row['end_date'] ?: ($row['start_date'] ? null : $existing?->end_time?->toDateString()),
                ($row['end_time'] ?: $existing?->end_time?->format('H:i')) ?: '17:00',
                $vendor?->name ?? 'Vendor'
            );

            $starts[] = $start;
            $ends[] = $end;

            $isExtraSlot = $occurrence > 0;

            Schedule::create([
                'event_id' => $event->id,
                'vendor_id' => $vendorId,
                'price' => $existing ? $existing->price : ($isExtraSlot ? 0 : $vendor?->price),
                'agreed_fee' => $existing ? $existing->agreed_fee : ($isExtraSlot ? 0 : null),
                'paid_amount' => $existing?->paid_amount ?? 0,
                'payment_status' => $existing?->payment_status ?? 'unpaid',
                'paid_at' => $existing?->paid_at,
                'payment_notes' => $existing?->payment_notes,
                'payout_proof_path' => $existing?->payout_proof_path,
                'member_id' => $row['member_given'] ? $row['member_id'] : $existing?->member_id,
                'activity' => $existing?->activity ?: ($vendor?->name ?? 'Vendor'),
                'location' => $existing?->location ?? $event->booking?->venue_name,
                'start_time' => $start->format('Y-m-d H:i:s'),
                'end_time' => $end->format('Y-m-d H:i:s'),
                'notes' => $existing?->notes,
                'status' => $row['status'] ?? ($existing?->status ?? 'pending'),
            ]);
        }

        if (! empty($starts)) {
            $event->start_time = collect($starts)->min()->format('H:i:s');
            $event->end_time = collect($ends)->max()->format('H:i:s');
        } elseif ($event->wasRecentlyCreated === false) {
            $event->start_time = null;
            $event->end_time = null;
        }

        $event->save();

        // Sinkronkan tanggal pada event publik yang tertaut (jika ada).
        if ($event->publicEvent) {
            $event->publicEvent->update([
                'starts_on' => $event->event_date,
                'ends_on' => $event->end_date,
            ]);
        }
    }

    public function show($id)
    {
        $event = Event::with([
            'booking.client',
            'booking.package',
            'package',
            'schedules.vendor.category',
            'eventMembers.member'
        ])->findOrFail($id);

        if (request()->headers->get('referer')) {
            session(['event_detail_referrer' => request()->headers->get('referer')]);
        }

        return view('admin.event.event_detail', compact('event'));
    }

    public function getEvents($bookingId)
    {
        $events = Event::where('booking_id', $bookingId)
            ->select('id', 'name', 'event_date', 'end_date', 'start_time', 'end_time')
            ->orderBy('event_date')
            ->get();

        return response()->json($events);
    }

    public function complete($id)
    {
        $event = Event::with('schedules')->findOrFail($id);

        if ($event->status === 'cancelled') {
            return back()->with('error', 'Event yang dibatalkan tidak bisa diselesaikan.');
        }

        if (! $event->canBeCompleted()) {
            return back()->with('error', 'Event belum dapat diselesaikan. Pastikan waktu acara sudah lewat dan semua jadwal utama sudah tidak berstatus pending.');
        }

        $event->status = 'completed';
        $event->save();

        if ($event->booking) {
            app(NotificationService::class)->notifyBookingClient(
                $event->booking,
                'booking',
                'Acara Selesai — Bagikan Ulasan Anda',
                "Terima kasih telah mempercayakan {$event->title} bersama MyDream. Yuk bagikan ulasan pengalaman Anda!",
                '/my-rundown'
            );
        }

        return back()->with('success', 'Event berhasil ditandai selesai dan divalidasi admin.');
    }

    private function syncTeamMemberSchedules(Event $event, array $teamAssignments): void
    {
        $keptMemberIds = [];

        foreach ($teamAssignments as $assignment) {
            $memberId = (int) ($assignment['member_id'] ?? 0);
            if ($memberId <= 0 || in_array($memberId, $keptMemberIds, true)) {
                continue;
            }

            $member = \App\Models\Member::find($memberId);
            if (! $member) {
                continue;
            }

            $keptMemberIds[] = $memberId;
            $role = trim((string) ($assignment['role'] ?? '')) ?: ($member->position ?? 'Team Member');

            $existingEventMember = EventMember::where('event_id', $event->id)
                ->where('member_id', $memberId)
                ->first();

            if ($existingEventMember) {
                $existingEventMember->update([
                    'role' => $role,
                ]);
            } else {
                EventMember::create([
                    'event_id' => $event->id,
                    'member_id' => $memberId,
                    'role' => $role,
                    'status' => 'assigned',
                    'attendance_status' => 'present',
                    'actual_hours' => 0,
                    'allowance' => 0,
                    'payment_status' => 'pending',
                ]);

                $dateText = $event->event_date ? ' (' . $event->date_label . ')' : '';
                app(NotificationService::class)->notifyMember(
                    $member,
                    'booking',
                    'Penugasan Event Baru',
                    "Anda ditugaskan sebagai {$role} pada {$event->title}{$dateText}.",
                    '/member/dashboard'
                );
            }
        }

        if (empty($keptMemberIds)) {
            $event->eventMembers()->delete();
            Schedule::where('event_id', $event->id)->update(['member_id' => null]);
        } else {
            $event->eventMembers()->whereNotIn('member_id', $keptMemberIds)->delete();
            Schedule::where('event_id', $event->id)
                ->whereNotNull('member_id')
                ->whereNotIn('member_id', $keptMemberIds)
                ->update(['member_id' => null]);
        }
    }
}
