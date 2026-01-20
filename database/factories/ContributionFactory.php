<?php

namespace Database\Factories;

use App\Models\Campaign;
use App\Models\Contribution;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ContributionFactory extends Factory
{
    protected $model = Contribution::class;

    public function definition(): array
    {
        $paymentMethods = ['mobile_money', 'card', 'bank_transfer'];
        $statuses = ['pending', 'completed', 'failed', 'refunded'];

        $messages = [
            'Bravo pour ce projet innovant!',
            'Je soutiens cette belle initiative.',
            'Bonne chance pour la réalisation!',
            'Heureux de contribuer à ce projet.',
            'Un projet qui mérite d\'être soutenu.',
            null,
            null, // Plus de chances d'avoir pas de message
        ];

        return [
            'user_id' => User::inRandomOrder()->first()?->id ?? User::factory(),
            'campaign_id' => Campaign::where('status', 'active')->inRandomOrder()->first()?->id ?? Campaign::factory()->active(),
            'amount' => $this->faker->randomElement([500, 1000, 2000, 5000, 10000, 20000, 50000]),
            'status' => $this->faker->randomElement($statuses),
            'payment_method' => $this->faker->randomElement($paymentMethods),
            'message' => $this->faker->randomElement($messages),
            'is_anonymous' => $this->faker->boolean(20), // 20% de chance d'être anonyme
        ];
    }

    /**
     * Indicate that the contribution is completed.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'completed',
        ]);
    }

    /**
     * Indicate that the contribution is pending.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'pending',
        ]);
    }

    /**
     * Indicate that the contribution is anonymous.
     */
    public function anonymous(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_anonymous' => true,
            'message' => null,
        ]);
    }
}
