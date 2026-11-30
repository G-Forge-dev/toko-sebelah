<?php

namespace App\Models;

use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $code
 * @property int $user_id
 * @property string $receiver_name
 * @property string $phone
 * @property string $address
 * @property string $city
 * @property string $postal_code
 * @property int $subtotal
 * @property int $shipping_cost
 * @property int $total
 * @property string $status
 * @property string|null $midtrans_transaction_id
 * @property string|null $payment_type
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property User $user
 */
#[Fillable([
    'code',
    'user_id',
    'receiver_name',
    'phone',
    'address',
    'city',
    'postal_code',
    'subtotal',
    'shipping_cost',
    'total',
    'status',
    'midtrans_transaction_id',
    'payment_type',
])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public static function generateCode(): string
    {
        do {
            $code = 'INV-'.now()->format('Ymd').'-'.Str::upper(Str::random(4));
        } while (static::query()->where('code', $code)->exists());

        return $code;
    }
}
