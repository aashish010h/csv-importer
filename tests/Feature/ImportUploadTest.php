<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImportUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_upload_a_csv(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $file = UploadedFile::fake()->createWithContent(
            'customers.csv',
            "name,email,city\nAda,ada@example.com,London\n",
        );

        $this->actingAs($user)
            ->post('/imports', ['file' => $file])
            ->assertRedirect('/imports');

        $this->assertDatabaseHas('imports', [
            'user_id' => $user->id,
            'original_name' => 'customers.csv',
        ]);
    }

    public function test_other_file_types_are_rejected(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/imports', [
                'file' => UploadedFile::fake()->create('photo.png', 10, 'image/png'),
            ])
            ->assertSessionHasErrors('file');
    }

    public function test_guests_cannot_upload(): void
    {
        $this->post('/imports')->assertRedirect('/login');
    }
}
