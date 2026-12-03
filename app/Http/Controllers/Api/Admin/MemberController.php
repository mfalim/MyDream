<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\Admin\Concerns\ProvidesCrudResponses;
use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\MemberCategory;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MemberController extends Controller
{
    use ProvidesCrudResponses;

    public function index(Request $request)
    {
        return $this->paginated($request, Member::class, ['user']);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        return response()->json(['data' => Member::create($data)->load('user')], 201);
    }

    public function show(int $id)
    {
        return response()->json(['data' => $this->findRecord(Member::class, $id, ['user'])]);
    }

    public function update(Request $request, int $id)
    {
        $member = Member::findOrFail($id);
        $member->update($this->validated($request, true));

        return response()->json(['data' => $member->refresh()->load('user')]);
    }

    public function destroy(int $id)
    {
        return $this->deleteRecord(Member::class, $id);
    }

    private function validated(Request $request, bool $partial = false): array
    {
        return $request->validate([
            'name' => [$partial ? 'sometimes' : 'required', 'string', 'max:255'],
            'user_id' => ['nullable', 'exists:users,id'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'domicile' => ['nullable', 'string'],
            'division_id' => [
                $partial ? 'sometimes' : 'required',
                'integer',
                Rule::exists('member_categories', 'id')->where('type', MemberCategory::TYPE_DIVISION),
            ],
            'position_id' => [
                $partial ? 'sometimes' : 'required',
                'integer',
                Rule::exists('member_categories', 'id')->where('type', MemberCategory::TYPE_POSITION),
            ],
            'specialization_id' => [
                'nullable',
                'integer',
                Rule::exists('member_categories', 'id')->where('type', MemberCategory::TYPE_SPECIALIZATION),
            ],
            'certification' => ['nullable', 'string'],
            'ht_code' => ['nullable', 'string', 'max:50'],
            'daily_fee' => ['nullable', 'numeric', 'min:0'],
            'status' => ['sometimes', 'string', 'in:standby,aktif,inaktif'],
        ]);
    }
}
