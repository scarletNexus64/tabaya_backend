<?php

namespace Database\Factories;

use App\Models\Campaign;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class CampaignFactory extends Factory
{
    protected $model = Campaign::class;

    public function definition(): array
    {
        $title = $this->faker->sentence(6);
        $goalAmount = $this->faker->numberBetween(1000, 100000);
        $currentAmount = $this->faker->numberBetween(0, $goalAmount);
        $startDate = $this->faker->dateTimeBetween('-2 months', 'now');
        $endDate = $this->faker->dateTimeBetween('now', '+3 months');

        $statuses = ['pending', 'active', 'completed', 'cancelled'];
        $status = $this->faker->randomElement($statuses);

        return [
            'user_id' => User::where('role', 'project_owner')->inRandomOrder()->first()?->id ?? User::factory(),
            'category_id' => Category::inRandomOrder()->first()?->id ?? Category::factory(),
            'title' => $title,
            'slug' => Str::slug($title),
            'description' => $this->faker->paragraphs(5, true),
            'goal_amount' => $goalAmount,
            'current_amount' => $status === 'active' ? $currentAmount : 0,
            'contributors_count' => $status === 'active' ? $this->faker->numberBetween(0, 100) : 0,
            'image' => 'https://picsum.photos/seed/' . $this->faker->numberBetween(1, 1000) . '/800/600',
            'media' => null,
            'status' => $status,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'admin_notes' => null,
        ];
    }

    /**
     * Indicate that the campaign is active.
     */
    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'active',
            'current_amount' => $this->faker->numberBetween(100, $attributes['goal_amount']),
            'contributors_count' => $this->faker->numberBetween(5, 100),
        ]);
    }

    /**
     * Indicate that the campaign is pending.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'pending',
            'current_amount' => 0,
            'contributors_count' => 0,
        ]);
    }

    /**
     * Indicate that the campaign is completed.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'completed',
            'current_amount' => $attributes['goal_amount'],
            'contributors_count' => $this->faker->numberBetween(50, 200),
        ]);
    }
}
