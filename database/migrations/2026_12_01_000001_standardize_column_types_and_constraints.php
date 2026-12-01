<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table): void {
            $table->string('category', 100)->default('Artikel')->change();
            $table->string('author', 150)->nullable()->change();
        });
        DB::statement('ALTER TABLE `articles` ADD CONSTRAINT `articles_rating_check` CHECK (`rating` IS NULL OR (`rating` >= 1 AND `rating` <= 5))');

        Schema::table('bookings', function (Blueprint $table): void {
            $table->string('invoice_number', 32)->nullable()->change();
            $table->string('venue_city', 100)->change();
            $table->string('venue_province', 100)->change();
            $table->string('venue_maps', 1000)->nullable()->change();
            $table->unsignedInteger('guest_count')->change();
            $table->decimal('total_price', 15, 2)->unsigned()->nullable()->change();
            $table->decimal('paid_amount', 15, 2)->unsigned()->default(0)->change();
            $table->string('payment_status', 30)->default('unpaid')->change();
        });

        Schema::table('carts', function (Blueprint $table): void {
            $table->string('type', 30)->nullable()->change();
        });

        Schema::table('categories', function (Blueprint $table): void {
            $table->string('name', 100)->change();
        });

        Schema::table('clients', function (Blueprint $table): void {
            $table->string('groom_phone', 30)->nullable()->change();
            $table->string('bride_phone', 30)->nullable()->change();
            $table->unique('users_id', 'clients_users_id_unique');
        });

        Schema::table('event_members', function (Blueprint $table): void {
            $table->string('role', 100)->nullable()->change();
            $table->decimal('actual_hours', 5, 2)->unsigned()->default(0)->change();
            $table->decimal('allowance', 15, 2)->unsigned()->default(0)->change();
            $table->decimal('total_fee', 15, 2)->unsigned()->default(0)->change();
        });

        Schema::table('events', function (Blueprint $table): void {
            $table->string('event_type', 100)->nullable()->change();
            $table->unsignedInteger('guest_count')->nullable()->change();
            $table->string('status', 30)->default('scheduled')->change();
        });

        Schema::table('inspiration_photos', function (Blueprint $table): void {
            $table->unsignedSmallInteger('sort_order')->default(0)->change();
        });

        Schema::table('inspirations', function (Blueprint $table): void {
            $table->string('theme', 100)->change();
            $table->string('city', 100)->nullable()->change();
            $table->string('status', 30)->default('pending')->change();
        });
        DB::statement('ALTER TABLE `inspirations` ADD CONSTRAINT `inspirations_rating_check` CHECK (`rating` IS NULL OR (`rating` >= 1 AND `rating` <= 5))');

        Schema::table('member_divisions', function (Blueprint $table): void {
            $table->string('name', 100)->change();
        });

        Schema::table('member_positions', function (Blueprint $table): void {
            $table->string('name', 100)->change();
        });

        Schema::table('member_specializations', function (Blueprint $table): void {
            $table->string('name', 100)->change();
        });

        Schema::table('members', function (Blueprint $table): void {
            $table->string('member_code', 20)->change();
            $table->string('call_sign', 100)->nullable()->change();
            $table->string('phone', 30)->nullable()->change();
            $table->string('division', 100)->nullable()->change();
            $table->string('position', 100)->nullable()->change();
            $table->string('specialization', 100)->nullable()->change();
            $table->string('ht_code', 50)->nullable()->change();
            $table->string('emergency_phone', 30)->nullable()->change();
            $table->decimal('daily_fee', 15, 2)->unsigned()->nullable()->change();
            $table->unique('user_id', 'members_user_id_unique');
        });

        Schema::table('organizer_events', function (Blueprint $table): void {
            $table->string('event_type', 60)->change();
            $table->string('priority', 20)->default('medium')->change();
            $table->string('status', 30)->default('scheduled')->change();
        });

        Schema::table('packages', function (Blueprint $table): void {
            $table->decimal('duration', 5, 2)->unsigned()->nullable()->change();
            $table->string('event_period', 50)->nullable()->change();
        });

        Schema::table('payment_events', function (Blueprint $table): void {
            $table->string('midtrans_order_id', 64)->nullable()->change();
            $table->decimal('amount', 15, 2)->unsigned()->nullable()->change();
            $table->string('status_from', 30)->nullable()->change();
            $table->string('status_to', 30)->nullable()->change();
            $table->string('transaction_status_from', 40)->nullable()->change();
            $table->string('transaction_status_to', 40)->nullable()->change();
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->string('type', 30)->change();
            $table->decimal('amount', 15, 2)->unsigned()->change();
            $table->string('method', 30)->default('bank_transfer')->change();
            $table->string('bank_info', 150)->nullable()->change();
            $table->string('status', 30)->default('pending')->change();
            $table->string('midtrans_order_id', 64)->nullable()->change();
            $table->string('transaction_status', 40)->nullable()->change();
        });

        Schema::table('schedules', function (Blueprint $table): void {
            $table->decimal('price', 15, 2)->unsigned()->nullable()->change();
            $table->decimal('agreed_fee', 15, 2)->unsigned()->nullable()->change();
            $table->decimal('paid_amount', 15, 2)->unsigned()->default(0)->change();
        });

        Schema::table('vendor_photos', function (Blueprint $table): void {
            $table->unsignedSmallInteger('sort_order')->default(0)->change();
        });

        Schema::table('vendors', function (Blueprint $table): void {
            $table->decimal('price', 15, 2)->unsigned()->default(0)->change();
            $table->string('phone', 30)->change();
            $table->string('city', 100)->nullable()->change();
            $table->string('instagram', 100)->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE `articles` DROP CHECK `articles_rating_check`');
        Schema::table('articles', function (Blueprint $table): void {
            $table->string('category', 255)->default('Artikel')->change();
            $table->string('author', 255)->nullable()->change();
        });

        Schema::table('bookings', function (Blueprint $table): void {
            $table->string('invoice_number', 255)->nullable()->change();
            $table->string('venue_city', 255)->change();
            $table->string('venue_province', 255)->change();
            $table->string('venue_maps', 255)->nullable()->change();
            $table->integer('guest_count')->change();
            $table->decimal('total_price', 15, 2)->nullable()->change();
            $table->decimal('paid_amount', 15, 2)->default(0)->change();
            $table->string('payment_status', 255)->default('unpaid')->change();
        });

        Schema::table('carts', function (Blueprint $table): void {
            $table->string('type', 255)->nullable()->change();
        });

        Schema::table('categories', function (Blueprint $table): void {
            $table->string('name', 255)->change();
        });

        Schema::table('clients', function (Blueprint $table): void {
            $table->dropUnique('clients_users_id_unique');
            $table->string('groom_phone', 255)->nullable()->change();
            $table->string('bride_phone', 255)->nullable()->change();
        });

        Schema::table('event_members', function (Blueprint $table): void {
            $table->string('role', 255)->nullable()->change();
            $table->decimal('actual_hours', 5, 2)->default(0)->change();
            $table->decimal('allowance', 15, 2)->default(0)->change();
            $table->decimal('total_fee', 15, 2)->default(0)->change();
        });

        Schema::table('events', function (Blueprint $table): void {
            $table->string('event_type', 255)->nullable()->change();
            $table->integer('guest_count')->nullable()->change();
            $table->string('status', 255)->default('scheduled')->change();
        });

        Schema::table('inspiration_photos', function (Blueprint $table): void {
            $table->unsignedInteger('sort_order')->default(0)->change();
        });

        DB::statement('ALTER TABLE `inspirations` DROP CHECK `inspirations_rating_check`');
        Schema::table('inspirations', function (Blueprint $table): void {
            $table->string('theme', 255)->change();
            $table->string('city', 255)->nullable()->change();
            $table->string('status', 255)->default('pending')->change();
        });

        Schema::table('member_divisions', function (Blueprint $table): void {
            $table->string('name', 255)->change();
        });

        Schema::table('member_positions', function (Blueprint $table): void {
            $table->string('name', 255)->change();
        });

        Schema::table('member_specializations', function (Blueprint $table): void {
            $table->string('name', 255)->change();
        });

        Schema::table('members', function (Blueprint $table): void {
            $table->dropUnique('members_user_id_unique');
            $table->string('member_code', 255)->change();
            $table->string('call_sign', 255)->nullable()->change();
            $table->string('phone', 255)->nullable()->change();
            $table->string('division', 255)->nullable()->change();
            $table->string('position', 255)->nullable()->change();
            $table->string('specialization', 255)->nullable()->change();
            $table->string('ht_code', 255)->nullable()->change();
            $table->string('emergency_phone', 255)->nullable()->change();
            $table->decimal('daily_fee', 15, 2)->nullable()->change();
        });

        Schema::table('organizer_events', function (Blueprint $table): void {
            $table->string('event_type', 255)->change();
            $table->string('priority', 255)->default('medium')->change();
            $table->string('status', 255)->default('scheduled')->change();
        });

        Schema::table('packages', function (Blueprint $table): void {
            $table->decimal('duration', 8, 2)->nullable()->change();
            $table->string('event_period', 255)->nullable()->change();
        });

        Schema::table('payment_events', function (Blueprint $table): void {
            $table->string('midtrans_order_id', 255)->nullable()->change();
            $table->decimal('amount', 15, 2)->nullable()->change();
            $table->string('status_from', 255)->nullable()->change();
            $table->string('status_to', 255)->nullable()->change();
            $table->string('transaction_status_from', 255)->nullable()->change();
            $table->string('transaction_status_to', 255)->nullable()->change();
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->string('type', 255)->change();
            $table->decimal('amount', 15, 2)->change();
            $table->string('method', 255)->default('bank_transfer')->change();
            $table->string('bank_info', 255)->nullable()->change();
            $table->string('status', 255)->default('pending')->change();
            $table->string('midtrans_order_id', 255)->nullable()->change();
            $table->string('transaction_status', 255)->nullable()->change();
        });

        Schema::table('schedules', function (Blueprint $table): void {
            $table->decimal('price', 15, 2)->nullable()->change();
            $table->decimal('agreed_fee', 15, 2)->nullable()->change();
            $table->decimal('paid_amount', 15, 2)->default(0)->change();
        });

        Schema::table('vendor_photos', function (Blueprint $table): void {
            $table->unsignedInteger('sort_order')->default(0)->change();
        });

        Schema::table('vendors', function (Blueprint $table): void {
            $table->decimal('price', 15, 2)->default(0)->change();
            $table->string('phone', 255)->change();
            $table->string('city', 255)->nullable()->change();
            $table->string('instagram', 255)->nullable()->change();
        });
    }
};
