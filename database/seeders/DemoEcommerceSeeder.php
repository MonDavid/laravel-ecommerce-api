<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductImage;
use App\Models\Stock;
use App\Models\Supplier;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class DemoEcommerceSeeder extends Seeder
{
    public function run(): void
    {
        // -----------------------------
        // 1) Categories (with children)
        // -----------------------------
        $cats = [
            'Electronics' => ['Mobile Phones', 'Laptops', 'Headphones', 'Smart Home'],
            'Fashion'     => ['Men Clothing', 'Women Clothing', 'Shoes', 'Accessories'],
            'Home & Living' => ['Kitchen', 'Furniture', 'Decor'],
            'Beauty'      => ['Skincare', 'Makeup'],
            'Sports'      => ['Fitness', 'Outdoor'],
        ];

        $categoryMap = []; // slug => id

        foreach ($cats as $parentName => $children) {
            $parent = Category::firstOrCreate(
                ['slug' => Str::slug($parentName)],
                ['name' => $parentName, 'is_active' => true]
            );
            $categoryMap[$parent->slug] = $parent->id;

            foreach ($children as $childName) {
                $child = Category::firstOrCreate(
                    ['slug' => Str::slug($childName)],
                    ['name' => $childName, 'parent_id' => $parent->id, 'is_active' => true]
                );
                $categoryMap[$child->slug] = $child->id;
            }
        }

        $leafCategoryIds = Category::whereNotNull('parent_id')->pluck('id')->all();

        // -----------------------------
        // 2) Suppliers
        // -----------------------------
        Supplier::factory()->count(15)->create();
        $supplierIds = Supplier::pluck('id')->all();

        // -----------------------------
        // 3) Generate 100 Products
        // -----------------------------
        // Category-aware name pools + pricing ranges
        $catalog = [
            'mobile-phones' => [
                'names' => ['Nova X', 'Galaxy Pro', 'Pixelight', 'ZenPhone', 'Aurum One', 'Vibe Max'],
                'min' => 199, 'max' => 1499,
                'attrs' => ['Storage' => ['64GB','128GB','256GB','512GB'], 'Color' => ['Black','Silver','Blue','Red'], 'Warranty' => ['6 months','1 year','2 years']],
            ],
            'laptops' => [
                'names' => ['UltraBook', 'WorkMate', 'Creator Studio', 'AirLite', 'ProBook', 'GameCore'],
                'min' => 399, 'max' => 2999,
                'attrs' => ['RAM' => ['8GB','16GB','32GB'], 'Storage' => ['256GB SSD','512GB SSD','1TB SSD'], 'CPU' => ['i5','i7','Ryzen 5','Ryzen 7']],
            ],
            'headphones' => [
                'names' => ['SoundPulse', 'BassFlow', 'QuietWave', 'AeroPods', 'StudioBeat', 'Nimbus'],
                'min' => 19, 'max' => 499,
                'attrs' => ['Type' => ['In-ear','On-ear','Over-ear'], 'Connectivity' => ['Wired','Bluetooth'], 'Color' => ['Black','White','Blue']],
            ],
            'smart-home' => [
                'names' => ['SmartPlug', 'HomeCam', 'ThermoSense', 'DoorGuard', 'LightBar', 'HubMini'],
                'min' => 15, 'max' => 399,
                'attrs' => ['Compatibility' => ['Alexa','Google Home','HomeKit'], 'Warranty' => ['6 months','1 year']],
            ],
            'men-clothing' => [
                'names' => ['Oxford Shirt', 'Denim Jacket', 'Chino Pants', 'Classic Tee', 'Hoodie', 'Polo'],
                'min' => 8, 'max' => 180,
                'attrs' => ['Size' => ['S','M','L','XL'], 'Color' => ['Black','White','Navy','Olive'], 'Material' => ['Cotton','Polyester','Linen']],
            ],
            'women-clothing' => [
                'names' => ['Summer Dress', 'Blazer', 'Knit Sweater', 'Wide-Leg Pants', 'Midi Skirt', 'Blouse'],
                'min' => 10, 'max' => 220,
                'attrs' => ['Size' => ['XS','S','M','L'], 'Color' => ['Black','White','Beige','Red'], 'Material' => ['Cotton','Viscose','Wool blend']],
            ],
            'shoes' => [
                'names' => ['Runner', 'City Sneaker', 'Leather Loafer', 'Trail Boot', 'Slip-on', 'Court Classic'],
                'min' => 15, 'max' => 250,
                'attrs' => ['Size' => ['38','39','40','41','42','43','44'], 'Color' => ['Black','White','Brown'], 'Upper' => ['Leather','Mesh','Canvas']],
            ],
            'accessories' => [
                'names' => ['Leather Belt', 'Sunglasses', 'Wallet', 'Cap', 'Watch Strap', 'Backpack'],
                'min' => 5, 'max' => 180,
                'attrs' => ['Color' => ['Black','Brown','Tan','Navy'], 'Material' => ['Leather','Canvas','Metal'], 'Warranty' => ['No','6 months','1 year']],
            ],
            'kitchen' => [
                'names' => ['Chef Knife', 'Nonstick Pan', 'Coffee Grinder', 'Blender', 'Cutting Board', 'Food Scale'],
                'min' => 6, 'max' => 350,
                'attrs' => ['Material' => ['Steel','Aluminum','Wood','Plastic'], 'Warranty' => ['6 months','1 year','2 years']],
            ],
            'furniture' => [
                'names' => ['Dining Chair', 'Office Desk', 'Sofa', 'Bookshelf', 'Coffee Table', 'Bed Frame'],
                'min' => 25, 'max' => 2200,
                'attrs' => ['Material' => ['Wood','Metal','Fabric','MDF'], 'Color' => ['Oak','Walnut','Black','White'], 'Warranty' => ['1 year','2 years','3 years']],
            ],
            'decor' => [
                'names' => ['Wall Art', 'Vase', 'Rug', 'Lamp', 'Mirror', 'Throw Pillow'],
                'min' => 5, 'max' => 500,
                'attrs' => ['Color' => ['Black','White','Gold','Beige'], 'Material' => ['Glass','Ceramic','Fabric','Metal']],
            ],
            'skincare' => [
                'names' => ['Hydrating Serum', 'Daily Cleanser', 'Moisturizer', 'Sunscreen SPF50', 'Night Cream'],
                'min' => 4, 'max' => 120,
                'attrs' => ['Skin Type' => ['All','Oily','Dry','Combination'], 'Size' => ['30ml','50ml','100ml']],
            ],
            'makeup' => [
                'names' => ['Foundation', 'Lipstick', 'Mascara', 'Blush', 'Eyeshadow Palette'],
                'min' => 3, 'max' => 150,
                'attrs' => ['Shade' => ['Light','Medium','Tan','Deep'], 'Finish' => ['Matte','Dewy','Natural']],
            ],
            'fitness' => [
                'names' => ['Yoga Mat', 'Dumbbell Set', 'Resistance Bands', 'Kettlebell', 'Foam Roller'],
                'min' => 6, 'max' => 600,
                'attrs' => ['Level' => ['Beginner','Intermediate','Pro'], 'Color' => ['Black','Blue','Pink']],
            ],
            'outdoor' => [
                'names' => ['Camping Tent', 'Hiking Backpack', 'Thermal Bottle', 'Headlamp', 'Sleeping Bag'],
                'min' => 8, 'max' => 1200,
                'attrs' => ['Capacity' => ['1P','2P','4P'], 'Warranty' => ['1 year','2 years']],
            ],
        ];

        // pick only categories that exist in DB
        $available = [];
        foreach ($catalog as $slug => $meta) {
            $cat = Category::where('slug', $slug)->first();
            if ($cat) $available[$slug] = $meta + ['category_id' => $cat->id];
        }

        if (count($available) === 0) {
            // fallback: use any leaf categories if slugs differ
            $available = [
                'default' => [
                    'names' => ['Demo Product'],
                    'min' => 10,
                    'max' => 500,
                    'attrs' => ['Color' => ['Black','White'], 'Warranty' => ['6 months','1 year']],
                    'category_id' => Arr::random($leafCategoryIds),
                ],
            ];
        }

        // Clear old demo (optional): comment out if you don't want truncation
        // Product::query()->delete();

        for ($i = 1; $i <= 100; $i++) {
            $pickKey = array_rand($available);
            $meta = $available[$pickKey];

            $baseName = Arr::random($meta['names']);
            $brand = Arr::random(['Aurum','Nova','Zen','Prime','Vertex','Nimbus','Solace','Atlas','Lumen','Kairo']);
            $model = strtoupper(Str::random(2)) . '-' . rand(100, 999);

            $name = "{$brand} {$baseName} {$model}";
            $slug = Str::slug($name);

            $price = round(rand($meta['min'] * 100, $meta['max'] * 100) / 100, 2);
            $cost  = round($price * (rand(55, 85) / 100), 2);

            $product = Product::create([
                'name' => $name,
                'slug' => $slug . '-' . $i,
                'description' => $this->demoDescription($pickKey, $name),
                'price' => $price,
                'cost_price' => $cost,
                'category_id' => $meta['category_id'],
                'supplier_id' => Arr::random($supplierIds),
                'is_active' => rand(1, 100) <= 92,
                'is_featured' => rand(1, 100) <= 12,
            ]);

            // Stock (0–200, with some low-stock cases)
            Stock::updateOrCreate(
                ['product_id' => $product->id],
                ['quantity' => rand(0, 100) <= 10 ? rand(0, 5) : rand(5, 200)]
            );

            // Images (1–4)
            $imgCount = rand(1, 4);
            for ($k = 1; $k <= $imgCount; $k++) {
                ProductImage::create([
                    'product_id' => $product->id,
                    'image_path' => "products/{$product->id}/image_{$k}.jpg",
                    'is_primary' => $k === 1,
                ]);
            }

            // Attributes (2–5) category-aware
            $attrs = $meta['attrs'];
            $attrKeys = array_keys($attrs);
            shuffle($attrKeys);

            $take = rand(2, min(5, count($attrKeys)));
            foreach (array_slice($attrKeys, 0, $take) as $attrName) {
                ProductAttribute::create([
                    'product_id' => $product->id,
                    'name' => $attrName,
                    'value' => Arr::random($attrs[$attrName]),
                ]);
            }
        }
    }

    private function demoDescription(string $type, string $name): string
    {
        $lines = [
            "{$name} is designed for everyday performance and reliability.",
            "Built with quality materials and tested for durability.",
            "Great value for its category, ideal for home or professional use.",
        ];

        if (in_array($type, ['mobile-phones','laptops','headphones','smart-home'], true)) {
            $lines[] = "Modern design, efficient power usage, and smooth user experience.";
        }

        if (in_array($type, ['kitchen','furniture','decor'], true)) {
            $lines[] = "Made to fit modern interiors with practical functionality.";
        }

        if (in_array($type, ['men-clothing','women-clothing','shoes','accessories'], true)) {
            $lines[] = "Comfort-focused fit with a clean, versatile look.";
        }

        return implode("\n", $lines);
    }
}
