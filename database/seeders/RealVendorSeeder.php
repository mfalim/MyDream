<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorPhoto;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Seeder idempotent untuk Vendor Rekanan MyDream (maks. 5 per kategori).
 *
 * Fitur:
 *   - Otomatis membuat / menyinkronkan akun User (role=vendor, status=approved) + relasi vendors.user_id.
 *   - Otomatis menyalin foto dari `public/images/vendor/` (yang ter-track Git) ke
 *     `storage/app/public/vendors/{slug}/` agar 100% kompatibel dengan asset('storage/...') di Web & Mobile.
 *   - Aman dijalankan berulang kali (updateOrCreate by slug, tanpa menduplikasi data).
 *
 * Cara jalankan:
 *   php artisan db:seed --class=RealVendorSeeder
 *   php artisan db:seed --class=RealVendorSeeder --force   (di VPS produksi)
 */
class RealVendorSeeder extends Seeder
{
    public function run(): void
    {
        $categories = Category::query()->pluck('id', 'name');

        $entId = $categories['Entertainment & Sound']
            ?? Category::firstOrCreate(['name' => 'Entertainment & Sound'])->id;
        $fotoId = $categories['Fotografi & Videografi']
            ?? Category::firstOrCreate(['name' => 'Fotografi & Videografi'])->id;
        $muaId = $categories['Makeup & Hair']
            ?? Category::firstOrCreate(['name' => 'Makeup & Hair'])->id;

        $vendors = [
            // ── ENTERTAINMENT & SOUND (5) ─────────────────────────────────────
            [
                'slug' => 'fidi-rri',
                'name' => 'Fidi RRI MC & Entertainment',
                'category_id' => $entId,
                'price' => 3500000,
                'instagram' => '@fidi.rri',
                'description' => 'Master of Ceremony profesional berpengalaman untuk akad, resepsi formal, hingga intimate wedding di Jember dan sekitarnya. Portofolio: @fidi.rri.',
                'source_photos' => ['fidi_rri.png', 'fidi_rri2.png'],
            ],
            [
                'slug' => 'upcoustic-official',
                'name' => 'Upcoustic Official',
                'category_id' => $entId,
                'price' => 5500000,
                'instagram' => '@upcoustic_official',
                'description' => 'Grup musik akustik wedding dengan aransemen hangat, romantis, dan interaktif untuk resepsi indoor maupun garden party. Portofolio: @upcoustic_official.',
                'source_photos' => ['upcoustic_official.png', 'upcoustic_official2.png', 'upcoustic_official3.png'],
            ],
            [
                'slug' => 'malik-entertainment',
                'name' => 'Malik Entertainment',
                'category_id' => $entId,
                'price' => 6500000,
                'instagram' => '@malikentertainment',
                'description' => 'Layanan hiburan pernikahan lengkap meliputi live band, MC, dan tata musik resepsi yang rapi mengikuti rundown acara. Portofolio: @malikentertainment.',
                'source_photos' => ['malik.png', 'malik2.png', 'malik3.png'],
            ],
            [
                'slug' => 'cassablanca-sound',
                'name' => 'Cassablanca Sound System',
                'category_id' => $entId,
                'price' => 6000000,
                'instagram' => '@cassablanca.sound',
                'description' => 'Penyedia sound system profesional, mixer digital, dan kru audio berpengalaman untuk kejernihan suara akad dan hiburan resepsi. Portofolio: @cassablanca.sound.',
                'source_photos' => ['cassablanca.png', 'cassablanca2.png', 'cassablanca3.png'],
            ],
            [
                'slug' => 'harmony-band-jember',
                'name' => 'Harmony Band Jember',
                'category_id' => $entId,
                'price' => 5500000,
                'instagram' => '@harmonybandjember',
                'description' => 'Wedding band asal Jember dengan repertoar pop, jazz, dan tembang kenangan yang menghidupkan suasana resepsi. Portofolio: @harmonybandjember.',
            ],

            // ── FOTOGRAFI & VIDEOGRAFI (4 — maks. 5) ──────────────────────────
            [
                'slug' => 'nanangsupriyadi-photography',
                'name' => 'Nanang Supriyadi Photography',
                'category_id' => $fotoId,
                'price' => 7500000,
                'instagram' => '@nanangsupriyadi_photography',
                'description' => 'Dokumentasi foto pernikahan dengan gaya candid natural dan editorial yang mengabadikan setiap detail momen sakral. Portofolio: @nanangsupriyadi_photography.',
            ],
            [
                'slug' => 'merekammemori-id',
                'name' => 'Merekam Memori ID',
                'category_id' => $fotoId,
                'price' => 8500000,
                'instagram' => '@merekammemori.id',
                'description' => 'Tim foto dan sinematografi wedding yang merangkai kisah pernikahan menjadi dokumentasi visual hangat dan timeless. Portofolio: @merekammemori.id.',
            ],
            [
                'slug' => 'curahmanis-photobooth',
                'name' => 'Curahmanis Photobooth',
                'category_id' => $fotoId,
                'price' => 3500000,
                'instagram' => '@curahmanis.photobooth',
                'description' => 'Layanan photobooth pernikahan cetak instan dengan desain frame custom dan properti seru sebagai suvenir tamu. Portofolio: @curahmanis.photobooth.',
            ],
            [
                'slug' => 'juta-jiwa',
                'name' => 'Juta Jiwa Visual',
                'category_id' => $fotoId,
                'price' => 8000000,
                'instagram' => '@juta.jiwa',
                'description' => 'Dokumentasi foto dan video pernikahan bernuansa storytelling emosional untuk prewedding, akad, dan resepsi. Portofolio: @juta.jiwa.',
            ],

            // ── MAKEUP & HAIR (1 — maks. 5) ───────────────────────────────────
            [
                'slug' => 'reremuajember',
                'name' => 'Rere MUA Jember',
                'category_id' => $muaId,
                'price' => 6500000,
                'instagram' => '@reremuajember',
                'description' => 'Makeup Artist pengantin Jember spesialis riasan flawless, tahan lama, serta penataan hijab/sanggul adat maupun modern. Portofolio: @reremuajember.',
            ],
        ];

        $defaultPassword = (string) env('SEED_VENDOR_PASSWORD', 'Vendor@12345');
        $syncedPhotos = 0;

        foreach ($vendors as $item) {
            $slug = $item['slug'] ?? Str::slug($item['name']);
            $username = Str::slug($slug, '_');
            $email = $item['email'] ?? "{$slug}@vendor.mydream.id";

            $user = User::query()
                ->where('username', $username)
                ->orWhere('email', $email)
                ->first();

            if (! $user) {
                $user = User::create([
                    'name' => $item['name'],
                    'username' => $username,
                    'email' => $email,
                    'role' => 'vendor',
                    'status' => 'approved',
                    'password' => $defaultPassword,
                ]);
            } else {
                $user->update([
                    'name' => $item['name'],
                    'username' => $user->username ?: $username,
                    'role' => 'vendor',
                    'status' => 'approved',
                ]);
            }

            $vendor = Vendor::updateOrCreate(
                ['slug' => $slug],
                [
                    'user_id' => $user->id,
                    'name' => $item['name'],
                    'category_id' => $item['category_id'],
                    'price' => $item['price'],
                    'phone' => $item['phone'] ?? '081200000000',
                    'city' => $item['city'] ?? 'Jember',
                    'address' => $item['address'] ?? 'Jember, Jawa Timur',
                    'instagram' => $item['instagram'],
                    'description' => $item['description'],
                    'is_open' => true,
                ]
            );

            $syncedPhotos += $this->syncPhotos($vendor, $slug, $item['source_photos'] ?? []);
        }

        $this->command?->info('RealVendorSeeder selesai: ' . count($vendors) . " akun & vendor disinkronkan, {$syncedPhotos} foto terpasang.");
    }

    /**
     * Menyalin foto dari `public/images/vendor/` (jika ada) ke `storage/app/public/vendors/{slug}/`
     * lalu mendaftarkannya ke tabel `vendor_photos` tanpa duplikasi.
     */
    private function syncPhotos(Vendor $vendor, string $slug, array $sourceFiles): int
    {
        $publicRoot = storage_path('app/public');
        $targetDir = "{$publicRoot}/vendors/{$slug}";
        $relativePaths = [];

        // 1. Prioritas: salin file yang sudah ditentukan dari public/images/vendor/
        foreach ($sourceFiles as $filename) {
            $src = public_path('images/vendor/' . ltrim($filename, '/'));
            if (! File::isFile($src)) {
                continue;
            }

            File::ensureDirectoryExists($targetDir);
            $dest = "{$targetDir}/" . basename($filename);
            if (! File::isFile($dest) || md5_file($src) !== md5_file($dest)) {
                File::copy($src, $dest);
            }

            $relativePaths[] = "vendors/{$slug}/" . basename($filename);
        }

        // 2. Fallback: scan storage/app/public/vendors/{slug}/ jika sudah diisi manual
        if (empty($relativePaths) && File::isDirectory($targetDir)) {
            $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
            $files = collect(File::files($targetDir))
                ->filter(fn ($f) => in_array(strtolower($f->getExtension()), $allowedExt, true))
                ->sortBy(fn ($f) => $f->getFilename(), SORT_NATURAL | SORT_FLAG_CASE);

            foreach ($files as $file) {
                $relativePaths[] = "vendors/{$slug}/" . $file->getFilename();
            }
        }

        if (empty($relativePaths)) {
            return 0;
        }

        foreach ($relativePaths as $index => $path) {
            VendorPhoto::updateOrCreate(
                ['vendor_id' => $vendor->id, 'photo' => $path],
                [
                    'is_cover' => $index === 0,
                    'sort_order' => $index,
                ]
            );
        }

        return count($relativePaths);
    }
}
