<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Cart;
use App\Models\Client;
use App\Models\Event;
use App\Models\Package;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CheckoutController extends Controller
{
    public function index()
    {
        $cart = Cart::forCurrentUser();

        if (empty($cart['type'])) {
            return redirect()
                ->route('cart.index')
                ->with('error', 'Keranjang kosong. Pilih paket atau vendor terlebih dahulu.');
        }

        if ($cart['type'] === 'custom' && count($cart['vendor_ids']) < 2) {
            return redirect()
                ->route('cart.index')
                ->with('error', 'Minimal pilih 2 vendor untuk melanjutkan ke checkout.');
        }

        $package = null;
        $vendors = collect();
        $totalPrice = 0;
        $guestCount = null;
        $isCustomCatering = false;
        $maxGuests = null;

        if ($cart['type'] === 'package' && $cart['package_id']) {
            $package = Package::availableForBooking()->with('vendors.category')
                ->find($cart['package_id']);

            if (! $package) {
                return redirect()->route('cart.index')
                    ->with('error', 'Paket tidak tersedia karena ada vendor yang sedang menutup sesi.');
            }

            $vendors = $package->vendors;
            $totalPrice = $vendors->sum('price');
            $maxGuests = $package->guest_capacity ?: null;
        }

        if ($cart['type'] === 'custom' && ! empty($cart['vendor_ids'])) {
            $vendors = Vendor::with(['category', 'photos'])
                ->availableForBooking()
                ->whereIn('id', $cart['vendor_ids'])
                ->get();

            if ($vendors->count() !== count($cart['vendor_ids'])) {
                return redirect()->route('cart.index')
                    ->with('error', 'Ada vendor dalam keranjang yang sedang menutup sesi. Hapus vendor tersebut sebelum checkout.');
            }

            if ($vendors->count() < 2) {
                return redirect()
                    ->route('cart.index')
                    ->with('error', 'Minimal pilih 2 vendor untuk melanjutkan ke checkout.');
            }

            $cateringVendors = $vendors->filter(fn (Vendor $vendor) => $vendor->isCatering());
            $isCustomCatering = $cateringVendors->isNotEmpty();
            if ($isCustomCatering) {
                if ($cateringVendors->contains(fn (Vendor $vendor) => (int) $vendor->guest_capacity < 1)) {
                    return redirect()
                        ->route('cart.index')
                        ->with('error', 'Kapasitas vendor catering belum diatur. Hubungi admin sebelum checkout.');
                }

                $maxGuests = (int) $cateringVendors->min('guest_capacity');
            }

            $totalPrice = $vendors->sum(fn (Vendor $vendor) => $vendor->priceForGuests($guestCount));
        }

        $client = Client::where('users_id', Auth::id())->first();

        return view('site.checkout.index', [
            'cart' => $cart,
            'package' => $package,
            'vendors' => $vendors,
            'totalPrice' => $totalPrice,
            'client' => $client,
            'guestCount' => $guestCount,
            'maxGuests' => $maxGuests,
            'isCustomCatering' => $isCustomCatering,
        ]);
    }

    public function quote(Request $request)
    {
        $cart = Cart::forCurrentUser();
        if (($cart['type'] ?? null) !== 'custom' || empty($cart['vendor_ids'])) {
            return response()->json(['message' => 'Keranjang vendor custom tidak ditemukan.'], 422);
        }

        $vendors = Vendor::with('category')
            ->availableForBooking()
            ->whereIn('id', $cart['vendor_ids'])
            ->get();

        if ($vendors->count() !== count($cart['vendor_ids'])) {
            return response()->json(['message' => 'Ada vendor dalam keranjang yang sedang menutup sesi.'], 409);
        }

        if ($vendors->count() < 2) {
            return response()->json(['message' => 'Minimal pilih 2 vendor untuk melanjutkan.'], 422);
        }

        $cateringVendors = $vendors->filter(fn (Vendor $vendor) => $vendor->isCatering());
        if ($cateringVendors->isEmpty()) {
            return response()->json(['message' => 'Perhitungan jumlah tamu hanya tersedia untuk pesanan catering custom.'], 422);
        }

        if ($cateringVendors->contains(fn (Vendor $vendor) => (int) $vendor->guest_capacity < 1)) {
            return response()->json(['message' => 'Kapasitas vendor catering belum diatur. Hubungi admin sebelum checkout.'], 422);
        }

        $guestCapacity = (int) $cateringVendors->min('guest_capacity');
        $validated = $request->validate([
            'guest_count' => 'nullable|integer|min:1|max:' . $guestCapacity,
        ]);
        $guestCount = isset($validated['guest_count']) ? (int) $validated['guest_count'] : null;
        $totalPrice = $vendors->sum(fn (Vendor $vendor) => $vendor->priceForGuests($guestCount));
        $dpPercent = (int) config('mydream.dp_percent');

        return response()->json([
            'totalPrice' => $totalPrice,
            'dpAmount' => (int) ceil($totalPrice * $dpPercent / 100),
        ]);
    }

    public function store(Request $request)
    {
        $cart = Cart::forCurrentUser();
        if (empty($cart['type'])) {
            return redirect()
                ->route('cart.index')
                ->with('error', 'Keranjang kosong');
        }

        $package = null;
        $vendors = collect();
        $guestCapacity = 10000;

        if (($cart['type'] ?? null) === 'package' && ! empty($cart['package_id'])) {
            $package = Package::availableForBooking()->with('vendors.category')->find($cart['package_id']);
            if (! $package) {
                return redirect()
                    ->route('cart.index')
                    ->with('error', 'Paket tidak tersedia karena ada vendor yang sedang menutup sesi.');
            }

            $vendors = $package->vendors;
            $guestCapacity = $package->guest_capacity ?: $guestCapacity;
        } elseif (($cart['type'] ?? null) === 'custom' && ! empty($cart['vendor_ids'])) {
            $vendors = Vendor::with('category')
                ->availableForBooking()
                ->whereIn('id', $cart['vendor_ids'])
                ->get();

            if ($vendors->count() !== count($cart['vendor_ids'])) {
                return redirect()->route('cart.index')
                    ->with('error', 'Ada vendor dalam keranjang yang sedang menutup sesi. Hapus vendor tersebut sebelum checkout.');
            }

            if ($vendors->count() < 2) {
                return redirect()
                    ->route('cart.index')
                    ->with('error', 'Minimal pilih 2 vendor untuk melanjutkan.');
            }

            $cateringVendors = $vendors->filter(fn (Vendor $vendor) => $vendor->isCatering());
            if ($cateringVendors->isNotEmpty()) {
                if ($cateringVendors->contains(fn (Vendor $vendor) => (int) $vendor->guest_capacity < 1)) {
                    return redirect()
                        ->route('cart.index')
                        ->with('error', 'Kapasitas vendor catering belum diatur. Hubungi admin sebelum checkout.');
                }

                $guestCapacity = (int) $cateringVendors->min('guest_capacity');
            }
        } else {
            return redirect()
                ->route('cart.index')
                ->with('error', 'Keranjang tidak valid.');
        }

        $tomorrow = now()->addDay()->toDateString();
        $packageStart = ($cart['type'] === 'package' && $package?->availability_date)
            ? $package->availability_date->toDateString()
            : null;
        $minEventDate = ($packageStart && $packageStart > $tomorrow) ? $packageStart : $tomorrow;

        $validated = $request->validate([
            'venue_name' => 'required|string|max:255',
            'venue_address' => 'required|string|max:1000',
            'venue_city' => 'required|string|max:100',
            'venue_province' => 'required|string|in:Jawa Timur',
            'venue_maps' => 'nullable|string|max:1000',
            'guest_count' => 'required|integer|min:1|max:' . $guestCapacity,
            'event_date' => 'required|date|after_or_equal:' . $minEventDate,
            'notes' => 'nullable|string|max:1000',
        ], [
            'venue_name.required' => 'Nama venue wajib diisi',
            'venue_address.required' => 'Alamat venue wajib diisi',
            'venue_city.required' => 'Kota venue wajib diisi',
            'venue_province.required' => 'Provinsi venue wajib diisi',
            'venue_province.in' => 'Saat ini layanan hanya tersedia di Provinsi Jawa Timur',
            'guest_count.required' => 'Jumlah tamu wajib diisi',
            'guest_count.min' => 'Jumlah tamu minimal 1 orang',
            'guest_count.max' => 'Jumlah tamu tidak boleh melebihi kapasitas yang dipilih (:max orang)',
            'event_date.required' => 'Tanggal acara wajib diisi',
            'event_date.after_or_equal' => ($packageStart && $packageStart > $tomorrow)
                ? 'Paket ini baru mulai tersedia pada ' . \Carbon\Carbon::parse($packageStart)->translatedFormat('d F Y')
                : 'Tanggal acara harus setelah hari ini',
        ]);

        $packageId = null;
        $totalPrice = 0;

        if ($cart['type'] === 'package') {
            $packageId = $package->id;
            $totalPrice = $vendors->sum('price');
        }

        if ($cart['type'] === 'custom') {
            $guestCount = (int) $validated['guest_count'];
            $totalPrice = $vendors->sum(fn (Vendor $vendor) => $vendor->priceForGuests($guestCount));
        }

        $client = Client::where('users_id', Auth::id())->first();

        if (! $client) {
            return redirect()
                ->route('client.profile')
                ->with('error', 'Lengkapi data mempelai terlebih dahulu');
        }

        DB::beginTransaction();

        try {
            $booking = Booking::create([
                'client_id' => $client->id,
                'package_id' => $packageId,
                'venue_name' => $validated['venue_name'],
                'venue_address' => $validated['venue_address'],
                'venue_city' => $validated['venue_city'],
                'venue_province' => $validated['venue_province'],
                'venue_maps' => $validated['venue_maps'] ?? null,
                'guest_count' => $validated['guest_count'],
                'total_price' => $totalPrice,
                'notes' => $validated['notes'] ?? null,
                'status' => 'pending',
            ]);
            // Terbitkan invoice saat booking dibuat agar nomornya tersedia di riwayat.
            $booking->ensureInvoiceNumber();

            // Default acara 1 hari (end_date = event_date); multi-day diatur oleh Admin bila klien request.
            $endDate = \Carbon\Carbon::parse($validated['event_date'])->toDateString();

            $event = Event::create([
                'booking_id' => $booking->id,
                'package_id' => $packageId,
                'name' => 'Pernikahan ' . $client->groom_name . ' & ' . $client->bride_name,
                'event_type' => 'wedding',
                'event_date' => $validated['event_date'],
                'end_date' => $endDate,
                'guest_count' => $validated['guest_count'],
                'status' => 'scheduled',
            ]);

            if ($cart['type'] === 'package' && $packageId) {
                foreach ($vendors as $vendor) {
                    $event->schedules()->create([
                        'vendor_id' => $vendor->id,
                        'price' => $vendor->price,
                        'activity' => $vendor->name,
                        'start_time' => $validated['event_date'] . ' 09:00:00',
                        'end_time' => $validated['event_date'] . ' 17:00:00',
                        'status' => 'pending',
                        'paid_amount' => 0,
                        'payment_status' => 'unpaid',
                    ]);
                }
            }

            if ($cart['type'] === 'custom' && ! empty($cart['vendor_ids'])) {
                foreach ($vendors as $vendor) {
                    $vendorPrice = $vendor->priceForGuests($guestCount);

                    $event->schedules()->create([
                        'vendor_id' => $vendor->id,
                        'price' => $vendorPrice,
                        'activity' => $vendor->name,
                        'start_time' => $validated['event_date'] . ' 09:00:00',
                        'end_time' => $validated['event_date'] . ' 17:00:00',
                        'status' => 'pending',
                        'paid_amount' => 0,
                        'payment_status' => 'unpaid',
                    ]);
                }
            }

            $event->refresh();
            $schedules = $event->schedules;

            if ($schedules->isNotEmpty()) {
                $minStart = $schedules->min('start_time');
                $maxEnd = $schedules->max('end_time');
                $event->update([
                    'start_time' => $minStart ? \Carbon\Carbon::parse($minStart)->format('H:i:s') : null,
                    'end_time' => $maxEnd ? \Carbon\Carbon::parse($maxEnd)->format('H:i:s') : null,
                ]);
            }

            session()->put('booking_id', $booking->id);
            Cart::clearForCurrentUser();

            DB::commit();

            return redirect()
                ->route('payment.index', $booking->id)
                ->with('success', 'Booking berhasil dibuat. Silakan lakukan pembayaran.');
        } catch (\Throwable $e) {
            DB::rollBack();

            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }


}
