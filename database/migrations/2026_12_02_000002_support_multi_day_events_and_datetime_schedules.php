<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. events.end_date (data lama: end_date = event_date)
        Schema::table('events', function (Blueprint $table): void {
            $table->date('end_date')->nullable()->after('event_date');
        });

        DB::table('events')->whereNull('end_date')->update(['end_date' => DB::raw('`event_date`')]);

        Schema::table('events', function (Blueprint $table): void {
            $table->date('end_date')->nullable(false)->change();
            $table->index(['event_date', 'end_date'], 'events_date_range_index');
        });

        DB::statement('ALTER TABLE `events` ADD CONSTRAINT `events_date_range_check` CHECK (`end_date` >= `event_date`)');

        // 2. schedules.start_time / end_time: TIME -> DATETIME (jam lama digabung dengan events.event_date)
        Schema::table('schedules', function (Blueprint $table): void {
            $table->dateTime('start_dt_tmp')->nullable()->after('location');
            $table->dateTime('end_dt_tmp')->nullable()->after('start_dt_tmp');
        });

        $eventDates = DB::table('events')->pluck('event_date', 'id');

        foreach (DB::table('schedules')->select(['id', 'event_id', 'start_time', 'end_time'])->get() as $row) {
            $baseDate = ($row->event_id && isset($eventDates[$row->event_id]))
                ? Carbon::parse($eventDates[$row->event_id])->toDateString()
                : now()->toDateString();

            $rawStart = trim((string) ($row->start_time ?? ''));
            $start = preg_match('/^\d{4}-\d{2}-\d{2}/', $rawStart)
                ? Carbon::parse($rawStart)
                : Carbon::parse($baseDate . ' ' . ($rawStart !== '' ? $rawStart : '09:00:00'));

            $end = null;
            $rawEnd = trim((string) ($row->end_time ?? ''));
            if ($rawEnd !== '') {
                $end = preg_match('/^\d{4}-\d{2}-\d{2}/', $rawEnd)
                    ? Carbon::parse($rawEnd)
                    : Carbon::parse($baseDate . ' ' . $rawEnd);

                if ($end->lt($start)) {
                    $end->addDay();
                }
            }

            DB::table('schedules')->where('id', $row->id)->update([
                'start_dt_tmp' => $start->format('Y-m-d H:i:s'),
                'end_dt_tmp' => $end?->format('Y-m-d H:i:s'),
            ]);
        }

        Schema::table('schedules', function (Blueprint $table): void {
            $table->dropColumn(['start_time', 'end_time']);
        });

        Schema::table('schedules', function (Blueprint $table): void {
            $table->renameColumn('start_dt_tmp', 'start_time');
            $table->renameColumn('end_dt_tmp', 'end_time');
        });

        Schema::table('schedules', function (Blueprint $table): void {
            $table->dateTime('start_time')->nullable(false)->change();
            $table->index(['event_id', 'start_time'], 'schedules_event_start_index');
            $table->index(['vendor_id', 'start_time'], 'schedules_vendor_start_index');
        });

        DB::statement('ALTER TABLE `schedules` ADD CONSTRAINT `schedules_time_range_check` CHECK (`end_time` IS NULL OR `end_time` >= `start_time`)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE `schedules` DROP CHECK `schedules_time_range_check`');

        Schema::table('schedules', function (Blueprint $table): void {
            $table->dropIndex('schedules_event_start_index');
            $table->dropIndex('schedules_vendor_start_index');
            $table->time('start_t_tmp')->nullable()->after('location');
            $table->time('end_t_tmp')->nullable()->after('start_t_tmp');
        });

        foreach (DB::table('schedules')->select(['id', 'start_time', 'end_time'])->get() as $row) {
            DB::table('schedules')->where('id', $row->id)->update([
                'start_t_tmp' => $row->start_time ? Carbon::parse($row->start_time)->format('H:i:s') : '09:00:00',
                'end_t_tmp' => $row->end_time ? Carbon::parse($row->end_time)->format('H:i:s') : null,
            ]);
        }

        Schema::table('schedules', function (Blueprint $table): void {
            $table->dropColumn(['start_time', 'end_time']);
        });

        Schema::table('schedules', function (Blueprint $table): void {
            $table->renameColumn('start_t_tmp', 'start_time');
            $table->renameColumn('end_t_tmp', 'end_time');
        });

        Schema::table('schedules', function (Blueprint $table): void {
            $table->time('start_time')->nullable(false)->change();
        });

        DB::statement('ALTER TABLE `events` DROP CHECK `events_date_range_check`');

        Schema::table('events', function (Blueprint $table): void {
            $table->dropIndex('events_date_range_index');
            $table->dropColumn('end_date');
        });
    }
};
