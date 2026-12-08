<?php

namespace Database\Factories;

use App\Models\ResearchGroup;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ResearchGroup>
 */
class ResearchGroupFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true).' Research Team',
            'title' => fake()->sentence(8),
            'subject' => 'Thesis 1 / Capstone Research',
            'department' => 'College of Science and Information Technology',
            'theme' => 'Sustainable Ecology & Intelligent Systems',
            'objectives' => fake()->paragraph(),
            'phase' => 'proposal',
            'proposal_date' => now()->addDays(7),
            'paper_format' => 'thesis_5_chapter',
            'citation_style' => 'APA',
            'invite_code' => ResearchGroup::generateUniqueInviteCode(),
            'is_open_for_inclusion' => true,
            'created_by' => User::factory(),
        ];
    }
}
