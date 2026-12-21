<?php

namespace Modules\Contact\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Contact\Models\Contact;

/**
 * @extends Factory<Contact>
 */
class ContactFactory extends Factory
{
    protected $model = Contact::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'contact_number' => '9876543210',
            'content' => fake()->paragraph(),
            'type' => Contact::TYPE_CONTACT,
            'is_read' => config('core.no'),
        ];
    }

    public function suggestion(): static
    {
        return $this->state(['type' => Contact::TYPE_SUGGESTION]);
    }

    public function read(): static
    {
        return $this->state(['is_read' => config('core.yes'), 'read_at' => now()]);
    }
}
