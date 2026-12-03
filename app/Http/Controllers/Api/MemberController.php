<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\MemberCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MemberController extends Controller
{
    private const STATUSES = ['standby', 'aktif', 'inaktif'];

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'q' => ['sometimes', 'string', 'max:100'],
            'division_id' => [
                'sometimes',
                'integer',
                Rule::exists('member_categories', 'id')->where('type', MemberCategory::TYPE_DIVISION),
            ],
            'status' => ['sometimes', 'string', Rule::in(self::STATUSES)],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $members = Member::query()
            ->select([
                'id',
                'member_code',
                'name',
                'call_sign',
                'division_id',
                'position_id',
                'specialization_id',
                'status',
            ])
            ->when(isset($filters['q']), function ($query) use ($filters) {
                $search = $filters['q'];

                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('member_code', 'like', "%{$search}%")
                        ->orWhere('call_sign', 'like', "%{$search}%")
                        ->orWhereHas('divisionCategory', fn ($q) => $q->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('positionCategory', fn ($q) => $q->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('specializationCategory', fn ($q) => $q->where('name', 'like', "%{$search}%"));
                });
            })
            ->when(isset($filters['division_id']), fn ($query) => $query->where('division_id', $filters['division_id']))
            ->when(isset($filters['status']), fn ($query) => $query->where('status', $filters['status']))
            ->orderBy('name')
            ->paginate($filters['per_page'] ?? 15)
            ->through(fn (Member $member) => $this->memberData($member));

        return response()->json($members);
    }

    public function show(Member $member): JsonResponse
    {
        return response()->json([
            'data' => $this->memberData($member),
        ]);
    }

    private function memberData(Member $member): array
    {
        return [
            'id' => $member->id,
            'member_code' => $member->member_code,
            'name' => $member->name,
            'call_sign' => $member->call_sign,
            'division_id' => $member->division_id,
            'position_id' => $member->position_id,
            'specialization_id' => $member->specialization_id,
            'division' => $member->division,
            'position' => $member->position,
            'specialization' => $member->specialization,
            'status' => $member->status,
        ];
    }
}
