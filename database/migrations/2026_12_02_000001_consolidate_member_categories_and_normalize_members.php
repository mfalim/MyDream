<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const LEGACY_DIVISION_LABELS = [
        'show-management' => 'Show & Stage Management',
        'client-hospitality' => 'Client & VIP Hospitality',
        'av-lighting' => 'AV, Lighting & Multimedia',
        'logistik-protokoler' => 'Logistik & Protokoler',
    ];

    public function up(): void
    {
        // 1. Buat 1 tabel master terpadu dengan kolom grouping `type`
        Schema::create('member_categories', function (Blueprint $table): void {
            $table->id();
            $table->enum('type', ['division', 'position', 'specialization']);
            $table->string('name', 100);

            $table->unique(['type', 'name'], 'member_categories_type_name_unique');
        });

        // 2. Migrasikan isi 3 tabel lama ke `member_categories`
        $insertCategory = function (string $type, ?string $rawName): ?int {
            $name = trim((string) $rawName);
            if ($name === '') {
                return null;
            }

            if ($type === 'division') {
                $slugKey = strtolower($name);
                $name = self::LEGACY_DIVISION_LABELS[$slugKey] ?? $name;
            }

            $existingId = DB::table('member_categories')
                ->where('type', $type)
                ->whereRaw('LOWER(name) = ?', [strtolower($name)])
                ->value('id');

            if ($existingId) {
                return (int) $existingId;
            }

            return (int) DB::table('member_categories')->insertGetId([
                'type' => $type,
                'name' => $name,
            ]);
        };

        $legacyMap = [
            'division' => 'member_divisions',
            'position' => 'member_positions',
            'specialization' => 'member_specializations',
        ];

        foreach ($legacyMap as $type => $legacyTable) {
            if (Schema::hasTable($legacyTable)) {
                foreach (DB::table($legacyTable)->orderBy('id')->pluck('name') as $name) {
                    $insertCategory($type, $name);
                }
            }
        }

        // Pastikan divisi standar tersedia meskipun tabel lama kosong
        foreach (self::LEGACY_DIVISION_LABELS as $label) {
            $insertCategory('division', $label);
        }

        // 3. Tambahkan kolom FK pada `members` (menggantikan kolom teks redundan)
        Schema::table('members', function (Blueprint $table): void {
            $table->foreignId('division_id')
                ->nullable()
                ->after('domicile')
                ->constrained('member_categories')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->foreignId('position_id')
                ->nullable()
                ->after('division_id')
                ->constrained('member_categories')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->foreignId('specialization_id')
                ->nullable()
                ->after('position_id')
                ->constrained('member_categories')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
        });

        // 4. Konversi nilai teks lama pada `members` menjadi ID relasi ke `member_categories`
        $members = DB::table('members')
            ->select(['id', 'division', 'position', 'specialization'])
            ->get();

        foreach ($members as $member) {
            DB::table('members')
                ->where('id', $member->id)
                ->update([
                    'division_id' => $insertCategory('division', $member->division),
                    'position_id' => $insertCategory('position', $member->position),
                    'specialization_id' => $insertCategory('specialization', $member->specialization),
                ]);
        }

        // 5. Hapus kolom teks redundan pada `members` dan hapus ke-3 tabel lama
        Schema::table('members', function (Blueprint $table): void {
            $table->dropColumn(['division', 'position', 'specialization']);
        });

        Schema::dropIfExists('member_divisions');
        Schema::dropIfExists('member_positions');
        Schema::dropIfExists('member_specializations');
    }

    public function down(): void
    {
        Schema::create('member_divisions', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100)->unique();
        });

        Schema::create('member_positions', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100)->unique();
        });

        Schema::create('member_specializations', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100)->unique();
        });

        $categories = DB::table('member_categories')->orderBy('id')->get();
        $idToName = [];
        foreach ($categories as $cat) {
            $idToName[$cat->id] = $cat->name;
            $targetTable = match ($cat->type) {
                'division' => 'member_divisions',
                'position' => 'member_positions',
                'specialization' => 'member_specializations',
                default => null,
            };
            if ($targetTable) {
                DB::table($targetTable)->insertOrIgnore(['name' => $cat->name]);
            }
        }

        Schema::table('members', function (Blueprint $table): void {
            $table->string('division', 100)->nullable()->after('domicile');
            $table->string('position', 100)->nullable()->after('division');
            $table->string('specialization', 100)->nullable()->after('position');
        });

        $members = DB::table('members')
            ->select(['id', 'division_id', 'position_id', 'specialization_id'])
            ->get();

        foreach ($members as $member) {
            DB::table('members')
                ->where('id', $member->id)
                ->update([
                    'division' => $member->division_id ? ($idToName[$member->division_id] ?? null) : null,
                    'position' => $member->position_id ? ($idToName[$member->position_id] ?? null) : null,
                    'specialization' => $member->specialization_id ? ($idToName[$member->specialization_id] ?? null) : null,
                ]);
        }

        Schema::table('members', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('division_id');
            $table->dropConstrainedForeignId('position_id');
            $table->dropConstrainedForeignId('specialization_id');
        });

        Schema::dropIfExists('member_categories');
    }
};
