{{-- resources/views/user/explore/index.blade.php --}}
@extends('user.layouts.app')

@section('title', 'Eksplor & Tambah Vendor')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/wo-shared.css') }}">
    <link rel="stylesheet" href="{{ asset('css/explore-vendor.css') }}">
@endpush

@section('content')
    <main class="wo-page explore-vendor">

        <div class="ev-head">
            <div>
                <span class="wo-eyebrow"><i class="bi bi-geo-alt-fill"></i> Vendor Marketplace &amp; Curation</span>
                <h1>Eksplor &amp; Tambah Vendor Baru</h1>
                <p>Tambahkan vendor rekanan terakreditasi ke dalam susunan hari pernikahan ({{ $eventDateLabel }}). Tim WO akan mengoordinasikan kontrak dan rundown teknis.</p>
            </div>
        </div>

        <div class="ev-toolbar">
            <div class="ev-search">
                <i class="bi bi-search"></i>
                <input type="text" id="evSearch" placeholder="Cari vendor berdasarkan nama, gaya estetika dekorasi, atau anggaran...">
            </div>

            <button type="button" class="wo-btn wo-btn-outline">
                <i class="bi bi-sliders"></i> Filter Detail
            </button>
        </div>

        <div class="ev-categories" id="evCategories">
            <button type="button" class="ev-cat is-active" data-cat="all">Semua Kategori ({{ count($vendors) }})</button>
            @foreach ($categories as $cat)
                <button type="button" class="ev-cat" data-cat="{{ $cat }}">{{ $cat }}</button>
            @endforeach
        </div>

        <div class="wo-card" style="margin-bottom: 32px;">
            <div class="wo-section-head">
                <div>
                    <span class="wo-eyebrow"><i class="bi bi-gem"></i> Paket Wedding</span>
                    <h2>Paket Lengkap dengan Vendor Terkurasi</h2>
                </div>
            </div>

            <div class="ev-grid">
                @foreach ($packages as $package)
                    <a href="{{ route('user.package-overview', $package->id) }}" class="ev-card" data-cat="paket" data-name="{{ strtolower($package->name) }}">
                        <div class="ev-card-media">
                            @if ($package->photo)
                                <img src="{{ \App\Support\Media::url($package->photo) }}" alt="{{ $package->name }}">
                            @else
                                <div class="ev-package-no-photo" aria-label="Foto paket belum tersedia"><i class="bi bi-gem"></i></div>
                            @endif
                            <span class="ev-card-cat"><i class="bi bi-gem"></i> Paket</span>
                            <span class="wo-badge wo-badge-gold" style="position: absolute; top: 12px; left: 12px;">{{ $package->vendors->count() }} Vendor</span>
                        </div>

                        <div class="ev-card-body">
                            <span class="ev-card-meta">{{ $package->guest_capacity }} Tamu{{ $package->event_period ? ' • ' . $package->event_period : '' }}</span>
                            <strong>{{ $package->name }}</strong>
                            <p>Paket lengkap dengan {{ $package->vendors->count() }} vendor terpilih</p>

                            <div class="ev-card-price">
                                <span>Total Paket</span>
                                <strong>Rp {{ number_format($package->price, 0, ',', '.') }}</strong>
                            </div>

                            <span class="wo-btn wo-btn-dark ev-card-btn">
                                <i class="bi bi-cart-plus"></i> Pilih Paket Ini
                            </span>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>

        <div class="wo-section-head" style="margin-bottom: 24px;">
            <div>
                <span class="wo-eyebrow"><i class="bi bi-shop"></i> Vendor Individual</span>
                <h2>Pilih Vendor Satu per Satu (Custom)</h2>
            </div>
        </div>

        <div class="ev-grid" id="evGrid">
            @foreach ($vendors as $vendor)
                <a href="{{ route('user.vendor-overview', $vendor->id) }}" class="ev-card" data-cat="{{ $vendor->category->name ?? '' }}" data-name="{{ strtolower($vendor->name) }}">
                    <div class="ev-card-media">
                        @php
                            $coverPhoto = $vendor->photos->firstWhere('is_cover', true) ?? $vendor->photos->first();
                            $photoUrl = $coverPhoto
                                ? \App\Support\Media::url($coverPhoto->photo)
                                : 'https://images.unsplash.com/photo-1519167758481-83f550bb49b3?auto=format&fit=crop&w=1400&q=85';
                        @endphp
                        <img src="{{ $photoUrl }}" alt="{{ $vendor->name }}">
                        <span class="ev-card-cat"><i class="bi bi-tag"></i> {{ $vendor->category->name ?? 'Uncategorized' }}</span>
                    </div>

                    <div class="ev-card-body">
                        <span class="ev-card-meta">{{ $vendor->category->name ?? 'Vendor' }}</span>
                        <strong>{{ $vendor->name }}</strong>
                        <p>{{ \Illuminate\Support\Str::limit($vendor->description, 78) }}</p>

                        <span class="wo-btn wo-btn-dark ev-card-btn">
                            <i class="bi bi-cart-plus"></i> Tambah ke Keranjang
                        </span>
                    </div>
                </a>
            @endforeach
        </div>

    </main>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var cats = document.querySelectorAll('.ev-cat');
            var cards = document.querySelectorAll('.ev-card');
            var search = document.getElementById('evSearch');

            function applyFilters() {
                var activeCat = document.querySelector('.ev-cat.is-active').dataset.cat;
                var query = search.value.trim().toLowerCase();

                cards.forEach(function(card) {
                    var name = card.dataset.name || '';
                    var category = card.dataset.cat || '';

                    var matchesCat = activeCat === 'all' || category === activeCat;
                    var matchesQuery = name.indexOf(query) !== -1;

                    card.style.display = (matchesCat && matchesQuery) ? '' : 'none';
                });
            }

            cats.forEach(function(cat) {
                cat.addEventListener('click', function() {
                    cats.forEach(function(c) {
                        c.classList.remove('is-active');
                    });
                    cat.classList.add('is-active');
                    applyFilters();
                });
            });

            if (search) {
                search.addEventListener('input', applyFilters);
            }
        });
    </script>
@endpush
