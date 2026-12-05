<?php

namespace Database\Factories;

use App\Models\StoredFile;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<StoredFile>
 */
class StoredFileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $uuid = (string) Str::uuid();

        return [
            'uuid' => $uuid,
            'disk' => 'public',
            'path' => 'products/'.$uuid.'.jpg',
            'original_name' => 'product.jpg',
            'mime' => 'image/jpeg',
            'size' => 102400,
            'sha256' => hash('sha256', $uuid),
            'uploaded_by' => null,
        ];
    }
}
