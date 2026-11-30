<?php

namespace Database\Factories;

use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $subtotal = fake()->numberBetween(2, 5) * 25000;
        $shippingCost = (int) config('shop.shipping_flat_cost');

        return [
            'code' => 'INV-'.now()->format('Ymd').'-'.fake()->unique()->numerify('####'),
            'user_id' => User::factory(),
            'receiver_name' => fake()->name(),
            'phone' => fake()->numerify('08##########'),
            'address' => fake()->streetAddress(),
            'city' => fake()->city(),
            'postal_code' => fake()->numerify('#####'),
            'subtotal' => $subtotal,
            'shipping_cost' => $shippingCost,
            'total' => $subtotal + $shippingCost,
            'status' => 'pending',
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'paid',
            'midtrans_transaction_id' => fake()->uuid(),
            'payment_type' => 'credit_card',
        ]);
    }

    public function failed(): static
    {
        return $this->paid()->state(fn (array $attributes) => [
            'status' => 'failed',
        ]);
    }

    public function expired(): static
    {
        return $this->paid()->state(fn (array $attributes) => [
            'status' => 'expired',
        ]);
    }
}
