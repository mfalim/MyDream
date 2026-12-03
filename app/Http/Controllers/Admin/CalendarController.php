<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Event;
use App\Models\OrganizerEvent;
use Carbon\Carbon;

class CalendarController extends Controller
{
    public function index()
    {
        return view('admin.event.calendar');
    }

    public function getEventsByMonth(Request $request)
    {
        $month = $request->input('month');
        
        if (!$month) {
            return response()->json(['error' => 'Month parameter required'], 400);
        }

        $startDate = Carbon::parse($month . '-01')->startOfMonth();
        $endDate = Carbon::parse($month . '-01')->endOfMonth();

        $rawClientEvents = Event::with(['booking.client', 'schedules.vendor', 'eventMembers.member'])
            ->overlappingRange($startDate, $endDate)
            ->get();

        $clientEvents = $rawClientEvents->flatMap(function ($event) use ($startDate, $endDate) {
            if (!$event->event_date) {
                return [];
            }
            $booking = $event->booking;
            $client = $booking ? $booking->client : null;
            $displayTitle = $client ? ($client->groom_name . ' & ' . $client->bride_name) : ($event->name ?: 'Pernikahan');
            $baseTitle = $event->name ?: $displayTitle;

            $entries = [];

            foreach ($event->datesWithin($startDate, $endDate) as $cursor) {
                $dayNum = $event->event_date->copy()->startOfDay()->diffInDays($cursor) + 1;
                $daySuffix = $event->is_multi_day ? " (Hari {$dayNum}/{$event->duration_days})" : '';
                $daySchedules = $this->schedulesForDate($event, $cursor);
                $dayRange = $this->formatDayScheduleRange($event, $cursor, $daySchedules);

                $entries[] = [
                    'id' => $event->id,
                    'date' => $cursor->format('Y-m-d'),
                    'end_date' => ($event->end_date ?? $event->event_date)->format('Y-m-d'),
                    'duration_days' => $event->duration_days,
                    'title' => $baseTitle . $daySuffix,
                    'couple_name' => $displayTitle,
                    'type' => 'client_event',
                    'event_type' => $event->event_type,
                    'venue' => $booking ? $booking->venue_name : 'Venue Rekanan',
                    'time' => $dayRange['time'],
                    'schedule' => $dayRange['short'],
                    'status' => $event->status,
                    'vendor_count' => $daySchedules->count(),
                    'team_count' => $event->eventMembers->count(),
                    'url' => route('admin.events.show', $event->id),
                ];
            }

            return $entries;
        });

        $organizerEvents = OrganizerEvent::whereBetween('event_date', [$startDate, $endDate])
            ->get()
            ->map(function ($event) {
                return [
                    'id' => $event->id,
                    'date' => $event->event_date->format('Y-m-d'),
                    'title' => $event->title,
                    'couple_name' => $event->title,
                    'type' => 'organizer_event',
                    'event_type' => $event->event_type,
                    'venue' => $event->location ?: 'Internal Office',
                    'time' => $event->start_time ? Carbon::parse($event->start_time)->format('H:i') : null,
                    'schedule' => $event->start_time && $event->end_time 
                        ? Carbon::parse($event->start_time)->format('H:i') . ' - ' . Carbon::parse($event->end_time)->format('H:i')
                        : null,
                    'status' => $event->status,
                    'priority' => $event->priority,
                    'url' => route('admin.organizer-event.show', $event->id)
                ];
            });

        $allEvents = $clientEvents->concat($organizerEvents)->values();

        return response()->json([
            'events' => $allEvents,
            'stats' => [
                'total' => $allEvents->count(),
                'client_events' => $rawClientEvents->count(),
                'organizer_events' => $organizerEvents->count()
            ]
        ]);
    }

    public function getEventsByDate(Request $request)
    {
        $date = $request->input('date');
        
        if (!$date) {
            return response()->json(['error' => 'Date parameter required'], 400);
        }

        $selectedDay = Carbon::parse($date)->startOfDay();

        $clientEvents = Event::with(['booking.client', 'schedules.vendor.category', 'eventMembers.member', 'package'])
            ->overlappingDate($date)
            ->get()
            ->map(function ($event) use ($selectedDay) {
                $booking = $event->booking;
                $client = $booking ? $booking->client : null;
                $displayCouple = $client ? ($client->groom_name . ' & ' . $client->bride_name) : 'Klien';
                $leadDirector = $event->eventMembers->sortBy(fn($em) => $em->roleRank())->first();
                $daySchedules = $this->schedulesForDate($event, $selectedDay);
                $dayRange = $this->formatDayScheduleRange($event, $selectedDay, $daySchedules);
                $dayLabel = null;
                if ($event->is_multi_day && $event->event_date) {
                    $dayNum = $event->event_date->copy()->startOfDay()->diffInDays($selectedDay) + 1;
                    $dayLabel = "Hari {$dayNum} dari {$event->duration_days}";
                }
                
                return [
                    'id' => $event->id,
                    'title' => $event->name ?: ('Pernikahan ' . $displayCouple),
                    'couple_name' => $displayCouple,
                    'type' => 'client_event',
                    'event_type' => $event->event_type ? ucfirst(str_replace('_', ' ', $event->event_type)) : 'Wedding',
                    'day_label' => $dayLabel,
                    'venue' => $booking ? $booking->venue_name : 'Venue Rekanan',
                    'venue_city' => $booking ? $booking->venue_city : null,
                    'schedule' => $dayRange['label'],
                    'status' => ucfirst($event->status),
                    'package' => $event->package ? $event->package->name : ($booking && $booking->package ? $booking->package->name : 'Custom Package'),
                    'vendor_count' => $daySchedules->count(),
                    'total_vendor_count' => $event->schedules->count(),
                    'vendors' => $daySchedules->map(function($schedule) use ($selectedDay) {
                        return [
                            'name' => $schedule->vendor ? $schedule->vendor->name : ($schedule->activity ?: 'Vendor'),
                            'category' => $schedule->vendor && $schedule->vendor->category ? $schedule->vendor->category->name : 'Vendor',
                            'time_range' => $this->formatScheduleForDay($schedule, $selectedDay),
                            'status' => $schedule->status
                        ];
                    })->values(),
                    'team_count' => $event->eventMembers->count(),
                    'lead_director' => $leadDirector && $leadDirector->member ? ($leadDirector->member->call_sign ?: $leadDirector->member->name) : 'Belum ditentukan',
                    'notes' => $event->notes,
                    'url' => route('admin.events.show', $event->id),
                    'edit_url' => route('admin.events.edit', $event->id)
                ];
            });

        $organizerEvents = OrganizerEvent::whereDate('event_date', $date)
            ->get()
            ->map(function ($event) {
                return [
                    'id' => $event->id,
                    'title' => $event->title,
                    'couple_name' => null,
                    'type' => 'organizer_event',
                    'event_type' => ucfirst(str_replace('_', ' ', $event->event_type)),
                    'venue' => $event->location ?: 'Internal Office MyDream',
                    'venue_city' => null,
                    'schedule' => $event->start_time && $event->end_time 
                        ? Carbon::parse($event->start_time)->format('H:i') . ' - ' . Carbon::parse($event->end_time)->format('H:i') . ' WIB'
                        : 'Waktu fleksibel',
                    'status' => ucfirst($event->status),
                    'priority' => ucfirst($event->priority),
                    'attendees' => $event->attendees,
                    'description' => $event->description,
                    'notes' => $event->notes,
                    'url' => route('admin.organizer-event.show', $event->id),
                    'edit_url' => route('admin.organizer-event.edit', $event->id)
                ];
            });

        $allEvents = $clientEvents->concat($organizerEvents)->values();

        return response()->json([
            'events' => $allEvents,
            'date' => $date,
            'count' => [
                'total' => $allEvents->count(),
                'client_events' => $clientEvents->count(),
                'organizer_events' => $organizerEvents->count()
            ]
        ]);
    }

    public function getEventDetail(Request $request, $id)
    {
        if ($request->query('type') === 'organizer_event') {
            $orgEvent = OrganizerEvent::find($id);
            if (!$orgEvent) {
                return response()->json(['error' => 'Agenda tidak ditemukan'], 404);
            }

            return response()->json([
                'id' => $orgEvent->id,
                'title' => $orgEvent->title,
                'type' => 'organizer_event',
                'event_type' => ucfirst(str_replace('_', ' ', $orgEvent->event_type)),
                'event_date' => $orgEvent->event_date ? $orgEvent->event_date->translatedFormat('l, d F Y') : 'N/A',
                'venue' => $orgEvent->location ?: 'Internal Office MyDream',
                'schedule' => $orgEvent->start_time ? (is_string($orgEvent->start_time) ? substr($orgEvent->start_time, 0, 5) : $orgEvent->start_time->format('H:i')) . ($orgEvent->end_time ? ' - ' . (is_string($orgEvent->end_time) ? substr($orgEvent->end_time, 0, 5) : $orgEvent->end_time->format('H:i')) : '') . ' WIB' : 'Waktu fleksibel',
                'status' => ucfirst($orgEvent->status),
                'priority' => ucfirst($orgEvent->priority),
                'attendees' => $orgEvent->attendees,
                'description' => $orgEvent->description,
                'notes' => $orgEvent->notes,
                'url' => route('admin.organizer-event.show', $orgEvent->id),
                'edit_url' => route('admin.organizer-event.edit', $orgEvent->id),
            ]);
        }

        $event = Event::with(['booking.client', 'schedules.vendor.category', 'eventMembers.member', 'package'])
            ->find($id);

        if (!$event) {
            return response()->json(['error' => 'Event tidak ditemukan'], 404);
        }

        $booking = $event->booking;
        $client = $booking ? $booking->client : null;
        $leadMember = $event->eventMembers->sortBy(fn($em) => $em->roleRank())->first();

        $event->syncScheduleDayNumbers();
        $effectiveStart = $event->effective_start_time;
        $effectiveEnd = $event->effective_end_time;
        $scheduleLabel = $effectiveStart && $effectiveEnd
            ? Carbon::parse($effectiveStart)->format('H:i') . ' - ' . Carbon::parse($effectiveEnd)->format('H:i') . ' WIB'
            : ($effectiveStart ? Carbon::parse($effectiveStart)->format('H:i') . ' WIB' : 'Belum ada jadwal');

        return response()->json([
            'id' => $event->id,
            'title' => $event->name ?: ($client ? 'Pernikahan ' . $client->groom_name . ' & ' . $client->bride_name : 'Event Wedding'),
            'couple_name' => $client ? ($client->groom_name . ' & ' . $client->bride_name) : 'N/A',
            'type' => 'client_event',
            'event_type' => $event->event_type ? ucfirst(str_replace('_', ' ', $event->event_type)) : 'Akad / Resepsi',
            'event_date' => $event->date_label . ($event->is_multi_day ? ' (' . $event->duration_days . ' Hari)' : ''),
            'venue' => $booking ? $booking->venue_name : 'Venue Rekanan',
            'venue_city' => $booking ? $booking->venue_city : null,
            'venue_address' => $booking ? $booking->venue_address : null,
            'schedule' => $scheduleLabel,
            'status' => ucfirst($event->status),
            'guest_count' => $event->guest_count ?? ($booking ? $booking->guest_count : null),
            'package' => $event->package ? $event->package->name : ($booking && $booking->package ? $booking->package->name : 'Custom Vendor'),
            'lead_director' => $leadMember && $leadMember->member ? ($leadMember->member->call_sign ?: $leadMember->member->name) : 'Belum ditentukan',
            'lead_director_full' => $leadMember && $leadMember->member ? $leadMember->member->name : null,
            'lead_director_role' => $leadMember ? $leadMember->role : 'Lead Coordinator',
            'lead_director_phone' => $leadMember && $leadMember->member ? $leadMember->member->phone : null,
            'vendor_count' => $event->schedules->count(),
            'vendors' => $event->schedules->sortBy('start_time')->values()->map(function($schedule) use ($event) {
                $startDt = $schedule->start_time ? Carbon::parse($schedule->start_time) : null;
                $endDt = $schedule->end_time ? Carbon::parse($schedule->end_time) : null;
                $isCrossDay = $startDt && $endDt && !$startDt->isSameDay($endDt);

                return [
                    'name' => $schedule->vendor ? $schedule->vendor->name : ($schedule->activity ?: 'Vendor'),
                    'category' => $schedule->vendor && $schedule->vendor->category ? $schedule->vendor->category->name : 'Vendor Rekanan',
                    'start_time' => $startDt
                        ? ($isCrossDay
                            ? $startDt->locale('id')->translatedFormat('d M H:i')
                            : ($event->is_multi_day ? 'Hari ' . $schedule->day_number . ' · ' : '') . $startDt->format('H:i'))
                        : null,
                    'end_time' => $endDt
                        ? ($isCrossDay
                            ? $endDt->locale('id')->translatedFormat('d M H:i')
                            : $endDt->format('H:i'))
                        : null,
                    'status' => $schedule->status
                ];
            }),
            'team_count' => $event->eventMembers->count(),
            'team_members' => $event->eventMembers->sortBy(fn($em) => $em->roleRank())->values()->map(function($em) {
                return [
                    'name' => $em->member ? $em->member->name : 'N/A',
                    'call_sign' => $em->member ? $em->member->call_sign : null,
                    'role' => $em->role ?? ($em->member ? $em->member->position : 'Crew'),
                    'is_coordinator' => $em->isCoordinator()
                ];
            }),
            'notes' => $event->notes,
            'url' => route('admin.events.show', $event->id),
            'edit_url' => route('admin.events.edit', $event->id),
        ]);
    }

    /**
     * Ambil jadwal vendor event yang aktif pada tanggal yang dipilih.
     */
    private function schedulesForDate(Event $event, Carbon $day)
    {
        $dayStart = $day->copy()->startOfDay();
        $dayEnd = $day->copy()->endOfDay();

        return $event->schedules
            ->filter(function ($schedule) use ($dayStart, $dayEnd) {
                if (!$schedule->start_time) {
                    return false;
                }
                $start = Carbon::parse($schedule->start_time);
                $end = $schedule->end_time ? Carbon::parse($schedule->end_time) : $start;

                return $start->lte($dayEnd) && $end->gte($dayStart);
            })
            ->sortBy('start_time')
            ->values();
    }

    /**
     * Format jam satu jadwal vendor secara kontekstual pada hari yang sedang dilihat di kalender.
     */
    private function formatScheduleForDay($schedule, Carbon $day): string
    {
        if (!$schedule->start_time) {
            return '-';
        }
        $start = Carbon::parse($schedule->start_time);
        $end = $schedule->end_time ? Carbon::parse($schedule->end_time) : null;
        $dayStart = $day->copy()->startOfDay();
        $dayEnd = $day->copy()->endOfDay();

        $startsBefore = $start->lt($dayStart);
        $endsAfter = $end && $end->gt($dayEnd);

        if (!$startsBefore && !$endsAfter) {
            return $end ? $start->format('H:i') . ' - ' . $end->format('H:i') : $start->format('H:i');
        }

        if (!$startsBefore && $endsAfter) {
            $nextDayLabel = $end->isSameDay($day->copy()->addDay())
                ? 'besok ' . $end->format('H:i')
                : $end->locale('id')->translatedFormat('d M H:i');
            return $start->format('H:i') . ' → ' . $nextDayLabel;
        }

        if ($startsBefore && !$endsAfter) {
            return $end ? 'Lanjutan → ' . $end->format('H:i') : 'Lanjutan kemarin';
        }

        return 'Sepanjang hari (lanjutan)';
    }

    /**
     * Format rentang jam khusus untuk satu hari pada kalender.
     */
    private function formatDayScheduleRange(Event $event, Carbon $day, $daySchedules): array
    {
        if ($daySchedules->isNotEmpty()) {
            $firstStart = Carbon::parse($daySchedules->min('start_time'));
            $lastEndRaw = $daySchedules->pluck('end_time')->filter()->max();
            $lastEnd = $lastEndRaw ? Carbon::parse($lastEndRaw) : null;

            $startsBefore = $firstStart->copy()->startOfDay()->lt($day->copy()->startOfDay());
            $startStr = $startsBefore ? 'Lanjutan kemarin' : $firstStart->format('H:i');

            if ($lastEnd) {
                $endsAfterDay = $lastEnd->copy()->startOfDay()->gt($day->copy()->startOfDay());
                if ($endsAfterDay) {
                    $endTail = $lastEnd->isSameDay($day->copy()->addDay())
                        ? 'besok ' . $lastEnd->format('H:i')
                        : $lastEnd->locale('id')->translatedFormat('d M H:i');
                    return [
                        'time' => $startsBefore ? '00:00' : $firstStart->format('H:i'),
                        'short' => "{$startStr} → {$endTail}",
                        'label' => "{$startStr} → {$endTail} WIB",
                    ];
                }

                $endStr = $lastEnd->format('H:i');
                return [
                    'time' => $startsBefore ? '00:00' : $firstStart->format('H:i'),
                    'short' => $startsBefore ? "Lanjutan → {$endStr}" : "{$startStr} - {$endStr}",
                    'label' => $startsBefore ? "Lanjutan kemarin → {$endStr} WIB" : "{$startStr} - {$endStr} WIB",
                ];
            }

            return [
                'time' => $startsBefore ? '00:00' : $firstStart->format('H:i'),
                'short' => $startStr,
                'label' => $startsBefore ? $startStr : "{$startStr} WIB",
            ];
        }

        if ($event->is_multi_day) {
            return [
                'time' => null,
                'short' => null,
                'label' => 'Belum ada jadwal di hari ini',
            ];
        }

        $effectiveStart = $event->effective_start_time;
        $effectiveEnd = $event->effective_end_time;
        if ($effectiveStart && $effectiveEnd) {
            $s = Carbon::parse($effectiveStart)->format('H:i');
            $e = Carbon::parse($effectiveEnd)->format('H:i');
            return [
                'time' => $s,
                'short' => "{$s} - {$e}",
                'label' => "{$s} - {$e} WIB",
            ];
        }
        if ($effectiveStart) {
            $s = Carbon::parse($effectiveStart)->format('H:i');
            return [
                'time' => $s,
                'short' => $s,
                'label' => "{$s} WIB",
            ];
        }

        return [
            'time' => null,
            'short' => null,
            'label' => 'Waktu belum ditentukan',
        ];
    }
}
