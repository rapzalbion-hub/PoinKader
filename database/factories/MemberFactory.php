<?php

namespace Database\Factories;

use App\Enums\Organization;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Member>
 */
class MemberFactory extends Factory
{
    protected $model = Member::class;

    public function definition(): array
    {
        $organization = fake()->randomElement([Organization::IPNU, Organization::IPPNU]);

        return [
            'user_id' => User::factory()->anggota(),
            'member_code' => 'KDR-'.fake()->unique()->numerify('######'),
            'full_name' => fake()->name(),
            'organization' => $organization,
            'gender' => $organization->defaultGender(),
            'phone' => '08'.fake()->numerify('##########'),
            'address' => 'Desa Nglarangan, RT '.fake()->numberBetween(1, 8).'/RW '.fake()->numberBetween(1, 4),
            'photo_path' => null,
            'joined_at' => fake()->dateTimeBetween('-1 year', 'now')->format('Y-m-d'),
            'status' => 'active',
        ];
    }

    public function ipnu(): static
    {
        return $this->state(fn () => [
            'organization' => Organization::IPNU,
            'gender' => 'L',
        ]);
    }

    public function ippnu(): static
    {
        return $this->state(fn () => [
            'organization' => Organization::IPPNU,
            'gender' => 'P',
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['status' => 'inactive']);
    }
}
