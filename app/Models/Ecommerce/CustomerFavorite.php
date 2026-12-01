<?php

namespace App\Models\Ecommerce;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use App\Models\Ecommerce\{
    Product
};

class CustomerFavorite extends Model
{
    use HasFactory;

    private static $favoriteCache = [];

    protected $fillable = ['product_id', 'customer_id'];

    public static function warmForProducts($productIds, $customerId = null): void
    {
        $customerId = $customerId ?? auth()->id();
        $productIds = collect($productIds)->filter()->unique()->values();

        if (!$customerId || $productIds->isEmpty()) {
            return;
        }

        $favorites = self::where('customer_id', $customerId)
            ->whereIn('product_id', $productIds)
            ->get()
            ->keyBy('product_id');

        foreach ($productIds as $productId) {
            self::$favoriteCache[$customerId.':'.$productId] = $favorites->get($productId);
        }
    }

    public static function isFavorite($product_id){
        $customerId = auth()->id();

        if (!$customerId) {
            return null;
        }

        $cacheKey = $customerId.':'.$product_id;
        if (array_key_exists($cacheKey, self::$favoriteCache)) {
            return self::$favoriteCache[$cacheKey];
        }

        return self::$favoriteCache[$cacheKey] = self::where('product_id', $product_id)
            ->where('customer_id', $customerId)
            ->first();
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

}
