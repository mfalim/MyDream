<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\MemberCategory;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class MemberController extends Controller
{
    private const STATUSES = [
        'standby',
        'aktif',
        'inaktif',
    ];

    public function index(Request $request)
    {
        $search = trim((string) $request->input('q'));
        $divisionId = $request->filled('division_id') ? (int) $request->input('division_id') : null;
        $status = $request->input('status');

        $members = Member::query()
            ->with('user')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('member_code', 'like', "%{$search}%")
                        ->orWhere('call_sign', 'like', "%{$search}%")
                        ->orWhereHas('divisionCategory', fn ($q) => $q->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('positionCategory', fn ($q) => $q->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('specializationCategory', fn ($q) => $q->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('user', fn ($u) => $u->where('email', 'like', "%{$search}%"));
                });
            })
            ->when($divisionId, fn ($query) => $query->where('division_id', $divisionId))
            ->when(in_array($status, self::STATUSES, true), fn ($query) => $query->where('status', $status))
            ->latest()
            ->get();

        $divisions = MemberCategory::divisions()->orderBy('name')->get();

        return view('admin.members.index', compact('members', 'divisions'));
    }

    public function create()
    {
        $grouped = MemberCategory::groupedOptions();

        return view('admin.members.create', [
            'divisions' => $grouped->get(MemberCategory::TYPE_DIVISION, collect()),
            'positions' => $grouped->get(MemberCategory::TYPE_POSITION, collect()),
            'specializations' => $grouped->get(MemberCategory::TYPE_SPECIALIZATION, collect()),
        ]);
    }

    public function show(Member $member)
    {
        return view('admin.members.show', compact('member'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'username' => ['nullable', 'string', 'min:3', 'max:50', 'alpha_dash', 'unique:users,username'],
            'password' => ['nullable', 'string', 'min:6'],
            'division_id' => [
                'required',
                'integer',
                Rule::exists('member_categories', 'id')->where('type', MemberCategory::TYPE_DIVISION),
            ],
            'position_id' => [
                'required',
                'integer',
                Rule::exists('member_categories', 'id')->where('type', MemberCategory::TYPE_POSITION),
            ],
            'specialization_id' => [
                'nullable',
                'integer',
                Rule::exists('member_categories', 'id')->where('type', MemberCategory::TYPE_SPECIALIZATION),
            ],
            'daily_fee' => ['required', 'numeric', 'min:0'],
            'status' => ['required', Rule::in(self::STATUSES)],
            'bank_name' => ['nullable', 'string', 'max:80'],
            'bank_account_number' => ['nullable', 'string', 'max:60'],
            'bank_account_holder' => ['nullable', 'string', 'max:120'],
        ], [
            'email.required' => 'Email member wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email tersebut sudah terdaftar.',
            'username.min' => 'Username minimal 3 karakter.',
            'username.alpha_dash' => 'Username hanya boleh huruf, angka, tanda hubung (-), atau garis bawah (_).',
            'username.unique' => 'Username tersebut sudah digunakan.',
            'password.min' => 'Password minimal 6 karakter.',
            'division_id.required' => 'Divisi wajib dipilih.',
            'division_id.exists' => 'Divisi yang dipilih tidak valid.',
            'position_id.required' => 'Posisi atau jabatan wajib dipilih.',
            'position_id.exists' => 'Posisi yang dipilih tidak valid.',
            'specialization_id.exists' => 'Spesialisasi yang dipilih tidak valid.',
            'daily_fee.required' => 'Tarif harian member wajib diisi.',
            'daily_fee.numeric' => 'Tarif harian harus berupa angka.',
            'daily_fee.min' => 'Tarif harian tidak boleh kurang dari nol.',
            'status.required' => 'Status member wajib dipilih.',
            'status.in' => 'Status member tidak valid.',
        ]);

        DB::transaction(function () use ($validated) {
            $user = User::create([
                'email' => strtolower(trim($validated['email'])),
                'username' => ! empty($validated['username']) ? strtolower(trim($validated['username'])) : null,
                'password' => ! empty($validated['password']) ? $validated['password'] : null,
                'name' => explode('@', $validated['email'])[0],
                'role' => 'member',
                'status' => 'approved',
                'google_id' => null,
                'avatar' => null,
            ]);

            Member::create([
                'user_id' => $user->id,
                'division_id' => $validated['division_id'],
                'position_id' => $validated['position_id'],
                'specialization_id' => $validated['specialization_id'] ?? null,
                'status' => $validated['status'],
                'daily_fee' => $validated['daily_fee'],
                'bank_name' => $validated['bank_name'] ?? null,
                'bank_account_number' => $validated['bank_account_number'] ?? null,
                'bank_account_holder' => $validated['bank_account_holder'] ?? null,
            ]);
        });

        return redirect()
            ->route('admin.members.index')
            ->with(
                'success',
                'Akun member berhasil didaftarkan. Member dapat login melalui Google OAuth atau Username/Email & Password.'
            );
    }

    public function edit(Member $member)
    {
        $member->loadMissing('user');
        $grouped = MemberCategory::groupedOptions();

        return view('admin.members.edit', [
            'member' => $member,
            'divisions' => $grouped->get(MemberCategory::TYPE_DIVISION, collect()),
            'positions' => $grouped->get(MemberCategory::TYPE_POSITION, collect()),
            'specializations' => $grouped->get(MemberCategory::TYPE_SPECIALIZATION, collect()),
        ]);
    }

    public function update(Request $request, Member $member)
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255', 'unique:users,email,' . $member->user_id],
            'username' => ['nullable', 'string', 'min:3', 'max:50', 'alpha_dash', 'unique:users,username,' . $member->user_id],
            'password' => ['nullable', 'string', 'min:6'],
            'division_id' => [
                'required',
                'integer',
                Rule::exists('member_categories', 'id')->where('type', MemberCategory::TYPE_DIVISION),
            ],
            'position_id' => [
                'required',
                'integer',
                Rule::exists('member_categories', 'id')->where('type', MemberCategory::TYPE_POSITION),
            ],
            'specialization_id' => [
                'nullable',
                'integer',
                Rule::exists('member_categories', 'id')->where('type', MemberCategory::TYPE_SPECIALIZATION),
            ],
            'daily_fee' => ['required', 'numeric', 'min:0'],
            'status' => ['required', Rule::in(self::STATUSES)],
            'bank_name' => ['nullable', 'string', 'max:80'],
            'bank_account_number' => ['nullable', 'string', 'max:60'],
            'bank_account_holder' => ['nullable', 'string', 'max:120'],
        ], [
            'email.required' => 'Email member wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email tersebut sudah digunakan.',
            'username.min' => 'Username minimal 3 karakter.',
            'username.alpha_dash' => 'Username hanya boleh huruf, angka, tanda hubung (-), atau garis bawah (_).',
            'username.unique' => 'Username tersebut sudah digunakan.',
            'password.min' => 'Password minimal 6 karakter.',
            'division_id.required' => 'Divisi wajib dipilih.',
            'division_id.exists' => 'Divisi yang dipilih tidak valid.',
            'position_id.required' => 'Posisi atau jabatan wajib dipilih.',
            'position_id.exists' => 'Posisi yang dipilih tidak valid.',
            'specialization_id.exists' => 'Spesialisasi yang dipilih tidak valid.',
            'daily_fee.required' => 'Tarif harian member wajib diisi.',
            'daily_fee.numeric' => 'Tarif harian harus berupa angka.',
            'daily_fee.min' => 'Tarif harian tidak boleh kurang dari nol.',
            'status.required' => 'Status member wajib dipilih.',
            'status.in' => 'Status member tidak valid.',
        ]);

        $member->update([
            'division_id' => $validated['division_id'],
            'position_id' => $validated['position_id'],
            'specialization_id' => $validated['specialization_id'] ?? null,
            'status' => $validated['status'],
            'daily_fee' => $validated['daily_fee'],
            'bank_name' => $validated['bank_name'] ?? $member->bank_name,
            'bank_account_number' => $validated['bank_account_number'] ?? $member->bank_account_number,
            'bank_account_holder' => $validated['bank_account_holder'] ?? $member->bank_account_holder,
        ]);

        if ($member->user) {
            $userPayload = [
                'email' => strtolower(trim($validated['email'])),
                'username' => ! empty($validated['username']) ? strtolower(trim($validated['username'])) : null,
            ];

            if (! empty($validated['password'])) {
                $userPayload['password'] = $validated['password'];
            }

            $member->user->update($userPayload);
        }

        return redirect()
            ->route('admin.members.index')
            ->with('success', 'Data member berhasil diperbarui.');
    }

    public function destroy(Member $member)
    {
        $this->deleteStoredFile($member->certification);
        $member->delete();

        return redirect()
            ->route('admin.members.index')
            ->with('success', 'Anggota berhasil dihapus.');
    }

    private function deleteStoredFile(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }
}
