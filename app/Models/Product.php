<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    /** Stock at or below this count is considered "low". */
    public const LOW_STOCK_THRESHOLD = 10;

    protected $fillable = [
        'category_id',
        'name',
        'sku',
        'description',
        'price',
        'stock',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'stock' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function suppliers(): BelongsToMany
    {
        return $this->belongsToMany(Supplier::class)->withTimestamps();
    }

    /**
     * Accessor: "$1,234.50" representation of the price.
     */
    protected function formattedPrice(): Attribute
    {
        return Attribute::get(fn () => '$'.number_format((float) $this->price, 2));
    }

    /**
     * Canonical SKU form: trimmed and uppercased.
     */
    public static function normalizeSku(string $value): string
    {
        return strtoupper(trim($value));
    }

    /**
     * Mutator: SKUs are always stored in canonical form.
     */
    protected function sku(): Attribute
    {
        return Attribute::set(fn (string $value) => self::normalizeSku($value));
    }

    /**
     * Accessor: out_of_stock (0), low (1..threshold), in_stock (> threshold).
     */
    protected function stockLevel(): Attribute
    {
        return Attribute::get(fn () => match (true) {
            $this->stock === 0 => 'out_of_stock',
            $this->stock <= self::LOW_STOCK_THRESHOLD => 'low',
            default => 'in_stock',
        });
    }

    /**
     * Scope: apply the index filters. Presence checks are explicit so
     * legitimate values like '0' still filter.
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when(($filters['search'] ?? '') !== '',
                fn (Builder $q) => $q->where(fn (Builder $inner) => $inner
                    ->where('name', 'like', '%'.$filters['search'].'%')
                    ->orWhere('sku', 'like', '%'.$filters['search'].'%')))
            ->when(isset($filters['category_id']),
                fn (Builder $q) => $q->where('category_id', $filters['category_id']))
            ->when(isset($filters['min_price']),
                fn (Builder $q) => $q->where('price', '>=', $filters['min_price']))
            ->when(isset($filters['max_price']),
                fn (Builder $q) => $q->where('price', '<=', $filters['max_price']))
            ->when($filters['stock_level'] ?? null, fn (Builder $q, $level) => match ($level) {
                'out_of_stock' => $q->where('stock', 0),
                'low' => $q->whereBetween('stock', [1, self::LOW_STOCK_THRESHOLD]),
                'in_stock' => $q->where('stock', '>', self::LOW_STOCK_THRESHOLD),
                default => $q,
            });
    }
}
