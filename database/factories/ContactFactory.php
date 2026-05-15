<?php

namespace Database\Factories;

use App\Models\Contact;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Contact>
 */
class ContactFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Contact::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'phone_number' => $this->faker->phoneNumber(),
            'secondary_phone' => null,
            'whatsapp_id' => null,
            'name' => $this->faker->name(),
            'email' => $this->faker->unique()->safeEmail(),
            'sensitivity_level' => 'normal',
            'engagement_mode' => 'default',
            'metadata' => [],
            'social_handles' => [],
            'preferences' => [],
            'character_traits' => [],
            'events' => [],
            'is_blocked' => false,
            'notifications_muted' => false,
            'memories' => [],
            'rules' => [],
            'notes' => [],
        ];
    }

    /**
     * Indicate that the contact should have a specific phone number.
     */
    public function withPhone(string $phone): static
    {
        return $this->state(fn (array $attributes) => [
            'phone_number' => $phone,
        ]);
    }

    /**
     * Indicate that the contact should be blocked.
     */
    public function blocked(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_blocked' => true,
        ]);
    }

    /**
     * Indicate that the contact should have a WhatsApp ID.
     */
    public function withWhatsapp(string $whatsappId): static
    {
        return $this->state(fn (array $attributes) => [
            'whatsapp_id' => $whatsappId,
        ]);
    }
}