<?php

namespace Database\Seeders;

use App\Enums\CategorySegment;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $unitPiece = Unit::query()->updateOrCreate(['title' => 'عدد'], ['symbol' => 'pcs', 'is_active' => true]);
        $unitPack50 = Unit::query()->updateOrCreate(['title' => 'بسته ۵۰ تایی'], ['symbol' => 'pack50', 'is_active' => true]);
        $unitCarton = Unit::query()->updateOrCreate(['title' => 'کارتن'], ['symbol' => 'ctn', 'is_active' => true]);
        $unitKg = Unit::query()->updateOrCreate(['title' => 'کیلوگرم'], ['symbol' => 'kg', 'is_active' => true]);

        $hexBoltsRoot = Category::query()->updateOrCreate(
            ['slug' => 'hex-bolts'],
            [
                'parent_id' => null,
                'segment' => CategorySegment::Industrial,
                'title' => 'پیچ‌های شش‌گوش صنعتی',
                'display_order' => 1,
                'is_active' => true,
            ]
        );

        $din933 = Category::query()->updateOrCreate(
            ['slug' => 'din-933-full-thread'],
            [
                'parent_id' => $hexBoltsRoot->id,
                'segment' => CategorySegment::Industrial,
                'title' => 'پیچ تمام‌رزوه DIN 933',
                'display_order' => 1,
                'is_active' => true,
            ]
        );

        $nutsRoot = Category::query()->updateOrCreate(
            ['slug' => 'industrial-nuts'],
            [
                'parent_id' => null,
                'segment' => CategorySegment::Industrial,
                'title' => 'مهره و واشر صنعتی',
                'display_order' => 2,
                'is_active' => true,
            ]
        );

        $autoRoot = Category::query()->updateOrCreate(
            ['slug' => 'automotive-fasteners'],
            [
                'parent_id' => null,
                'segment' => CategorySegment::Automotive,
                'title' => 'پیچ و مهره خودرویی',
                'display_order' => 3,
                'is_active' => true,
            ]
        );

        $wheelStuds = Category::query()->updateOrCreate(
            ['slug' => 'wheel-bolts-nuts'],
            [
                'parent_id' => $autoRoot->id,
                'segment' => CategorySegment::Automotive,
                'title' => 'پیچ و مهره چرخ خودرو',
                'display_order' => 1,
                'is_active' => true,
            ]
        );

        $products = [
            [
                'slug' => 'bolt-din933-m10x40-g88',
                'code' => '4018',
                'name' => 'پیچ شش‌گوش تمام‌رزوه M10x40 گرید 8.8',
                'description' => 'پیچ فولادی خشکه مقاوم در برابر تنش برشی مطابق استاندارد DIN 933.',
                'specs' => [
                    'standard' => 'DIN 933',
                    'diameter' => 'M10',
                    'length' => '40mm',
                    'thread_pitch' => '1.5mm',
                    'grade' => '8.8',
                    'coating' => 'گالوانیزه گرم',
                ],
                'categories' => [
                    $din933->id => ['is_primary' => true],
                    $hexBoltsRoot->id => ['is_primary' => false],
                ],
                'units' => [
                    $unitPiece->id => ['is_default' => true, 'conversion_rate' => 1],
                    $unitPack50->id => ['is_default' => false, 'conversion_rate' => 50],
                    $unitKg->id => ['is_default' => false, 'conversion_rate' => 28],
                ],
            ],
            [
                'slug' => 'nut-din934-m10-g8',
                'code' => '4032',
                'name' => 'مهره شش‌گوش M10 کلاس 8',
                'description' => 'مهره استاندارد صنعتی مطابق DIN 934 مناسب اتصالات سازه‌ای.',
                'specs' => [
                    'standard' => 'DIN 934',
                    'diameter' => 'M10',
                    'grade' => '8',
                    'coating' => 'داکرومات',
                ],
                'categories' => [
                    $nutsRoot->id => ['is_primary' => true],
                ],
                'units' => [
                    $unitPack50->id => ['is_default' => true, 'conversion_rate' => 50],
                    $unitCarton->id => ['is_default' => false, 'conversion_rate' => 500],
                ],
            ],
            [
                'slug' => 'wheel-bolt-peugeot-405-samand',
                'code' => 'AUTO-405-WB',
                'name' => 'پیچ چرخ پژو 405 و سمند',
                'description' => 'پیچ چرخ فولادی عملیات حرارتی‌شده با پوشش گالوانیزه مقاوم در برابر خوردگی.',
                'specs' => [
                    'diameter' => 'M12',
                    'thread_pitch' => '1.25mm',
                    'grade' => '10.9',
                    'vehicle_model' => 'پژو 405',
                ],
                'categories' => [
                    $wheelStuds->id => ['is_primary' => true],
                ],
                'units' => [
                    $unitPiece->id => ['is_default' => true, 'conversion_rate' => 1],
                    $unitCarton->id => ['is_default' => false, 'conversion_rate' => 100],
                ],
            ],
            [
                'slug' => 'wheel-nut-pride',
                'code' => 'AUTO-PRD-WN',
                'name' => 'مهره چرخ پراید سر بسته آبکاری کروم',
                'description' => 'مهره چرخ خودرویی مخصوص رینگ‌های پراید و تیبا.',
                'specs' => [
                    'diameter' => 'M12',
                    'thread_pitch' => '1.5mm',
                    'grade' => '10',
                    'vehicle_model' => 'پراید',
                ],
                'categories' => [
                    $wheelStuds->id => ['is_primary' => true],
                ],
                'units' => [
                    $unitPiece->id => ['is_default' => true, 'conversion_rate' => 1],
                    $unitPack50->id => ['is_default' => false, 'conversion_rate' => 50],
                ],
            ],
        ];

        foreach ($products as $item) {
            $units = $item['units'];
            $categories = $item['categories'];
            unset($item['units'], $item['categories']);

            $product = Product::query()->updateOrCreate(
                ['slug' => $item['slug']],
                array_merge($item, ['is_active' => true]),
            );

            $product->categories()->sync($categories);
            $product->units()->sync($units);
        }
    }
}
