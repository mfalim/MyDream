<?php

namespace Database\Factories;

use App\Models\Member;
use App\Models\MemberCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Member>
 */
class MemberFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $divisionName = fake()->randomElement([
            'Show & Stage Management',
            'Client & VIP Hospitality',
            'AV, Lighting & Multimedia',
            'Logistik & Protokoler',
        ]);
        $positionName = fake()->randomElement([
            'Lead Coordinator',
            'Vendor Coordinator',
            'Crew',
            'Assistant',
        ]);
        $specializationName = fake()->randomElement([
            'VIP & Guest Protocol',
            'Show Calling & Rundown',
            'Logistics & Equipment',
            'Catering & F&B Control',
        ]);

        return [
            'member_code' => null,
            'name' => fake()->name(),
            'call_sign' => fake()->firstName(),
            'phone' => fake()->numerify('08##########'),
            'email' => fake()->unique()->safeEmail(),
            'domicile' => fake()->city(),
            'division_id' => fn () => MemberCategory::firstOrCreate([
                'type' => MemberCategory::TYPE_DIVISION,
                'name' => $divisionName,
            ])->id,
            'position_id' => fn () => MemberCategory::firstOrCreate([
                'type' => MemberCategory::TYPE_POSITION,
                'name' => $positionName,
            ])->id,
            'specialization_id' => fn () => MemberCategory::firstOrCreate([
                'type' => MemberCategory::TYPE_SPECIALIZATION,
                'name' => $specializationName,
            ])->id,
            'daily_fee' => fake()->numberBetween(300000, 750000),
            'status' => 'aktif',
        ];
    }
}
