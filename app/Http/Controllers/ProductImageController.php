<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Response;

class ProductImageController extends Controller
{
    public function __invoke(Product $product): Response
    {
        abort_if($product->image_blob === null, 404);

        return response($product->image_blob, 200, [
            'Content-Type' => $product->image_mime ?? 'image/jpeg',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
