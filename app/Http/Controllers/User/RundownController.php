<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Client;
use App\Models\Event;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RundownController extends Controller
{
    public function index(Request $request)
    {
        $client = Client::where('users_id', Auth::id())->first();

        if (! $client) {
            return redirect()
                ->route('client.profile')
                ->with('error', 'Lengkapi data mempelai terlebih dahulu');
        }

        $year = (int) $request->get('year', date('Y'));
        $month = (int) $request->get('month', date('m'));

        $firstWeekday = (int) date('N', mktime(0, 0, 0, $month, 1, $year));
        $daysInMonth = (int) date('t', mktime(0, 0, 0, $month, 1, $year));

        $startDate = Carbon::create($year, $month, 1)->startOfMonth();
        $endDate = Carbon::create($year, $month, $daysInMonth)->endOfMonth();
        $eligibleBookingIds = $this->eligibleBookingIds($client);

        $monthEventModels = Event::with(['booking.client', 'schedules.vendor', 'eventMembers.member'])
            ->whereHas('booking', function ($query) use ($client, $eligibleBookingIds) {
                $query
                    ->where('client_id', $client->id)
                    ->where('status', 'approved')
                    ->whereIn('id', $eligibleBookingIds);
            })
            ->overlappingRange($startDate, $endDate)
            ->orderBy('event_date')
            ->orderBy('start_time')
            ->get();

        $eventsByDay = [];

        foreach ($monthEventModels as $event) {
            $type = 'full';
            if ($event->guest_count < 100) {
                $type = 'intimate';
            } elseif (
                stripos($event->name, 'gladi') !== false ||
                stripos($event->notes ?? '', 'gladi') !== false
            ) {
                $type = 'rehearsal';
            }

            foreach ($event->datesWithin($startDate, $endDate) as $cursor) {
                $day = (int) $cursor->format('d');
                $dayNum = $event->event_date->copy()->startOfDay()->diffInDays($cursor) + 1;
                $eventsByDay[$day][] = [
                    'type' => $type,
                    'label' => $event->name . ($event->is_multi_day ? " (Hari {$dayNum})" : ''),
                    'event_id' => $event->id,
                ];
            }
        }

        $cells = [];

        for ($i = 1; $i < $firstWeekday; $i++) {
            $cells[] = null;
        }

        for ($d = 1; $d <= $daysInMonth; $d++) {
            $date = sprintf('%04d-%02d-%02d', $year, $month, $d);

            $cells[] = [
                'num' => $d,
                'date' => $date,
                'is_peak' => isset($eventsByDay[$d]) && count($eventsByDay[$d]) >= 3,
                'events' => $eventsByDay[$d] ?? [],
            ];
        }

        while (count($cells) % 7 !== 0) {
            $cells[] = null;
        }

        $weeks = array_chunk($cells, 7);

        $totalEvents = collect($eventsByDay)->flatten(1)->count();
        $todayEvents = $eventsByDay[(int) date('d')] ?? [];
        $rehearsalCount = collect($eventsByDay)->flatten(1)->where('type', 'rehearsal')->count();

        $peakDay = collect($eventsByDay)->sortByDesc(fn ($events) => count($events))->first();

        $peakDate = null;
        if ($peakDay) {
            foreach ($cells as $cell) {
                if ($cell && isset($cell['events']) && $cell['events'] === $peakDay) {
                    $peakDate = $cell;
                    break;
                }
            }
        }

        $selectedDate = $request->get('selected', $peakDate['date'] ?? date('Y-m-d'));

        $selectedEvents = Event::with(['booking.client', 'schedules.vendor', 'eventMembers.member'])
            ->whereHas('booking', function ($query) use ($client, $eligibleBookingIds) {
                $query
                    ->where('client_id', $client->id)
                    ->where('status', 'approved')
                    ->whereIn('id', $eligibleBookingIds);
            })
            ->overlappingDate($selectedDate)
            ->get();

        $monthEvents = $monthEventModels
            ->map(function ($event) {
                $eventDate = Carbon::parse($event->event_date);
                $startTime = $event->start_time
                    ? Carbon::parse($event->start_time)->format('H.i')
                    : '-';

                $endTime = $event->end_time
                    ? Carbon::parse($event->end_time)->format('H.i')
                    : '-';

                return [
                    'date' => $eventDate->format('Y-m-d'),
                    'date_label' => $event->is_multi_day
                        ? $eventDate->isoFormat('D') . '–' . Carbon::parse($event->end_date)->isoFormat('D MMM')
                        : $eventDate->isoFormat('D MMM'),
                    'session' => $event->start_time && Carbon::parse($event->start_time)->hour < 16 ? 'Siang' : 'Malam',
                    'time' => $startTime . ' - ' . $endTime,
                    'couple' => ($event->booking->client->groom_name ?? '-') . ' & ' . ($event->booking->client->bride_name ?? '-'),
                    'venue' => $event->booking->venue_name ?? 'Venue',
                    'hall' => $event->booking->venue_address ?? '',
                    'lead' => $event->eventMembers->first()?->member?->name ?? 'TBA',
                    'crew' => $event->eventMembers->count() . ' Personil',
                    'progress_label' => 'Status: ' . ucfirst($event->status),
                ];
            })
            ->values()
            ->toArray();

        $crewTotal = $selectedEvents->sum(fn ($event) => $event->eventMembers->count());

        $monthLabel = Carbon::create($year, $month, 1)->isoFormat('MMMM YYYY');

        return view('user.rundown.calendar', [
            'monthLabel' => $monthLabel,
            'weeks' => $weeks,
            'tabCounts' => [
                'all' => $totalEvents,
                'today' => count($todayEvents),
                'rehearsal' => $rehearsalCount,
                'upcoming' => collect($eventsByDay)
                    ->filter(function ($events, $day) {
                        return $day >= (int) date('d');
                    })
                    ->flatten(1)
                    ->count(),
            ],
            'highlight' => [
                'title' => $peakDate
                    ? Carbon::parse($peakDate['date'])->isoFormat('dddd, D MMMM YYYY')
                    : 'Tidak ada acara',
                'desc' => $peakDay
                    ? count($peakDay) . ' acara berlangsung serentak di berbagai venue.'
                    : '',
                'crew_count' => $peakDay ? count($peakDay) : 0,
                'date' => $peakDate['date'] ?? date('Y-m-d'),
                'date_short' => $peakDate
                    ? Carbon::parse($peakDate['date'])->format('d M')
                    : date('d M'),
            ],
            'selected' => [
                'date' => $selectedDate,
                'date_short' => Carbon::parse($selectedDate)->format('d M'),
                'date_label' => Carbon::parse($selectedDate)->isoFormat('dddd, D MMMM YYYY'),
                'event_count' => $selectedEvents->count(),
                'crew_percent' => $crewTotal > 0 ? 100 : 0,
                'crew_ready' => $crewTotal,
                'crew_total' => $crewTotal,
                'leads' => $selectedEvents->count(),
                'mcs' => $selectedEvents->count(),
                'floor' => max(0, $crewTotal - $selectedEvents->count() * 2),
            ],
            'monthEvents' => $monthEvents,
        ]);
    }

    private function eligibleBookingIds(Client $client)
    {
        return $client->bookings()
            ->where('status', 'approved')
            ->with(['events' => fn ($query) => $query->orderBy('id')])
            ->get()
            ->filter(function ($booking) {
                $firstEvent = $booking->events->first();

                return ! $firstEvent || $firstEvent->status !== 'completed';
            })
            ->pluck('id');
    }

    public function show($date)
    {
        $client = Client::where('users_id', auth()->id())->first();

        if (! $client) {
            return redirect()->route('client.profile')->with('error', 'Lengkapi data mempelai terlebih dahulu');
        }

        $events = Event::with([
            'booking.client',
            'booking.package',
            'schedules.vendor.category',
            'schedules.member',
            'eventMembers.member',
            'package',
        ])
            ->overlappingDate($date)
            ->whereHas('booking', fn ($query) => $query
                ->where('client_id', $client->id)
                ->where('status', 'approved')
                ->whereIn('id', $this->eligibleBookingIds($client)))
            ->orderBy('start_time')
            ->get();

        abort_if($events->isEmpty(), 404);

        $now = Carbon::now();
        $events = $events->map(function ($event) use ($now) {
            $eventDate = Carbon::parse($event->event_date)->toDateString();
            $event->rundownPhases = $event->schedules->sortBy('start_time')->groupBy('activity')->map(function ($schedules, $activity) use ($now, $eventDate) {
                $items = $schedules->map(function ($schedule) use ($now, $eventDate) {
                    $startValue = $schedule->start_time;
                    $endValue = $schedule->end_time;

                    $start = $startValue
                        ? (preg_match('/^\d{4}-\d{2}-\d{2}/', (string) $startValue)
                            ? Carbon::parse($startValue)
                            : Carbon::parse($eventDate . ' ' . $startValue))
                        : null;

                    $end = $endValue
                        ? (preg_match('/^\d{4}-\d{2}-\d{2}/', (string) $endValue)
                            ? Carbon::parse($endValue)
                            : Carbon::parse($eventDate . ' ' . $endValue))
                        : ($start ? $start->copy() : null);

                    if (! $start || ! $end) {
                        return null;
                    }

                    return [
                        'time' => $start->format('H:i'),
                        'title' => $schedule->vendor?->name ?: $schedule->activity,
                        'note' => $schedule->notes,
                        'tag' => $schedule->vendor?->category?->name,
                        'done' => $now->gt($end),
                        'active' => $now->between($start, $end),
                        'start' => $start,
                        'end' => $end,
                    ];
                })->filter()->values();

                $first = $items->first();
                $last = $items->last();
                if (! $first || ! $last) {
                    return null;
                }

                $isActive = $items->contains(fn ($item) => $item['active']);
                $isDone = $items->every(fn ($item) => $item['done']);

                return [
                    'title' => $activity ?: 'Rangkaian Acara',
                    'state' => $isActive ? 'active' : ($isDone ? 'done' : 'pending'),
                    'state_label' => $isActive ? 'Sedang Berlangsung' : ($isDone ? 'Selesai' : 'Menunggu'),
                    'time_range' => $first['start']->format('H:i') . ' - ' . $last['end']->format('H:i') . ' WIB',
                    'items' => $items,
                ];
            })->filter()->values();

            return $event;
        });

        return view('user.rundown.event-detail', [
            'dateLabel' => Carbon::parse($date)->isoFormat('dddd, D MMMM YYYY'),
            'events' => $events,
        ]);
    }

    public function create()
    {
        $client = Client::where('users_id', Auth::id())->first();

        if (! $client) {
            return redirect()
                ->route('client.profile')
                ->with('error', 'Lengkapi data mempelai terlebih dahulu');
        }

        $bookings = Booking::query()
            ->where('client_id', $client->id)
            ->where('status', 'approved')
            ->with([
                'client',
                'vendors.category',
                'events.schedules.member',
                'events.schedules.vendor.category',
            ])
            ->orderByDesc('created_at')
            ->get();

        $bookingVendorData = $bookings->mapWithKeys(function (Booking $booking): array {
            $scheduleCollection = $booking->events
                ->flatMap(fn ($event) => $event->schedules)
                ->filter(fn ($schedule) => $schedule->vendor_id && $schedule->vendor);

            $vendors = $booking->vendors
                ->concat($scheduleCollection->pluck('vendor'))
                ->filter()
                ->unique('id')
                ->values()
                ->map(fn ($vendor) => [
                    'id' => $vendor->id,
                    'label' => $vendor->name . ($vendor->category?->name ? ' - ' . $vendor->category->name : ''),
                ]);

            $membersByVendor = $scheduleCollection
                ->filter(fn ($schedule) => $schedule->member_id && $schedule->member)
                ->groupBy('vendor_id')
                ->map(fn ($schedules) => $schedules
                    ->unique('member_id')
                    ->map(fn ($schedule) => [
                        'id' => $schedule->member->id,
                        'label' => $schedule->member->name . ($schedule->member->call_sign ? ' (' . $schedule->member->call_sign . ')' : ''),
                    ])
                    ->values()
                );

            return [(string) $booking->id => [
                'vendors' => $vendors->values(),
                'membersByVendor' => $membersByVendor,
            ]];
        });

        return view('user.rundown.create', compact('bookings', 'bookingVendorData'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'booking_id' => 'required|exists:bookings,id',
            'name' => 'required|string|max:255',
            'event_type' => 'required|string|max:100',
            'event_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:event_date',
            'guest_count' => 'required|integer|min:1|max:10000',
            'package_id' => 'required|exists:packages,id',
            'notes' => 'nullable|string',

            'vendors' => 'nullable|array',
            'vendors.*.vendor_id' => 'required|exists:vendors,id',
            'vendors.*.activity' => 'required|string|max:255',
            'vendors.*.location' => 'nullable|string|max:255',
            'vendors.*.start_time' => 'required|date_format:H:i',
            'vendors.*.end_time' => 'required|date_format:H:i',
            'vendors.*.notes' => 'nullable|string',

            'members' => 'nullable|array',
            'members.*.member_id' => 'required|exists:members,id',
            'members.*.role' => 'required|string|max:100',
            'members.*.notes' => 'nullable|string',
        ]);

        $client = Client::where('users_id', Auth::id())->first();

        if (! $client) {
            return redirect()
                ->route('client.profile')
                ->with('error', 'Lengkapi data mempelai terlebih dahulu');
        }

        $booking = Booking::where('id', $validated['booking_id'])
            ->where('client_id', $client->id)
            ->first();

        if (! $booking) {
            abort(403, 'Booking tidak dapat diakses.');
        }

        $allowedVendorIds = $booking->load([
            'vendors',
            'events.schedules',
        ])->vendors
            ->pluck('id')
            ->merge($booking->events->flatMap(fn ($event) => $event->schedules->pluck('vendor_id')))
            ->filter()
            ->unique()
            ->map(fn ($id) => (int) $id);

        foreach ($validated['vendors'] ?? [] as $vendor) {
            abort_unless(
                $allowedVendorIds->contains((int) $vendor['vendor_id']),
                422,
                'Vendor tidak tersedia pada booking yang dipilih.'
            );
        }

        $allowedMemberIds = $booking->events
            ->flatMap(fn ($event) => $event->schedules->pluck('member_id'))
            ->filter()
            ->unique()
            ->map(fn ($id) => (int) $id);

        foreach ($validated['members'] ?? [] as $member) {
            abort_unless(
                $allowedMemberIds->contains((int) $member['member_id']),
                422,
                'Member PIC tidak tersedia pada jadwal vendor booking yang dipilih.'
            );
        }

        $event = DB::transaction(function () use ($validated, $booking) {
            $event = Event::create([
                'booking_id' => $booking->id,
                'name' => $validated['name'],
                'event_type' => $validated['event_type'],
                'event_date' => $validated['event_date'],
                'end_date' => $validated['end_date'] ?? $validated['event_date'],
                'guest_count' => $validated['guest_count'],
                'package_id' => $validated['package_id'],
                'notes' => $validated['notes'] ?? null,
                'status' => 'pending',
            ]);

            foreach ($validated['vendors'] ?? [] as $vendor) {
                $event->schedules()->create([
                    'vendor_id' => $vendor['vendor_id'],
                    'price' => \App\Models\Vendor::find($vendor['vendor_id'])?->price,
                    'activity' => $vendor['activity'],
                    'location' => $vendor['location'] ?? null,
                    'start_time' => $validated['event_date'] . ' ' . $vendor['start_time'],
                    'end_time' => $validated['event_date'] . ' ' . $vendor['end_time'],
                    'notes' => $vendor['notes'] ?? null,
                    'status' => 'pending',
                ]);
            }

            foreach ($validated['members'] ?? [] as $member) {
                $event->eventMembers()->create([
                    'member_id' => $member['member_id'],
                    'role' => $member['role'],
                    'notes' => $member['notes'] ?? null,
                    'status' => 'approved',
                    'attendance_status' => 'full_day',
                    'actual_hours' => 0,
                    'allowance' => 0,
                    'payment_status' => 'pending',
                ]);
            }

            $event->refresh();
            $schedules = $event->schedules;

            if ($schedules->isNotEmpty()) {
                $minStart = $schedules->min('start_time');
                $maxEnd = $schedules->max('end_time');
                $event->update([
                    'start_time' => $minStart ? Carbon::parse($minStart)->format('H:i:s') : null,
                    'end_time' => $maxEnd ? Carbon::parse($maxEnd)->format('H:i:s') : null,
                ]);
            }

            return $event;
        });

        return redirect()->route('user.rundown')->with('success', 'Acara berhasil ditambahkan');
    }
}
