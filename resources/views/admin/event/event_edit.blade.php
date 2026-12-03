@extends('layouts.admin')

@section('title', 'Edit Event')
@section('page-title', 'Form Edit Event')

@push('styles')
    @vite('resources/css/admin/events.css')
@endpush

@section('content')
<div class="container-fluid px-4 py-4">
    <div class="wo-event-page">
        <div class="wo-page-header">
            <div>
                <div class="wo-breadcrumb">
                    <a href="{{ route('admin.events.index') }}">Event Day</a>
                    <span>/</span>
                    <span>Edit Event</span>
                </div>
                <h2>Edit Event</h2>
                <p>Perbarui detail pelaksanaan acara, penugasan tim organizer, serta jadwal & PIC vendor</p>
            </div>
            <div class="d-flex gap-2">
                <a href="javascript:void(0)" onclick="history.back()" class="wo-btn-outline">Batal</a>
                <button type="submit" form="eventForm" class="wo-btn-primary">
                    <i class="bi bi-check2-circle"></i> Update Event
                </button>
            </div>
        </div>

        <form id="eventForm" method="POST" action="{{ route('admin.events.update', $event->id) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <!-- Section 1: Info Booking (Read Only) -->
            <div class="wo-section-card">
                <div class="wo-section-head">
                    <div class="wo-section-title">
                        <div class="wo-section-icon">
                            <i class="bi bi-calendar-check"></i>
                        </div>
                        <div>
                            <h5>1. Info Booking</h5>
                            <small>Booking client yang terkait dengan event ini</small>
                        </div>
                    </div>
                </div>
                <div class="wo-section-body">
                    <div class="wo-booking-summary">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <small class="text-muted d-block">Pasangan Mempelai</small>
                                <span class="fw-bold" style="color:#5C1620;">
                                    {{ $event->booking?->client?->groom_name ?? 'N/A' }} & {{ $event->booking?->client?->bride_name ?? 'N/A' }}
                                </span>
                            </div>
                            <div class="col-md-4">
                                <small class="text-muted d-block">Lokasi Venue</small>
                                <span class="fw-bold" style="color:#5C1620;">{{ $event->booking?->venue_name ?? 'N/A' }}</span>
                            </div>
                            <div class="col-md-4">
                                <small class="text-muted d-block">Paket Booking</small>
                                <span class="fw-bold" style="color:#8a6a3b;">{{ $event->booking?->package?->name ?? 'Custom Vendor' }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Section 2: Detail Event -->
            <div class="wo-section-card">
                <div class="wo-section-head">
                    <div class="wo-section-title">
                        <div class="wo-section-icon">
                            <i class="bi bi-heart-fill"></i>
                        </div>
                        <div>
                            <h5>2. Detail Acara</h5>
                            <small>Informasi tentang acara (Akad, Resepsi, Lamaran, dll)</small>
                        </div>
                    </div>
                    <span class="wo-badge-required">Wajib</span>
                </div>
                <div class="wo-section-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="wo-label">Nama Event <span class="req">*</span></label>
                            <input type="text" class="wo-control" name="event_name" value="{{ $event->name }}" placeholder="Contoh: Akad Nikah" required>
                        </div>
                        <div class="col-md-6">
                            <label class="wo-label">Foto Cover Event</label>
                            <input type="file" class="wo-control" name="event_photo" accept="image/*">
                            @if ($event->photo)
                                @php
                                    $storagePath = storage_path('app/public/' . $event->photo);
                                    $photoUrl = asset('storage/' . $event->photo);
                                    if (file_exists($storagePath)) {
                                        $photoUrl .= '?v=' . filemtime($storagePath);
                                    }
                                @endphp
                                <small class="text-muted">Foto saat ini: <a href="{{ $photoUrl }}" target="_blank" style="color:#176257; font-weight:600;">Lihat foto</a></small>
                            @else
                                <small class="text-muted">Belum ada foto</small>
                            @endif
                        </div>
                        <div class="col-md-6">
                            <label class="wo-label">Tipe Event</label>
                            <select class="wo-select" name="event_type">
                                <option value="">-- Pilih Tipe --</option>
                                <option value="akad_nikah" {{ $event->event_type == 'akad_nikah' ? 'selected' : '' }}>Akad Nikah</option>
                                <option value="resepsi" {{ $event->event_type == 'resepsi' ? 'selected' : '' }}>Resepsi</option>
                                <option value="lamaran" {{ $event->event_type == 'lamaran' ? 'selected' : '' }}>Lamaran</option>
                                <option value="siraman" {{ $event->event_type == 'siraman' ? 'selected' : '' }}>Siraman</option>
                                <option value="midodareni" {{ $event->event_type == 'midodareni' ? 'selected' : '' }}>Midodareni</option>
                                <option value="pemberkatan" {{ $event->event_type == 'pemberkatan' ? 'selected' : '' }}>Pemberkatan</option>
                                <option value="tea_ceremony" {{ $event->event_type == 'tea_ceremony' ? 'selected' : '' }}>Tea Ceremony</option>
                                <option value="lainnya" {{ $event->event_type == 'lainnya' ? 'selected' : '' }}>Lainnya</option>
                            </select>
                        </div>
                        @if($event->booking?->notes)
                        <div class="col-12">
                            <div class="p-3 rounded-3 border" style="background: #FDF6E9; border-color: #E7CFA8 !important;">
                                <div class="small fw-bold text-uppercase mb-1" style="color: #8b560e; letter-spacing: 0.04em;">
                                    <i class="bi bi-chat-left-text me-1"></i>Catatan / Permintaan Klien saat Checkout
                                </div>
                                <div class="small text-dark" style="white-space: pre-line;">{{ $event->booking->notes }}</div>
                            </div>
                        </div>
                        @endif
                        <div class="col-md-6">
                            <label class="wo-label">Tanggal Acara (Mulai) <span class="req">*</span></label>
                            <input type="date" class="wo-control" name="event_date" value="{{ $event->event_date?->format('Y-m-d') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="wo-label">Tanggal Selesai <small class="text-muted">(isi bila acara lebih dari 1 hari)</small></label>
                            <input type="date" class="wo-control" name="end_date" value="{{ ($event->end_date ?? $event->event_date)?->format('Y-m-d') }}">
                            <small class="text-muted" id="eventDurationInfo">Durasi: {{ $event->duration_days }} hari</small>
                        </div>
                        <div class="col-md-6">
                            <label class="wo-label">Jumlah Tamu Undangan</label>
                            <input type="number" class="wo-control" name="guest_count" value="{{ $event->guest_count }}" placeholder="Contoh: 300">
                        </div>
                        <div class="col-md-6">
                            <label class="wo-label">Status Event</label>
                            <select class="wo-select" name="event_status">
                                <option value="draft" {{ $event->status == 'draft' ? 'selected' : '' }}>Draf</option>
                                <option value="upcoming" {{ $event->status == 'upcoming' || $event->status == 'scheduled' ? 'selected' : '' }}>Akan Datang</option>
                                <option value="ongoing" {{ $event->status == 'ongoing' ? 'selected' : '' }}>Berlangsung</option>
                                <option value="completed" {{ $event->status == 'completed' ? 'selected' : '' }}>Selesai</option>
                                <option value="cancelled" {{ $event->status == 'cancelled' ? 'selected' : '' }}>Dibatalkan</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="wo-label">Catatan Event</label>
                            <textarea class="wo-control" name="event_notes" rows="2" placeholder="Catatan khusus untuk event ini">{{ $event->notes }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Section 3: Team Members -->
            <div class="wo-section-card">
                <div class="wo-section-head">
                    <div class="wo-section-title">
                        <div class="wo-section-icon">
                            <i class="bi bi-people-fill"></i>
                        </div>
                        <div>
                            <h5>3. Tim Organizer</h5>
                            <small>Gunakan role <strong>Lead Coordinator</strong> / <strong>Coordinator</strong> untuk Penanggung Jawab Utama Event</small>
                        </div>
                    </div>
                    <button type="button" class="wo-btn-add" id="addTeamMemberBtn">
                        <i class="bi bi-plus-lg"></i> Tambah Anggota Tim
                    </button>
                </div>

                <div class="wo-section-body">
                    <datalist id="teamRoleOptions">
                        <option value="Lead Coordinator"></option>
                        <option value="Coordinator"></option>
                        <option value="Team Member"></option>
                        <option value="Crew"></option>
                    </datalist>

                    <div class="team-list" id="teamList">
                        @forelse($event->eventMembers as $eventMember)
                            <div class="wo-item-row team-item">
                                <div class="row g-3 align-items-end">
                                    <div class="col-md-6">
                                        <label class="wo-label">Pilih Member</label>
                                        <select class="wo-select team-member-select" name="team_member_id[]">
                                            <option value="">-- Pilih Member --</option>
                                            @foreach ($members as $member)
                                                <option value="{{ $member->id }}" data-default-role="{{ $member->position ?? 'Team Member' }}"
                                                    {{ $eventMember->member_id == $member->id ? 'selected' : '' }}>
                                                    {{ $member->name }} ({{ $member->call_sign ?: '-' }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-5">
                                        <label class="wo-label">Role di Event</label>
                                        <input type="text" list="teamRoleOptions" class="wo-control team-member-role" name="team_member_role[]"
                                            value="{{ $eventMember->role ?: ($eventMember->member?->position ?? 'Team Member') }}"
                                            placeholder="Contoh: Lead Coordinator, Coordinator, Crew">
                                    </div>
                                    <div class="col-md-1">
                                        <button type="button" class="wo-btn-remove remove-team-btn" title="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="wo-item-row team-item">
                                <div class="row g-3 align-items-end">
                                    <div class="col-md-6">
                                        <label class="wo-label">Pilih Member</label>
                                        <select class="wo-select team-member-select" name="team_member_id[]">
                                            <option value="">-- Pilih Member --</option>
                                            @foreach ($members as $member)
                                                <option value="{{ $member->id }}" data-default-role="{{ $member->position ?? 'Team Member' }}">
                                                    {{ $member->name }} ({{ $member->call_sign ?: '-' }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-5">
                                        <label class="wo-label">Role di Event</label>
                                        <input type="text" list="teamRoleOptions" class="wo-control team-member-role" name="team_member_role[]"
                                            placeholder="Contoh: Lead Coordinator, Coordinator, Crew">
                                    </div>
                                    <div class="col-md-1">
                                        <button type="button" class="wo-btn-remove remove-team-btn" title="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Section 4: Vendor & Paket -->
            <div class="wo-section-card">
                <div class="wo-section-head">
                    <div class="wo-section-title">
                        <div class="wo-section-icon">
                            <i class="bi bi-shop"></i>
                        </div>
                        <div>
                            <h5>4. Jadwal Vendor & Penanggung Jawab (PIC)</h5>
                            <small>Atur paket atau vendor kustom beserta member PIC masing-masing</small>
                        </div>
                    </div>
                </div>

                <div class="wo-section-body">
                    <div class="row g-3 mb-4">
                        <div class="col-12">
                            <label class="wo-label">Pilih Paket Wedding</label>
                            <select class="wo-select" name="package_id" id="packageSelect">
                                <option value="">Tidak Menggunakan Paket (Pilih Vendor Kustom)</option>
                                @foreach ($packages as $package)
                                    <option value="{{ $package->id }}"
                                        {{ $event->package_id == $package->id ? 'selected' : '' }}
                                        data-vendors="{{ json_encode($package->vendors->map(function ($v) { return ['id' => $v->id, 'name' => $v->name, 'category' => $v->category->name ?? 'N/A']; })) }}">
                                        {{ $package->name }} - Rp {{ number_format($package->price, 0, ',', '.') }}
                                        ({{ $package->vendors->count() }} vendor)
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div id="packageVendorsDisplay" class="mb-3" style="display: {{ $event->package_id ? 'block' : 'none' }};">
                        <label class="wo-label mb-2">Daftar Vendor dalam Paket & Penugasan PIC:</label>
                        <div id="packageVendorsList"></div>
                    </div>

                    <div id="customVendorSection" style="display: block;">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div>
                                <label class="wo-label mb-0" id="customVendorTitle">{{ $event->package_id ? 'Sesi Tambahan Vendor (hari lain, opsional)' : 'Daftar Vendor Kustom' }}</label>
                                <small class="text-muted">Pilih vendor kustom atau tambahkan sesi hari berikutnya</small>
                            </div>
                            <button type="button" class="wo-btn-add" id="addVendorBtn">
                                <i class="bi bi-plus-lg"></i> Tambah Vendor
                            </button>
                        </div>

                        @php
                            $packageVendorIdSet = $event->package ? $event->package->vendors->pluck('id')->all() : [];
                            $seenPkgVendors = [];
                            $customRows = $event->package_id
                                ? $event->schedules->filter(function ($s) use ($packageVendorIdSet, &$seenPkgVendors) {
                                    if ($s->vendor_id && in_array($s->vendor_id, $packageVendorIdSet) && !isset($seenPkgVendors[$s->vendor_id])) {
                                        $seenPkgVendors[$s->vendor_id] = true;
                                        return false;
                                    }
                                    return true;
                                })->values()
                                : $event->schedules;
                        @endphp
                        <div class="vendor-list" id="vendorList">
                            @forelse($customRows as $schedule)
                                <div class="wo-item-row vendor-item">
                                    <div class="row g-2 align-items-end">
                                        <div class="col-md-3">
                                            <label class="wo-label">Pilih Vendor</label>
                                            <select class="wo-select" name="vendor_id[]">
                                                <option value="">-- Pilih Vendor --</option>
                                                @foreach ($vendors as $vendor)
                                                    <option value="{{ $vendor->id }}" {{ $schedule->vendor_id == $vendor->id ? 'selected' : '' }}>
                                                        {{ $vendor->name }} - {{ $vendor->category ? $vendor->category->name : 'N/A' }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="wo-label">Penanggung Jawab (PIC)</label>
                                            <select class="wo-select" name="vendor_member_id[]">
                                                <option value="">Tidak ditugaskan</option>
                                                @foreach ($members as $member)
                                                    <option value="{{ $member->id }}" {{ $schedule->member_id == $member->id ? 'selected' : '' }}>
                                                        {{ $member->name }} ({{ $member->call_sign ?: '-' }})
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="wo-label">Waktu Mulai</label>
                                            <input type="time" class="wo-control" name="vendor_start_time[]"
                                                value="{{ $schedule->start_time ? \Carbon\Carbon::parse($schedule->start_time)->format('H:i') : '09:00' }}">
                                        </div>
                                        <div class="col-md-2">
                                            <label class="wo-label">Waktu Selesai</label>
                                            <input type="time" class="wo-control" name="vendor_end_time[]"
                                                value="{{ $schedule->end_time ? \Carbon\Carbon::parse($schedule->end_time)->format('H:i') : '17:00' }}">
                                        </div>
                                        <div class="col-md-1">
                                            <label class="wo-label">Status</label>
                                            <select class="wo-select" name="vendor_status[]">
                                                <option value="pending" {{ $schedule->status == 'pending' ? 'selected' : '' }}>Menunggu</option>
                                                <option value="approved" {{ $schedule->status == 'approved' ? 'selected' : '' }}>Disetujui</option>
                                                <option value="rejected" {{ $schedule->status == 'rejected' ? 'selected' : '' }}>Ditolak</option>
                                            </select>
                                        </div>
                                        <div class="col-md-1">
                                            <button type="button" class="wo-btn-remove remove-vendor-btn" title="Hapus">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                        <div class="col-12 schedule-day-row" style="display:none;">
                                            <div class="row g-2">
                                                <div class="col-md-3">
                                                    <label class="wo-label">Hari Mulai</label>
                                                    <select class="wo-select sched-start-date" name="vendor_start_date[]" data-selected="{{ $schedule->start_time?->toDateString() }}"><option value="">Otomatis</option></select>
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="wo-label">Hari Selesai</label>
                                                    <select class="wo-select sched-end-date" name="vendor_end_date[]" data-selected="{{ $schedule->end_time?->toDateString() }}"><option value="">Otomatis</option></select>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="wo-item-row vendor-item">
                                    <div class="row g-2 align-items-end">
                                        <div class="col-md-3">
                                            <label class="wo-label">Pilih Vendor</label>
                                            <select class="wo-select" name="vendor_id[]">
                                                <option value="">-- Pilih Vendor --</option>
                                                @foreach ($vendors as $vendor)
                                                    <option value="{{ $vendor->id }}">
                                                        {{ $vendor->name }} - {{ $vendor->category ? $vendor->category->name : 'N/A' }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="wo-label">Penanggung Jawab (PIC)</label>
                                            <select class="wo-select" name="vendor_member_id[]">
                                                <option value="">Tidak ditugaskan</option>
                                                @foreach ($members as $member)
                                                    <option value="{{ $member->id }}">{{ $member->name }} ({{ $member->call_sign ?: '-' }})</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="wo-label">Waktu Mulai</label>
                                            <input type="time" class="wo-control" name="vendor_start_time[]" value="09:00">
                                        </div>
                                        <div class="col-md-2">
                                            <label class="wo-label">Waktu Selesai</label>
                                            <input type="time" class="wo-control" name="vendor_end_time[]" value="17:00">
                                        </div>
                                        <div class="col-md-1">
                                            <label class="wo-label">Status</label>
                                            <select class="wo-select" name="vendor_status[]">
                                                <option value="pending">Menunggu</option>
                                                <option value="approved">Disetujui</option>
                                                <option value="rejected">Ditolak</option>
                                            </select>
                                        </div>
                                        <div class="col-md-1">
                                            <button type="button" class="wo-btn-remove remove-vendor-btn" title="Hapus">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                        <div class="col-12 schedule-day-row" style="display:none;">
                                            <div class="row g-2">
                                                <div class="col-md-3">
                                                    <label class="wo-label">Hari Mulai</label>
                                                    <select class="wo-select sched-start-date" name="vendor_start_date[]"><option value="">Otomatis</option></select>
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="wo-label">Hari Selesai</label>
                                                    <select class="wo-select sched-end-date" name="vendor_end_date[]"><option value="">Otomatis</option></select>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mb-4">
                <a href="{{ route('admin.events.index') }}" class="wo-btn-outline">Batal</a>
                <button type="submit" class="wo-btn-primary">
                    <i class="bi bi-check2-circle"></i> Update Event
                </button>
            </div>
        </form>
    </div>
</div>

@php
    $existingVendorsJson = $event->schedules->groupBy('vendor_id')->map(function ($group) {
        $s = $group->sortBy('start_time')->first();
        return [
            'member_id' => $s->member_id,
            'start_date' => $s->start_time ? \Carbon\Carbon::parse($s->start_time)->toDateString() : '',
            'end_date' => $s->end_time ? \Carbon\Carbon::parse($s->end_time)->toDateString() : '',
            'start_time' => $s->start_time ? \Carbon\Carbon::parse($s->start_time)->format('H:i') : '09:00',
            'end_time' => $s->end_time ? \Carbon\Carbon::parse($s->end_time)->format('H:i') : '17:00',
            'status' => $s->status ?? 'pending',
        ];
    });

    $availableMembersJson = $members->map(function ($m) {
        return [
            'id' => $m->id,
            'label' => $m->name . ' (' . ($m->call_sign ?: '-') . ')',
        ];
    })->values();
@endphp

<script>
document.addEventListener('DOMContentLoaded', function() {
    const packageSelect = document.getElementById('packageSelect');
    const customVendorSection = document.getElementById('customVendorSection');
    const customVendorTitle = document.getElementById('customVendorTitle');
    const packageVendorsDisplay = document.getElementById('packageVendorsDisplay');
    const packageVendorsList = document.getElementById('packageVendorsList');
    const addVendorBtn = document.getElementById('addVendorBtn');
    const vendorList = document.getElementById('vendorList');
    const addTeamMemberBtn = document.getElementById('addTeamMemberBtn');
    const teamList = document.getElementById('teamList');

    const existingVendors = @json($existingVendorsJson);
    const availableMembers = @json($availableMembersJson);

    if (packageSelect && packageSelect.value) {
        updatePackageVendors(true);
    }

    function updatePackageVendors() {
        const selectedOption = packageSelect.options[packageSelect.selectedIndex];

        if (packageSelect.value) {
            packageVendorsDisplay.style.display = 'block';

            const vendors = JSON.parse(selectedOption.getAttribute('data-vendors') || '[]');

            let vendorHTML = '';

            if (vendors.length > 0) {
                vendors.forEach(vendor => {
                    const existingVendor = existingVendors[vendor.id];
                    const startDate = existingVendor && existingVendor.start_date ? existingVendor.start_date : '';
                    const endDate = existingVendor && existingVendor.end_date ? existingVendor.end_date : '';
                    const startTime = existingVendor && existingVendor.start_time ? existingVendor.start_time : '09:00';
                    const endTime = existingVendor && existingVendor.end_time ? existingVendor.end_time : '17:00';
                    const selectedMemberId = existingVendor && existingVendor.member_id ? Number(existingVendor.member_id) : null;
                    const statusValue = existingVendor && existingVendor.status ? existingVendor.status : 'pending';

                    let memberOptionsHTML = '<option value="">Tidak ditugaskan</option>';
                    availableMembers.forEach(m => {
                        const isSelected = selectedMemberId === Number(m.id) ? 'selected' : '';
                        memberOptionsHTML += `<option value="${m.id}" ${isSelected}>${m.label}</option>`;
                    });

                    vendorHTML += `
                        <div class="wo-item-row">
                            <div class="row g-2 align-items-end">
                                <div class="col-md-3">
                                    <label class="wo-label">Vendor Paket</label>
                                    <input type="text" class="wo-control bg-light" value="${vendor.name} - ${vendor.category}" readonly>
                                    <input type="hidden" name="package_vendor_id[]" value="${vendor.id}">
                                </div>
                                <div class="col-md-3">
                                    <label class="wo-label">Penanggung Jawab (PIC)</label>
                                    <select class="wo-select" name="package_vendor_member_id[]">
                                        ${memberOptionsHTML}
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="wo-label">Waktu Mulai</label>
                                    <input type="time" class="wo-control" name="package_vendor_start_time[]" value="${startTime}">
                                </div>
                                <div class="col-md-2">
                                    <label class="wo-label">Waktu Selesai</label>
                                    <input type="time" class="wo-control" name="package_vendor_end_time[]" value="${endTime}">
                                </div>
                                <div class="col-md-2">
                                    <label class="wo-label">Status</label>
                                    <select class="wo-select" name="package_vendor_status[]">
                                        <option value="pending" ${statusValue === 'pending' ? 'selected' : ''}>Menunggu</option>
                                        <option value="approved" ${statusValue === 'approved' ? 'selected' : ''}>Disetujui</option>
                                        <option value="rejected" ${statusValue === 'rejected' ? 'selected' : ''}>Ditolak</option>
                                    </select>
                                </div>
                                <div class="col-12 schedule-day-row" style="display:none;">
                                    <div class="row g-2">
                                        <div class="col-md-3">
                                            <label class="wo-label">Hari Mulai</label>
                                            <select class="wo-select sched-start-date" name="package_vendor_start_date[]" data-selected="${startDate}"><option value="">Otomatis</option></select>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="wo-label">Hari Selesai</label>
                                            <select class="wo-select sched-end-date" name="package_vendor_end_date[]" data-selected="${endDate}"><option value="">Otomatis</option></select>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                });
            } else {
                vendorHTML = '<div class="text-muted small">Tidak ada vendor dalam paket ini.</div>';
            }

            packageVendorsList.innerHTML = vendorHTML;
            if (window.ScheduleDays) window.ScheduleDays.refresh();
        } else {
            packageVendorsDisplay.style.display = 'none';
        }
        if (customVendorTitle) {
            customVendorTitle.textContent = packageSelect.value ? 'Sesi Tambahan Vendor (hari lain, opsional)' : 'Daftar Vendor Kustom';
        }
    }

    if (packageSelect) {
        packageSelect.addEventListener('change', updatePackageVendors);
    }

    addVendorBtn.addEventListener('click', function() {
        const firstVendorItem = vendorList.querySelector('.vendor-item');
        const newVendorItem = firstVendorItem.cloneNode(true);

        newVendorItem.querySelectorAll('select').forEach(select => {
            if (select.name === 'vendor_status[]') select.value = 'pending';
            else {
                select.value = '';
                select.dataset.selected = '';
            }
        });

        newVendorItem.querySelectorAll('input').forEach(input => {
            if (input.name === 'vendor_start_time[]') input.value = '09:00';
            else if (input.name === 'vendor_end_time[]') input.value = '17:00';
            else input.value = '';
        });

        vendorList.appendChild(newVendorItem);
        attachRemoveEvent(newVendorItem.querySelector('.remove-vendor-btn'));
        if (window.ScheduleDays) window.ScheduleDays.refresh();
    });

    function attachRemoveEvent(btn) {
        btn.addEventListener('click', function() {
            const row = this.closest('.vendor-item');
            const vendorItems = vendorList.querySelectorAll('.vendor-item');
            if (vendorItems.length > 1) {
                row.remove();
            } else if (row) {
                row.querySelectorAll('select').forEach(select => {
                    select.value = select.name === 'vendor_status[]' ? 'pending' : '';
                    select.dataset.selected = '';
                });
                row.querySelectorAll('input').forEach(input => {
                    if (input.type === 'checkbox') {
                        input.checked = false;
                        delete input.dataset.userTouched;
                    } else if (input.name === 'vendor_start_time[]') {
                        input.value = '09:00';
                    } else if (input.name === 'vendor_end_time[]') {
                        input.value = '17:00';
                    } else {
                        input.value = '';
                    }
                });
                if (window.ScheduleDays) window.ScheduleDays.refresh();
            }
        });
    }

    document.querySelectorAll('.remove-vendor-btn').forEach(btn => attachRemoveEvent(btn));

    addTeamMemberBtn.addEventListener('click', function() {
        const firstTeamItem = teamList.querySelector('.team-item');
        const newTeamItem = firstTeamItem.cloneNode(true);

        newTeamItem.querySelectorAll('select').forEach(select => select.value = '');
        newTeamItem.querySelectorAll('input').forEach(input => {
            input.value = '';
            input.dataset.autofilled = 'false';
        });

        teamList.appendChild(newTeamItem);
        attachRemoveTeamEvent(newTeamItem.querySelector('.remove-team-btn'));
        attachTeamMemberSelectionHandlers(newTeamItem);
    });

    function attachRemoveTeamEvent(btn) {
        btn.addEventListener('click', function() {
            const teamItems = teamList.querySelectorAll('.team-item');
            if (teamItems.length > 1) {
                this.closest('.team-item').remove();
            }
        });
    }

    document.querySelectorAll('.remove-team-btn').forEach(btn => attachRemoveTeamEvent(btn));

    function attachTeamMemberSelectionHandlers(root) {
        const selects = root.querySelectorAll('.team-member-select');
        selects.forEach(select => {
            const item = select.closest('.team-item');
            const roleInput = item.querySelector('.team-member-role');
            const defaultRole = select.selectedOptions[0]?.dataset?.defaultRole || 'Team Member';

            if (!roleInput.value.trim()) {
                roleInput.value = defaultRole;
                roleInput.dataset.autofilled = 'true';
            }

            select.addEventListener('change', function() {
                const selectedOption = this.selectedOptions[0];
                const fallbackRole = selectedOption?.dataset?.defaultRole || 'Team Member';

                if (!roleInput.value.trim() || roleInput.dataset.autofilled === 'true') {
                    roleInput.value = fallbackRole;
                    roleInput.dataset.autofilled = 'true';
                }
            });

            roleInput.addEventListener('input', function() {
                if (this.value.trim() !== '') {
                    this.dataset.autofilled = 'false';
                }
            });
        });
    }

    attachTeamMemberSelectionHandlers(document);
});
</script>
@include('admin.event._schedule_days_script')
@endsection
