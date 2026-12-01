# Handoff Konteks Project MyDream (Web Laravel + Mobile Flutter)

> **Tanggal Handoff:** 1 Desember 2026  
> **Branch Aktif:** `alif` (di `MyDream` maupun `Mobile_MyDream`)  
> **Commit Terakhir:**  
> - `MyDream`: `8d94c47` (*handoff project, mau pindah device:p*)  
> - `Mobile_MyDream`: `97f23f5` (*menghapus harga vendor pada view client, memperbaiki format url image kategori vendor*)  
> **Cara Melanjutkan di Komputer Baru:** Buka project ini di Antigravity lalu mulai chat dengan: *"Baca `docs/HANDOFF.md` untuk melanjutkan konteks pekerjaan sebelumnya."*

---

## 1. Aturan Penting & Batasan Lingkungan
- **JANGAN PERNAH menjalankan `php artisan test`** pada repo `MyDream` jika masih terhubung langsung ke database MySQL `wedding_organizer` produksi/live tanpa isolasi database testing.
- **PHP Version:** Composer membutuhkan **PHP `>= 8.4.1`** (di mesin sebelumnya memakai `/home/alief/.config/herd-lite/bin/php`). Pastikan di komputer baru `php -v` minimal `8.4.1` saat menjalankan `artisan`.
- **Bahasa Komunikasi:** Bahasa Indonesia yang ringkas, faktual, dan langsung to the point.
- **Aturan Bisnis Inti Sistem MyDream:**
  - **4 Role Pengguna** (`users.role`): `user` (Client/Calon Pengantin), `admin`, `vendor`, dan `member` (Kru/Tim Event).
  - **Harga Vendor Satuan Disembunyikan dari Client**: baik di Web maupun Mobile, client hanya boleh melihat **harga paket** atau **total Custom Order setelah memilih minimal 2 vendor** (`kMinCustomVendors = 2`, sesuai `User/CheckoutController.php`).
  - **Tidak ada fitur pengajuan vendor di luar rekanan** (sudah dihapus dari dashboard client).

---

## 2. Perubahan yang Sudah Selesai di `MyDream` (Laravel Web & API)

### A. Pembersihan Database & Model (Aman, Tanpa Merusak Sistem)
- Migrasi: `database/migrations/2026_11_30_000001_cleanup_unused_tables_and_columns.php` (jumlah tabel turun dari `36` → `33`):
  - Menghapus tabel tidak terpakai: `layanan`, `password_reset_tokens`, `job_batches`.
  - Menghapus kolom mati: `package_vendor.{status, created_at, updated_at}`, `inspirations.consented_at`, serta `timestamps` pada `member_divisions`, `member_positions`, `member_specializations`.
- Model & controller yang disesuaikan: `Package`, `Vendor`, `Booking`, `Inspiration`, `MemberDivision`, `MemberPosition`, `MemberSpecialization`, `Admin/PackageController`, `Api/Admin/PackageController`, `User/InspirationController`.
- View mati dihapus: `resources/views/vendor/katalog.blade.php` & relasi mati `Package::orderItems()`.

### B. Admin — Anggota Tim (Member Baru Langsung Tampil)
- `app/Http/Controllers/Admin/MemberController.php`: menghapus filter `whereNotNull('call_sign')` agar akun member yang baru ditambahkan admin langsung tampil meski member belum login/melengkapi profil; pencarian kini juga mendukung email `users`.
- `resources/views/admin/members/index.blade.php` & `show.blade.php`: fallback nama ke `users.name`/`users.email` (tanpa redundansi data) + label **"Belum mendaftar"** hingga `call_sign` diisi oleh member.

### C. Konsistensi Bahasa Indonesia untuk Label Status
- Helper baru: `app/Support/Label.php` (terjemahan tampilan untuk status pembayaran/booking/event/jadwal seperti `initiated` → `Diproses`, `verified` → `Terverifikasi`, `rejected` → `Ditolak`, status absensi kru, dan `event_type`). Nilai di database tidak diubah.
- Dipakai di 15 view Blade (`admin/payments/index`, `admin/payroll/index`, `admin/tracking/{index,show}`, `admin/event/{event_detail,event_days,event_edit,event_form,event_day_form}`, `admin/organizer_event/{index,detail}`, `admin/members/index`, `user/{dashboard,event,riwayat/show,rundown/event-detail,vendor-confirmation}`, `member/dashboard`).

### D. Dashboard Client — Hapus Pengajuan Vendor di Luar Rekanan
- `resources/views/user/explore/index.blade.php`: menghapus kartu formulir *"Punya vendor langganan sendiri di luar rekanan WO PROJECT?"* beserta tombol switcher *"Daftarkan Custom Vendor"*.

---

## 3. Perubahan yang Sudah Selesai di `Mobile_MyDream` (Flutter)

### A. Sembunyikan Harga Vendor Satuan & Samakan Minimal Custom Vendor = 2
- `lib/features/vendors/presentation/widgets/featured_vendor_card.dart`: hapus harga/diskon/pricelist di kartu vendor, tombol jadi *"Lihat Detail"*.
- `lib/features/vendors/presentation/widgets/vendor_price_card.dart` & `vendor_detail_page.dart`: hapus harga vendor, badge hemat %, dan harga di `BookingBar` (`totalPrice` opsional di `lib/core/widgets/booking_bar.dart`).
- `lib/features/home/presentation/widgets/curated_vendors_section.dart` & `lib/features/home/data/home_composer.dart`: hapus *"Mulai dari Rp..."*, badge *"Hemat"*, dan harga coret dari penjumlahan vendor satuan.
- `lib/features/packages/presentation/widgets/package_vendor_tile.dart` & `package_detail_page.dart`: hapus *"Nilai Rp..."* per vendor dan *"Beli terpisah / Hemat"*, hanya tampilkan **Harga Paket**.
- `lib/features/cart/presentation/providers/cart_provider.dart`, `cart_page.dart`, `custom_order_section.dart`, `cart_checkout_bar.dart`: ubah `kMinCustomVendors = 2`, hapus harga per item vendor, dan sembunyikan ringkasan/total jika vendor < 2.

### B. Perbaikan Foto Kategori Vendor
- `lib/features/vendors/domain/entities/vendor_entities.dart`: tambah `VendorCategory.imageUrl`.
- `lib/features/vendors/data/datasources/vendors_remote_datasource.dart`: baca `json['image_url'] ?? json['image']`.
- `lib/features/vendors/presentation/widgets/category_grid.dart`: ganti `ImagePlaceholder` menjadi `AppImage(url: category.imageUrl, icon: category.icon)`.

> **Catatan Verifikasi Mobile:** Di mesin sebelumnya Flutter SDK tidak terpasang sehingga belum dijalankan `flutter analyze` / test build. Jalankan `flutter analyze` dan tes di emulator/HP pada komputer baru.

---

## 4. Dokumentasi, Diagram & Laporan yang Sudah Dibuat

- **Google Docs Laporan Non-Functional Testing:**  
  `https://docs.google.com/document/d/1W2bzgn_5pK6saw9x8EqBP7MUghYRUsqeCMNFB8ZB2L8/edit?tab=t.0`  
  *(Performance Testing 5 profil k6 + Security Testing + 7 gambar dokumentasi k6 & OWASP ZAP sudah diperbarui; Usability Testing tidak diubah sama sekali.)*
- **Flowchart 4 Role Terpadu (Draw.io):**  
  `docs/flowchart-mydream.drawio` (4 swimlane: Client, Admin, Vendor, Member dalam 1 alur `Start` → `End`).
- **ERD Notasi Chen Pohon Berakar (Draw.io):**  
  `docs/erd-mydream.drawio` (2 tab: *ERD Lengkap 23 Entitas* & *ERD Inti 13 Entitas 0 Perpotongan*, sudah menampilkan PK, FK putus-putus, dan kardinalitas **Notasi Min-Max**).
- **Gambar PNG ERD Siap Google Docs (Terbaca Jelas di A4):**
  - Folder `docs/erd-images-docs/`:
    - `erd-0-overview-23-entitas.png` (Peta utuh 23 entitas tanpa elips atribut)
    - `erd-1-modul-autentikasi-kru.png`
    - `erd-2-modul-katalog-keranjang.png`
    - `erd-3-modul-booking-pembayaran.png`
    - `erd-4-modul-operasional-acara.png`
    - `erd-5-modul-konten-publikasi.png`
  - Folder `docs/erd-images/`: versi utuh & potongan atas/bawah dari Draw.io XML.

---

## 5. Catatan / Tindak Lanjut Opsional di Komputer Baru
1. **Flutter Verification**: jalankan `flutter analyze` & uji tampilan daftar/detail vendor, kategori vendor, dan custom order di `Mobile_MyDream`.
2. **Keamanan API `/vendors` (Opsional)**: saat ini API `/api/vendors` masih mengirim field `price` di JSON (tidak tampil di UI, tapi bisa diinspeksi lewat network). Jika ingin dihapus total untuk role client, perhitungan total Custom Order di mobile perlu dialihkan ke endpoint backend.
3. **Kardinalitas Min-Max ERD (Opsional)**: ada 6 relasi yang secara logika controller bersifat wajib `(1,1)` / `(1,N)` walau di skema MySQL `nullable` (`EVENTS ↔ SCHEDULES`, `BOOKINGS ↔ EVENTS`, `CATEGORIES ↔ VENDORS`, `USERS ↔ VENDORS`, `USERS ↔ MEMBERS`, `MEMBER_DIVISIONS/POSITIONS ↔ MEMBERS`). Di `docs/erd-images-docs/` dan `erd-mydream.drawio(1).xml` sebagian/seluruhnya sudah diselaraskan — cek ulang bila ada penyesuaian dari dosen.
