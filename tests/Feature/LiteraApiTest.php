<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LiteraApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_user_can_register_and_login(): void
    {
        $registerRes = $this->postJson('/api/v1/auth/register', [
            'name' => 'Alice Test',
            'email' => 'alice@test.com',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
            'role' => 'contributor',
        ]);

        $registerRes->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['user', 'token', 'token_type']]);

        $loginRes = $this->postJson('/api/v1/auth/login', [
            'email' => 'alice@test.com',
            'password' => 'secret1234',
        ]);

        $loginRes->assertStatus(200)
            ->assertJsonPath('success', true);

        $token = $loginRes->json('data.token');

        $meRes = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/auth/me');

        $meRes->assertStatus(200)
            ->assertJsonPath('data.email', 'alice@test.com');
    }

    public function test_contributor_can_upload_book_and_status_is_pending(): void
    {
        $contributor = User::factory()->create([
            'role' => User::ROLE_CONTRIBUTOR,
        ]);

        $token = $contributor->createToken('test')->plainTextToken;

        $file = UploadedFile::fake()->create('sample.pdf', 100, 'application/pdf');
        $cover = UploadedFile::fake()->image('cover.jpg');

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/contributor/books', [
                'title' => 'Sample Community E-book',
                'author' => 'Author A',
                'synopsis' => 'Test Synopsis',
                'cover_image' => $cover,
                'book_file' => $file,
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'pending');

        $this->assertDatabaseHas('books', [
            'title' => 'Sample Community E-book',
            'status' => 'pending',
        ]);
    }

    public function test_secure_download_requires_authentication(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        Storage::disk('local')->put('ebooks/test.pdf', '%PDF dummy');

        $book = Book::create([
            'user_id' => $admin->id,
            'title' => 'Approved E-book',
            'author' => 'Some Author',
            'file_path' => 'ebooks/test.pdf',
            'status' => Book::STATUS_APPROVED,
        ]);

        // Unauthenticated access must fail
        $unauthRes = $this->getJson("/api/v1/books/{$book->id}/download");
        $unauthRes->assertStatus(401);

        // Authenticated access succeeds
        $user = User::factory()->create(['role' => User::ROLE_USER]);
        $token = $user->createToken('test')->plainTextToken;

        $authRes = $this->withHeader('Authorization', 'Bearer '.$token)
            ->get("/api/v1/books/{$book->id}/download");

        $authRes->assertStatus(200)
            ->assertHeader('Content-Disposition', 'attachment; filename=test.pdf');
    }

    public function test_reading_tracker_sync_and_list(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_USER]);
        $token = $user->createToken('test')->plainTextToken;

        $book = Book::create([
            'user_id' => $user->id,
            'title' => 'Test Book',
            'author' => 'Author',
            'file_path' => 'ebooks/test.pdf',
            'status' => Book::STATUS_APPROVED,
        ]);

        $syncRes = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/progress', [
                'book_id' => $book->id,
                'last_page' => 12,
                'percentage' => 25.5,
                'status' => 'Reading',
            ]);

        $syncRes->assertStatus(200)
            ->assertJsonPath('data.last_page', 12)
            ->assertJsonPath('data.percentage', 25.5);

        $listRes = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/progress');

        $listRes->assertStatus(200)
            ->assertJsonStructure(['data' => ['reading', 'finished', 'on_hold', 'all']]);
    }

    public function test_admin_moderation_and_permissions(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_USER]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $book = Book::create([
            'user_id' => $user->id,
            'title' => 'Pending Book',
            'author' => 'Author',
            'file_path' => 'ebooks/test.pdf',
            'status' => Book::STATUS_PENDING,
        ]);

        $userToken = $user->createToken('user-token')->plainTextToken;
        $adminToken = $admin->createToken('admin-token')->plainTextToken;

        // Normal user forbidden
        $forbiddenRes = $this->withToken($userToken)
            ->putJson("/api/v1/admin/books/{$book->id}/moderate", [
                'status' => 'approved',
            ]);
        $forbiddenRes->assertStatus(403);

        // Reset auth guard between requests to prevent cached user state
        auth()->forgetGuards();

        // Admin approved
        $adminRes = $this->withToken($adminToken)
            ->putJson("/api/v1/admin/books/{$book->id}/moderate", [
                'status' => 'approved',
            ]);
        $adminRes->assertStatus(200)
            ->assertJsonPath('data.status', 'approved');
    }
}
