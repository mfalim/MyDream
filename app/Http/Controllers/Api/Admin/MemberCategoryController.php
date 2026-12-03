<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\Admin\Concerns\ProvidesCrudResponses;
use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\MemberCategory;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MemberCategoryController extends Controller
{
    use ProvidesCrudResponses;

    public function index(Request $request)
    {
        $type = $request->input('type');
        $search = trim((string) $request->input('q', ''));

        $query = MemberCategory::query()
            ->when(in_array($type, MemberCategory::TYPES, true), fn ($q) => $q->where('type', $type))
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('type')
            ->orderBy('name');

        if ($request->boolean('grouped')) {
            return response()->json([
                'data' => $query->get()->groupBy('type'),
            ]);
        }

        return response()->json($query->paginate(min(max((int) $request->input('per_page', 15), 1), 100)));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        return response()->json([
            'data' => MemberCategory::create($data),
        ], 201);
    }

    public function show(int $id)
    {
        return response()->json(['data' => $this->findRecord(MemberCategory::class, $id)]);
    }

    public function update(Request $request, int $id)
    {
        $category = MemberCategory::findOrFail($id);
        $category->update($this->validated($request, $category, true));

        return response()->json(['data' => $category->refresh()]);
    }

    public function destroy(int $id)
    {
        $category = MemberCategory::findOrFail($id);

        $inUse = Member::query()
            ->where('division_id', $category->id)
            ->orWhere('position_id', $category->id)
            ->orWhere('specialization_id', $category->id)
            ->exists();

        if ($inUse) {
            return response()->json([
                'message' => "Kategori {$category->name} masih digunakan oleh data member.",
            ], 422);
        }

        $category->delete();

        return response()->json(['message' => 'Deleted.']);
    }

    private function validated(Request $request, ?MemberCategory $category = null, bool $partial = false): array
    {
        $type = $request->input('type', $category?->type);

        return $request->validate([
            'type' => [$partial ? 'sometimes' : 'required', 'string', Rule::in(MemberCategory::TYPES)],
            'name' => [
                $partial ? 'sometimes' : 'required',
                'string',
                'max:100',
                Rule::unique('member_categories', 'name')
                    ->where('type', $type)
                    ->ignore($category?->id),
            ],
        ]);
    }
}
