<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\Shop;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Order> */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'shop_id' => Shop::factory(),
            'external_id' => fake()->unique()->numerify('ORD-######'),
            'status' => 'new',
            'customer_name' => fake()->name(),
            'country' => 'RS',
        ];
    }
}
