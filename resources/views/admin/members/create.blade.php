@extends('layouts.admin')

@section('title', 'Tambah User Member')
@section('page-title', 'Tambah User Member')

@push('styles')
    @vite('resources/css/admin/members/create.css')
    @vite('resources/css/admin/members/form.css')
@endpush

@section('content')

<div class="member-create-page">

    {{-- Header --}}
    <div class="member-create-header">
        <div>
            <div class="member-breadcrumb">
                <a href="{{ route('admin.members.index') }}">
                    ← Kembali ke Tracking Anggota Tim
                </a>

                <span>/</span>
                <span>Tambah User Member</span>
            </div>

            <h2>Tambah User Member Baru</h2>

            <p>
                Daftarkan email member dan tentukan posisi,
                spesialisasi, serta divisi penugasannya.
            </p>
        </div>
    </div>

    {{-- Error --}}
    @if ($errors->any())
        <div class="error-box">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Form --}}
    <form
        action="{{ isset($member) && $member->exists
            ? route('admin.members.update', $member->id)
            : route('admin.members.store') }}"
        method="POST"
    >
        @csrf

        @if(isset($member) && $member->exists)
            @method('PUT')
        @endif

        <div class="member-form-section">

            <div class="section-header">
                <div class="section-title">
                    <div class="section-number">01</div>

                    <div>
                        <h4>Informasi User Member</h4>
                        <p>
                            Tentukan informasi akun dan penugasan member.
                        </p>
                    </div>
                </div>
            </div>

            <div class="section-body">
                <div class="form-grid">

                    {{-- Email --}}
                    <div class="form-group full">
                        <label class="form-label-custom">
                            Email Member
                            <span class="required">*</span>
                        </label>

                        <input
                            type="email"
                            name="email"
                            class="form-control-custom"
                            value="{{ old('email', $member->email ?? $member->user->email ?? '') }}"
                            placeholder="contoh: member@example.com"
                            required
                        >

                        <div class="input-note">
                            Email digunakan untuk login melalui Google OAuth atau sebagai email login password.
                        </div>
                    </div>

                    {{-- Username & Password Opsional --}}
                    <div class="form-group">
                        <label class="form-label-custom">
                            Username Login (Opsional)
                        </label>

                        <input
                            type="text"
                            name="username"
                            class="form-control-custom"
                            value="{{ old('username', $member->user->username ?? '') }}"
                            placeholder="contoh: kru_budi"
                        >

                        <div class="input-note">
                            Opsional jika member ingin login menggunakan username &amp; password.
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label-custom">
                            Password Login (Opsional)
                        </label>

                        <input
                            type="password"
                            name="password"
                            class="form-control-custom"
                            placeholder="{{ isset($member) && $member->exists ? 'Kosongkan jika tidak ingin mengubah password' : 'Minimal 6 karakter (opsional)' }}"
                        >

                        <div class="input-note">
                            Isi jika member login menggunakan password (tanpa Google SSO).
                        </div>
                    </div>

                    {{-- Posisi --}}
                    <div class="form-group">
                        <label class="form-label-custom">
                            Posisi / Jabatan
                            <span class="required">*</span>
                        </label>

                        <select
                            name="position_id"
                            class="form-select-custom"
                            required
                        >
                            <option value="">Pilih posisi</option>

                            @foreach ($positions as $position)
                                <option
                                    value="{{ $position->id }}"
                                    @selected((int) old('position_id', $member->position_id ?? 0) === $position->id)
                                >
                                    {{ $position->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Spesialisasi --}}
                    <div class="form-group">
                        <label class="form-label-custom">
                            Spesialisasi
                        </label>

                        <select
                            name="specialization_id"
                            class="form-select-custom"
                        >
                            <option value="">Pilih spesialisasi</option>

                            @foreach ($specializations as $specialization)
                                <option
                                    value="{{ $specialization->id }}"
                                    @selected((int) old('specialization_id', $member->specialization_id ?? 0) === $specialization->id)
                                >
                                    {{ $specialization->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Divisi --}}
                    <div class="form-group full">
                        <label class="form-label-custom">
                            Divisi
                            <span class="required">*</span>
                        </label>

                        <select
                            name="division_id"
                            class="form-select-custom"
                            required
                        >
                            <option value="">Pilih divisi</option>

                            @foreach ($divisions as $division)
                                <option
                                    value="{{ $division->id }}"
                                    @selected((int) old('division_id', $member->division_id ?? 0) === $division->id)
                                >
                                    {{ $division->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Tarif Harian --}}
                    <div class="form-group">
                        <label class="form-label-custom">
                            Tarif Harian / Daily Fee
                            <span class="required">*</span>
                        </label>

                        <input
                            type="number"
                            name="daily_fee"
                            class="form-control-custom"
                            value="{{ old('daily_fee', $member->daily_fee ?? '') }}"
                            min="0"
                            step="1000"
                            placeholder="contoh: 500000"
                            required
                        >

                        <div class="input-note">
                            Tarif dasar member per hari untuk event internal wedding organizer.
                        </div>
                    </div>

                    {{-- Status --}}
                    <div class="form-group">
                        <label class="form-label-custom">
                            Status Member
                            <span class="required">*</span>
                        </label>

                        <select
                            name="status"
                            class="form-select-custom"
                            required
                        >
                            <option value="">Pilih status</option>
                            <option value="standby" @selected(old('status', $member->status ?? '') === 'standby')>Standby</option>
                            <option value="aktif" @selected(old('status', $member->status ?? '') === 'aktif')>Aktif</option>
                            <option value="inaktif" @selected(old('status', $member->status ?? '') === 'inaktif')>Inaktif</option>
                        </select>
                    </div>

                    {{-- Rekening Bank Pencairan Honor --}}
                    <div class="form-group">
                        <label class="form-label-custom">Nama Bank Rekening</label>
                        <input
                            type="text"
                            name="bank_name"
                            class="form-control-custom"
                            value="{{ old('bank_name', $member->bank_name ?? '') }}"
                            placeholder="contoh: BCA / Mandiri / BRI"
                        >
                    </div>

                    <div class="form-group">
                        <label class="form-label-custom">Nomor Rekening</label>
                        <input
                            type="text"
                            name="bank_account_number"
                            class="form-control-custom"
                            value="{{ old('bank_account_number', $member->bank_account_number ?? '') }}"
                            placeholder="Nomor rekening untuk transfer honor"
                        >
                    </div>

                    <div class="form-group full">
                        <label class="form-label-custom">Atas Nama Rekening</label>
                        <input
                            type="text"
                            name="bank_account_holder"
                            class="form-control-custom"
                            value="{{ old('bank_account_holder', $member->bank_account_holder ?? '') }}"
                            placeholder="Nama pemilik rekening"
                        >
                    </div>

                </div>
            </div>

            {{-- Footer --}}
            <div class="form-footer">
                <a
                    href="{{ route('admin.members.index') }}"
                    class="btn-cancel"
                >
                    Batal
                </a>

                <button type="submit" class="btn-save">
                    Tambah User Member
                </button>
            </div>

        </div>
    </form>

</div>

@endsection