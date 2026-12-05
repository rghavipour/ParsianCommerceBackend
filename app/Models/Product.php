<?php

namespace App\Models;

use App\Support\Text\PersianNormalizer;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

#[Fillable([
    'code',
    'name',
    'slug',
    'specs',
    'description',
    'image_file_id',
    'is_active',
])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return BelongsToMany<Category, $this>
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'category_product')
            ->withPivot('is_primary')
            ->orderByPivot('is_primary', 'desc');
    }

    /**
     * @return BelongsTo<StoredFile, $this>
     */
    public function imageFile(): BelongsTo
    {
        return $this->belongsTo(StoredFile::class, 'image_file_id');
    }

    /**
     * @return BelongsToMany<StoredFile, $this>
     */
    public function files(): BelongsToMany
    {
        return $this->belongsToMany(StoredFile::class, 'product_files', 'product_id', 'file_id')
            ->withPivot(['collection', 'display_order'])
            ->orderByPivot('display_order');
    }

    /**
     * @return BelongsToMany<Unit, $this>
     */
    public function units(): BelongsToMany
    {
        return $this->belongsToMany(Unit::class, 'product_unit')
            ->withPivot(['is_default', 'conversion_rate'])
            ->orderByPivot('is_default', 'desc');
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('products.is_active', true);
    }

    /**
     * Filter products by name or code with Persian/Arabic normalization.
     *
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $normalized = PersianNormalizer::normalize($term);

        if ($normalized === null) {
            return $query;
        }

        $operator = DB::getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
        $pattern = '%'.addcslashes($normalized, '%_\\').'%';

        return $query->where(function (Builder $subQuery) use ($operator, $pattern): void {
            $subQuery
                ->where('products.name', $operator, $pattern)
                ->orWhere('products.code', $operator, $pattern);
        });
    }

    /**
     * Filter products by dynamic JSONB spec key/value pairs (e.g., spec[grade]=8.8).
     *
     * @param  Builder<Product>  $query
     * @param  array<string, string>  $specs
     * @return Builder<Product>
     */
    public function scopeFilterSpecs(Builder $query, array $specs): Builder
    {
        foreach ($specs as $key => $value) {
            if (! is_string($key) || ! preg_match('/^[a-zA-Z0-9_]+$/', $key)) {
                continue;
            }

            $normalizedValue = PersianNormalizer::normalize((string) $value);

            if ($normalizedValue === null) {
                continue;
            }

            if (DB::getDriverName() === 'pgsql') {
                $query->whereRaw('specs @> ?::jsonb', [
                    json_encode([$key => $normalizedValue], JSON_UNESCAPED_UNICODE),
                ]);
            } else {
                $query->where('products.specs->'.$key, $normalizedValue);
            }
        }

        return $query;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'specs' => 'array',
            'is_active' => 'boolean',
        ];
    }
}
