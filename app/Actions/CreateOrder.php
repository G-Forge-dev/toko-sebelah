<?php

namespace App\Actions;

use App\Exceptions\InsufficientStockException;
use App\Models\CartItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CreateOrder
{
    /**
     * Create one payment with one order per store and take stock atomically.
     *
     * @param  Collection<int, CartItem>  $cartItems
     * @param  array{receiver_name: string, phone: string, address: string, city: string, postal_code: string}  $data
     *
     * @throws InsufficientStockException
     */
    public function handle(User $user, Collection $cartItems, array $data): Payment
    {
        return DB::transaction(function () use ($user, $cartItems, $data): Payment {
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
            $groups = $cartItems->groupBy(fn (CartItem $cartItem): int => $cartItem->product->store_id);

            $payment = Payment::create([
                ...$data,
                'code' => Payment::generateCode(),
                'user_id' => $user->id,
                'subtotal' => $subtotal,
                'shipping_cost' => $shippingCost * $groups->count(),
                'total' => $subtotal + ($shippingCost * $groups->count()),
                'status' => 'pending',
            ]);

            foreach ($groups as $items) {
                $storeSubtotal = $items->sum(fn (CartItem $cartItem): int => $cartItem->product->price * $cartItem->qty);

                $order = $payment->orders()->create([
                    'store_id' => $items->first()->product->store_id,
                    'subtotal' => $storeSubtotal,
                    'shipping_cost' => $shippingCost,
                    'total' => $storeSubtotal + $shippingCost,
                    'status' => 'pending',
                ]);

                foreach ($items as $cartItem) {
                    $order->items()->create([
                        'product_id' => $cartItem->product_id,
                        'product_name' => $cartItem->product->name,
                        'price' => $cartItem->product->price,
                        'qty' => $cartItem->qty,
                    ]);
                }
            }

            $user->cartItems()->delete();

            return $payment;
        });
    }
}
