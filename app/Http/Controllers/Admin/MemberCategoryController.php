<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\MemberCategory;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MemberCategoryController extends Controller
{
    private function ensureAdminAccess(): void
    {
        if (! auth()->check() || auth()->user()->role !== 'admin') {
            abort(403, 'Akses ditolak. Hanya admin yang dapat mengelola kategori member.');
        }
    }

    private function normalizedType(?string $type): string
    {
        $normalized = strtolower(trim((string) $type));

        return in_array($normalized, MemberCategory::TYPES, true) ? $normalized : 'all';
    }

    private function getLabelForType(string $type): string
    {
        return MemberCategory::TYPE_LABELS[$type] ?? 'Kategori';
    }

    private function hasDuplicateName(string $type, string $name, ?int $ignoreId = null): bool
    {
        return MemberCategory::query()
            ->where('type', $type)
            ->whereRaw('LOWER(name) = ?', [strtolower(trim($name))])
            ->when($ignoreId !== null, fn ($q) => $q->whereKeyNot($ignoreId))
            ->exists();
    }

    private function isCategoryInUse(MemberCategory $category): bool
    {
        return Member::query()
            ->where('division_id', $category->id)
            ->orWhere('position_id', $category->id)
            ->orWhere('specialization_id', $category->id)
            ->exists();
    }

    public function index(Request $request)
    {
        $this->ensureAdminAccess();

        $search = trim((string) $request->input('q', ''));
        $typeFilter = $this->normalizedType($request->input('type'));

        $items = MemberCategory::query()
            ->when($typeFilter !== 'all', fn ($q) => $q->where('type', $typeFilter))
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('type')
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        // Hitung ringkasan per grup dalam 1 query SQL menggunakan GROUP BY
        $countsByType = MemberCategory::query()
            ->selectRaw('type, COUNT(*) as total')
            ->groupBy('type')
            ->pluck('total', 'type');

        return view('admin.member-categories.index', [
            'items' => $items,
            'search' => $search,
            'typeFilter' => $typeFilter,
            'typeOptions' => MemberCategory::TYPE_LABELS,
            'divisionCount' => (int) ($countsByType[MemberCategory::TYPE_DIVISION] ?? 0),
            'positionCount' => (int) ($countsByType[MemberCategory::TYPE_POSITION] ?? 0),
            'specializationCount' => (int) ($countsByType[MemberCategory::TYPE_SPECIALIZATION] ?? 0),
        ]);
    }

    public function store(Request $request)
    {
        $this->ensureAdminAccess();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', 'string', Rule::in(MemberCategory::TYPES)],
        ], [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.string' => 'Nama kategori harus berupa teks.',
            'name.max' => 'Nama kategori maksimal 100 karakter.',
            'type.required' => 'Jenis kategori wajib dipilih.',
            'type.in' => 'Jenis kategori yang dipilih tidak valid.',
        ]);

        $type = $validated['type'];
        $name = trim($validated['name']);

        if ($name === '') {
            throw ValidationException::withMessages([
                'name' => ['Nama kategori wajib diisi.'],
            ]);
        }

        if ($this->hasDuplicateName($type, $name)) {
            throw ValidationException::withMessages([
                'name' => ['Nama kategori sudah ada untuk jenis ' . $this->getLabelForType($type) . '.'],
            ]);
        }

        MemberCategory::create([
            'type' => $type,
            'name' => $name,
        ]);

        return redirect()
            ->route('admin.member-categories.index', ['type' => $type])
            ->with('success', 'Kategori ' . strtolower($this->getLabelForType($type)) . ' berhasil ditambahkan.');
    }

    public function update(Request $request, MemberCategory $memberCategory)
    {
        $this->ensureAdminAccess();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', 'string', Rule::in(MemberCategory::TYPES)],
        ], [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.string' => 'Nama kategori harus berupa teks.',
            'name.max' => 'Nama kategori maksimal 100 karakter.',
            'type.required' => 'Jenis kategori wajib dipilih.',
            'type.in' => 'Jenis kategori yang dipilih tidak valid.',
        ]);

        $type = $validated['type'];
        $name = trim($validated['name']);

        if ($name === '') {
            throw ValidationException::withMessages([
                'name' => ['Nama kategori wajib diisi.'],
            ]);
        }

        if ($type !== $memberCategory->type && $this->isCategoryInUse($memberCategory)) {
            throw ValidationException::withMessages([
                'type' => ['Jenis kategori tidak dapat diubah karena sedang digunakan oleh data member.'],
            ]);
        }

        if ($this->hasDuplicateName($type, $name, $memberCategory->id)) {
            throw ValidationException::withMessages([
                'name' => ['Nama kategori sudah ada untuk jenis ' . $this->getLabelForType($type) . '.'],
            ]);
        }

        $memberCategory->update([
            'type' => $type,
            'name' => $name,
        ]);

        return redirect()
            ->route('admin.member-categories.index', ['type' => $type])
            ->with('success', 'Kategori ' . strtolower($this->getLabelForType($type)) . ' berhasil diperbarui.');
    }

    public function destroy(MemberCategory $memberCategory)
    {
        $this->ensureAdminAccess();

        if ($this->isCategoryInUse($memberCategory)) {
            return back()->withErrors([
                'category' => ['Kategori ' . $memberCategory->name . ' masih digunakan oleh data member. Ubah relasi member terlebih dahulu agar penghapusan aman.'],
            ]);
        }

        $type = $memberCategory->type;
        $label = strtolower($this->getLabelForType($type));
        $memberCategory->delete();

        return redirect()
            ->route('admin.member-categories.index', ['type' => $type])
            ->with('success', 'Kategori ' . $label . ' berhasil dihapus.');
    }
}
