<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Item extends Model
{
    protected $attributes = ['current_stock' => 0, 'minimum_stock' => 0, 'is_active' => true];

    protected $fillable = ['category_id', 'sku', 'name', 'unit', 'minimum_stock', 'is_active', 'image_path'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'current_stock' => 'integer', 'minimum_stock' => 'integer'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function counts(): HasMany
    {
        return $this->hasMany(StockCount::class);
    }

    public function uploadedPhotoPath(): ?string
    {
        return str_starts_with($this->image_path ?? '', 'item-photos/') ? $this->image_path : null;
    }

    public function photoUrl(): ?string
    {
        $uploadedPath = $this->uploadedPhotoPath();

        if ($uploadedPath !== null) {
            return route('items.photo', ['item' => $this, 'v' => basename($uploadedPath)]);
        }

        return config('item-photos.demo')[$this->image_path]['url'] ?? null;
    }

    public function stockStatus(): string
    {
        if ($this->current_stock === 0) {
            return 'out';
        }

        if ($this->current_stock <= $this->minimum_stock) {
            return 'low';
        }

        return 'healthy';
    }
}
