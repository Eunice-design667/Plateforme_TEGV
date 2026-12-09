<?php

namespace Database\Factories;

use App\Enums\AnnouncementMediaType;
use App\Models\AnnouncementMedia;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<AnnouncementMedia>
 */
class AnnouncementMediaFactory extends Factory
{
    /**
     * Define the model's default state: a photo sent, not yet part of an information.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => AnnouncementMediaType::Image,
            'path' => 'informations/'.Str::uuid().'.jpg',
        ];
    }

    public function video(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => AnnouncementMediaType::Video,
            'path' => 'informations/'.Str::uuid().'.mp4',
        ]);
    }
}
