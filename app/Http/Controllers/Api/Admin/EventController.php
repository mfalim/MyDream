<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Vendor;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EventController extends Controller
{
    public function index(Request $request)
    {
        $paginator = Event::with(['booking.client', 'package', 'schedules.vendor', 'eventMembers.member'])
            ->latest('event_date')
            ->paginate($request->integer('per_page', 20));

        $paginator->getCollection()->each(fn (Event $e) => $e->syncScheduleDayNumbers());

        return response()->json($paginator);
    }

    public function store(Request $request)
    {
        $data = $this->eventData($request);
        $event = DB::transaction(function () use ($data) {
            $schedules = $data['schedules'] ?? [];
            unset($data['schedules']);
            $data['end_date'] = $data['end_date'] ?? $data['event_date'];
            $event = Event::create($data);
            $this->persistSchedules($event, $schedules);

            return $event;
        });

        return response()->json(['data' => $event->load('schedules.vendor')->syncScheduleDayNumbers()], 201);
    }

    public function show(int $id)
    {
        $event = Event::with(['booking.client', 'package', 'schedules.vendor', 'schedules.member', 'eventMembers.member'])->findOrFail($id);
        $event->syncScheduleDayNumbers();

        return response()->json(['data' => $event]);
    }

    public function update(Request $request, int $id)
    {
        $event = Event::findOrFail($id);
        $data = $this->eventData($request, true);
        $schedules = $data['schedules'] ?? null;
        unset($data['schedules']);
        DB::transaction(function () use ($event, $data, $schedules) {
            $event->update($data);
            $event->refresh();
            if ($schedules !== null) {
                $event->schedules()->delete();
                $this->persistSchedules($event, $schedules);
            }
        });

        return response()->json(['data' => $event->fresh()->load('schedules.vendor')->syncScheduleDayNumbers()]);
    }

    public function destroy(int $id)
    {
        Event::findOrFail($id)->delete();

        return response()->json(['message' => 'Event deleted.']);
    }

    private function persistSchedules(Event $event, array $schedules): void
    {
        foreach ($schedules as $schedule) {
            $vendor = isset($schedule['vendor_id']) ? Vendor::findOrFail($schedule['vendor_id']) : null;
            [$startDt, $endDt] = $event->resolveScheduleWindow(
                $schedule['start_date'] ?? null,
                $schedule['start_time'] ?? '09:00',
                $schedule['end_date'] ?? null,
                $schedule['end_time'] ?? '17:00',
                $vendor?->name
            );

            unset($schedule['start_date'], $schedule['end_date']);
            $schedule['start_time'] = $startDt->format('Y-m-d H:i:s');
            $schedule['end_time'] = $endDt->format('Y-m-d H:i:s');

            $event->schedules()->create($schedule + ['activity' => $vendor?->name ?? 'Activity']);
        }

        $minStart = $event->schedules()->min('start_time');
        $maxEnd = $event->schedules()->max('end_time');
        if ($minStart || $maxEnd) {
            $event->update([
                'start_time' => $minStart ? Carbon::parse($minStart)->format('H:i:s') : null,
                'end_time' => $maxEnd ? Carbon::parse($maxEnd)->format('H:i:s') : null,
            ]);
        }
    }

    private function eventData(Request $request, bool $partial = false): array
    {
        return $request->validate([
            'booking_id' => [$partial ? 'sometimes' : 'required', 'exists:bookings,id'],
            'name' => [$partial ? 'sometimes' : 'required', 'string', 'max:255'],
            'event_type' => ['nullable', 'string', 'max:100'],
            'event_date' => [$partial ? 'sometimes' : 'required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:event_date'],
            'guest_count' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'package_id' => ['nullable', 'exists:packages,id'],
            'notes' => ['nullable', 'string'],
            'status' => ['sometimes', 'in:draft,scheduled,upcoming,ongoing,completed,cancelled'],
            'schedules' => ['sometimes', 'array'],
            'schedules.*.vendor_id' => ['nullable', 'exists:vendors,id'],
            'schedules.*.member_id' => ['nullable', 'exists:members,id'],
            'schedules.*.activity' => ['nullable', 'string', 'max:255'],
            'schedules.*.location' => ['nullable', 'string', 'max:255'],
            'schedules.*.start_date' => ['nullable', 'date_format:Y-m-d'],
            'schedules.*.end_date' => ['nullable', 'date_format:Y-m-d'],
            'schedules.*.start_time' => ['nullable', 'date_format:H:i'],
            'schedules.*.end_time' => ['nullable', 'date_format:H:i'],
            'schedules.*.status' => ['sometimes', 'in:pending,approved,rejected'],
            'schedules.*.notes' => ['nullable', 'string'],
        ]);
    }
}
