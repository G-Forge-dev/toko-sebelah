<?php

namespace App\Models;

use App\Casts\Binary;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $store_id
 * @property string $name
 * @property int $price
 * @property int $stock
 * @property string $description
 * @property string|null $image_blob
 * @property string|null $image_mime
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Store $store
 */
#[Fillable(['store_id', 'name', 'price', 'stock', 'description', 'image_blob', 'image_mime'])]
#[Hidden(['image_blob'])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'image_blob' => Binary::class,
        ];
    }

    /**
     * @return HasMany<CartItem, $this>
     */
    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    /**
     * @return BelongsTo<Store, $this>
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function imageUrl(): string
    {
        return $this->image_blob === null
            ? asset('images/product-placeholder.svg')
            : route('products.image', $this);
    }
}
