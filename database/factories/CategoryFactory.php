<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class CategoryFactory extends Factory
{
    protected $model = Category::class;

    public function definition(): array
    {
        $categories = [
            ['name' => 'Technologie', 'icon' => '💻', 'description' => 'Projets technologiques innovants'],
            ['name' => 'Éducation', 'icon' => '📚', 'description' => 'Projets éducatifs et formation'],
            ['name' => 'Santé', 'icon' => '🏥', 'description' => 'Projets de santé et bien-être'],
            ['name' => 'Environnement', 'icon' => '🌱', 'description' => 'Projets écologiques et durables'],
            ['name' => 'Art & Culture', 'icon' => '🎨', 'description' => 'Projets artistiques et culturels'],
            ['name' => 'Agriculture', 'icon' => '🌾', 'description' => 'Projets agricoles et alimentaires'],
            ['name' => 'Entrepreneuriat', 'icon' => '🚀', 'description' => 'Projets entrepreneuriaux'],
            ['name' => 'Social', 'icon' => '🤝', 'description' => 'Projets à impact social'],
        ];

        static $index = 0;
        $category = $categories[$index % count($categories)];
        $index++;

        $name = $category['name'];

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => $category['description'],
            'icon' => $category['icon'],
            'is_active' => true,
        ];
    }
}
