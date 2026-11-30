<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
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

    /**
     * Add snapshot items to the order.
     */
    public function withItems(int $count = 1): static
    {
        return $this->has(OrderItem::factory()->count($count), 'items');
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'paid',
            'midtrans_transaction_id' => fake()->uuid(),
            'payment_type' => 'credit_card',
        ]);
    }

    public function shipped(): static
    {
        return $this->paid()->state(fn (array $attributes) => [
            'status' => 'shipped',
        ]);
    }

    public function completed(): static
    {
        return $this->shipped()->state(fn (array $attributes) => [
            'status' => 'completed',
        ]);
    }
}
