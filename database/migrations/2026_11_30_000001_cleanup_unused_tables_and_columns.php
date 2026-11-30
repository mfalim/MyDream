<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Hapus tabel prototipe vendor lama (layanan) yang tidak memiliki model, controller, maupun route.
        Schema::dropIfExists('layanan');

        // 2. Hapus tabel bawaan framework yang menganggur (reset password memakai OTP via Cache, antrean tidak memakai batch).
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('job_batches');

        // 3. Rapikan tabel pivot package_vendor (kolom status statis & timestamps tidak pernah dipakai).
        if (Schema::hasTable('package_vendor')) {
            Schema::table('package_vendor', function (Blueprint $table) {
                $cols = array_values(array_filter(
                    ['status', 'created_at', 'updated_at'],
                    fn (string $col) => Schema::hasColumn('package_vendor', $col)
                ));
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }

        // 4. Hapus kolom write-only consented_at pada inspirations (duplikat waktu submitted_at).
        if (Schema::hasTable('inspirations') && Schema::hasColumn('inspirations', 'consented_at')) {
            Schema::table('inspirations', function (Blueprint $table) {
                $table->dropColumn('consented_at');
            });
        }

        // 5. Hapus timestamps yang tidak digunakan pada tabel referensi dropdown member (konsisten dengan categories).
        foreach (['member_divisions', 'member_positions', 'member_specializations'] as $lookupTable) {
            if (Schema::hasTable($lookupTable)) {
                Schema::table($lookupTable, function (Blueprint $table) use ($lookupTable) {
                    $cols = array_values(array_filter(
                        ['created_at', 'updated_at'],
                        fn (string $col) => Schema::hasColumn($lookupTable, $col)
                    ));
                    if ($cols !== []) {
                        $table->dropColumn($cols);
                    }
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['member_divisions', 'member_positions', 'member_specializations'] as $lookupTable) {
            if (Schema::hasTable($lookupTable) && ! Schema::hasColumn($lookupTable, 'created_at')) {
                Schema::table($lookupTable, function (Blueprint $table) {
                    $table->timestamps();
                });
            }
        }

        if (Schema::hasTable('inspirations') && ! Schema::hasColumn('inspirations', 'consented_at')) {
            Schema::table('inspirations', function (Blueprint $table) {
                $table->timestamp('consented_at')->nullable()->after('admin_note');
            });
        }

        if (Schema::hasTable('package_vendor')) {
            Schema::table('package_vendor', function (Blueprint $table) {
                if (! Schema::hasColumn('package_vendor', 'status')) {
                    $table->string('status')->default('active')->after('vendor_id');
                }
                if (! Schema::hasColumn('package_vendor', 'created_at')) {
                    $table->timestamps();
                }
            });
        }

        if (! Schema::hasTable('job_batches')) {
            Schema::create('job_batches', function (Blueprint $table) {
                $table->string('id')->primary();
                $table->string('name');
                $table->integer('total_jobs');
                $table->integer('pending_jobs');
                $table->integer('failed_jobs');
                $table->longText('failed_job_ids');
                $table->mediumText('options')->nullable();
                $table->integer('cancelled_at')->nullable();
                $table->integer('created_at');
                $table->integer('finished_at')->nullable();
            });
        }

        if (! Schema::hasTable('password_reset_tokens')) {
            Schema::create('password_reset_tokens', function (Blueprint $table) {
                $table->string('email')->primary();
                $table->string('token');
                $table->timestamp('created_at')->nullable();
            });
        }

        if (! Schema::hasTable('layanan')) {
            Schema::create('layanan', function (Blueprint $table) {
                $table->id();
                $table->string('nama_layanan');
                $table->string('kategori');
                $table->decimal('harga', 15, 2);
                $table->string('dimensi_panggung')->nullable();
                $table->string('daya_listrik_rigging')->nullable();
                $table->string('alokasi_kru')->nullable();
                $table->string('durasi_loading_teardown')->nullable();
                $table->text('deskripsi')->nullable();
                $table->string('grand_entrance_gate')->nullable();
                $table->string('meja_akad')->nullable();
                $table->string('aisle_carpet')->nullable();
                $table->string('photo_booth')->nullable();
                $table->string('foto_utama')->nullable();
                $table->string('gallery_1')->nullable();
                $table->string('gallery_2')->nullable();
                $table->string('gallery_3')->nullable();
                $table->string('gallery_4')->nullable();
                $table->enum('status', ['Draft Vendor', 'Aktif', 'Selesai', 'Nonaktif'])->default('Draft Vendor');
                $table->timestamps();
            });
        }
    }
};
