<?php

/*
 * Copyright CWSPS154. All rights reserved.
 * @auth CWSPS154
 * @link  https://github.com/CWSPS154
 */

declare(strict_types=1);

namespace CWSPS154\MyGallery\Database\Factories;

use CWSPS154\MyGallery\Enums\PublishStatus;
use CWSPS154\MyGallery\Models\Gallery;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Gallery>
 */
class GalleryFactory extends Factory
{
    protected $model = Gallery::class;

    public function definition(): array
    {
        return [
            'title' => fake()->unique()->words(3, true),
            'date' => fake()->date(),
            'status' => PublishStatus::Draft,
        ];
    }

    public function draft(): static
    {
        return $this->state(['status' => PublishStatus::Draft]);
    }

    public function published(): static
    {
        return $this->state(['status' => PublishStatus::Published]);
    }
}
