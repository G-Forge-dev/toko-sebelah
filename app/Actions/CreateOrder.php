<?php

namespace App\Actions;

use App\Exceptions\InsufficientStockException;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CreateOrder
{
    /**
     * Create an order and take stock atomically.
     *
     * @param  Collection<int, CartItem>  $cartItems
     * @param  array{receiver_name: string, phone: string, address: string, city: string, postal_code: string}  $data
     *
     * @throws InsufficientStockException
     */
    public function handle(User $user, Collection $cartItems, array $data): Order
    {
        return DB::transaction(function () use ($user, $cartItems, $data): Order {
            $subtotal = 0;

            foreach ($cartItems as $cartItem) {
                $product = $cartItem->product;

                $affected = Product::query()
                    ->whereKey($product->id)
                    ->where('stock', '>=', $cartItem->qty)
                    ->decrement('stock', $cartItem->qty);

                if ($affected === 0) {
                    throw new InsufficientStockException($product->name);
                }

                $subtotal += $product->price * $cartItem->qty;
            }

            $shippingCost = (int) config('shop.shipping_flat_cost');

            $order = Order::create([
                ...$data,
                'code' => Order::generateCode(),
                'user_id' => $user->id,
                'subtotal' => $subtotal,
                'shipping_cost' => $shippingCost,
                'total' => $subtotal + $shippingCost,
                'status' => 'pending',
            ]);

            foreach ($cartItems as $cartItem) {
                $order->items()->create([
                    'product_id' => $cartItem->product_id,
                    'product_name' => $cartItem->product->name,
                    'price' => $cartItem->product->price,
                    'qty' => $cartItem->qty,
                ]);
            }

            $user->cartItems()->delete();

            return $order;
        });
    }
}
