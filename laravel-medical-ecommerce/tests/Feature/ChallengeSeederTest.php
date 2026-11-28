<?php

namespace Tests\Feature;

use App\Models\Challenge;
use App\Models\User;
use Database\Seeders\ChallengeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ChallengeSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_seeds_a_complete_challenge_catalog_without_duplicates(): void
    {
        $doctor = User::factory()->create();
        $doctor->assignRole(Role::firstOrCreate(['name' => 'doctor']));

        $this->seed(ChallengeSeeder::class);
        $this->seed(ChallengeSeeder::class);

        $this->assertDatabaseCount('challenges', 3);
        $this->assertDatabaseCount('challenge_tasks', 14);
        $this->assertDatabaseCount('challenge_messages', 3);

        $active = Challenge::where('status', 'active')->firstOrFail();
        $this->assertSame($doctor->id, $active->doctor_id);
        $this->assertCount(4, $active->tasks);
        $this->assertTrue($active->messages()->where('is_pinned', true)->exists());

        $this->assertDatabaseHas('challenges', [
            'title_en' => 'Acne Control Challenge - 6 Weeks',
            'status' => 'open',
        ]);
    }
}
