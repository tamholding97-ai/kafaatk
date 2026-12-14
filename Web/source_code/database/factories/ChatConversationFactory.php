<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\AiAssistant\Models\ChatConversation;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\Modules\AiAssistant\Models\ChatConversation>
 */
class ChatConversationFactory extends Factory
{
    protected $model = ChatConversation::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => \App\Models\User::factory(),
            'title' => fake()->sentence(3),
            'context_filters' => [],
            'conversation_merkle_root' => null,
            'embedding_merkle_root' => null,
        ];
    }
}
