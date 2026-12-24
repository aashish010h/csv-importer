<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/imports')->assertRedirect('/login');
    }

    public function test_the_demo_user_can_log_in(): void
    {
        config(['demo.enabled' => true]);
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 1);
        $this->post('/login', ['email' => 'demo@example.com', 'password' => 'password'])
            ->assertRedirect('/imports');
        $this->assertAuthenticated();
    }

    public function test_registration_is_gone(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_login_is_rate_limited(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 6; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong']);
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_uploads_are_rate_limited(): void
    {
        Storage::fake('local');
        Queue::fake();
        $this->actingAs(User::factory()->create());

        for ($i = 0; $i < 6; $i++) {
            $this->post('/imports', [
                'file' => UploadedFile::fake()->createWithContent('a.csv', "name,email\n"),
            ]);
        }

        $this->assertDatabaseCount('imports', 5);
    }
}
