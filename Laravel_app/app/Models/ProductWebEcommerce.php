<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductWebEcommerce extends Model
{
    /** @use HasFactory<\Database\Factories\ProductWebEcommerceFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'product_id',
        'category_web_ecommerce_id',
        'is_active',
        'link',
        'seo_title',
        'seo_description',
        'sale_price',
        'offer_price',
        'sale_price_start',
        'sale_price_end',
        'item_group_id',
    ];

    protected $casts = [
        'is_active'              => 'boolean',
        'sale_price'             => 'decimal:2',
        'offer_price'            => 'decimal:2',
        'sale_price_start'       => 'datetime',
        'sale_price_end'         => 'datetime',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function category()
    {
        return $this->belongsTo(CategoryWebEcommerce::class, 'category_web_ecommerce_id');
    }
}
