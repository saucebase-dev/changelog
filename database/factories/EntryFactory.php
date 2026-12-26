<?php

namespace Modules\Changelog\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Changelog\Enums\EntryStatus;
use Modules\Changelog\Enums\EntryType;
use Modules\Changelog\Models\Entry;

/**
 * @extends Factory<Entry>
 */
class EntryFactory extends Factory
{
    protected $model = Entry::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => $this->faker->sentence(4, false),
            'content' => '<p>'.$this->faker->paragraph().'</p>',
            'type' => $this->faker->randomElement(EntryType::cases()),
            'status' => EntryStatus::Draft,
        ];
    }

    public function published(): static
    {
        return $this->state(['status' => EntryStatus::Published]);
    }
}
