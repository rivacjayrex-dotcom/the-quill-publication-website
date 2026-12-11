<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_api_returns_only_published_articles_and_sections(): void
    {
        $this->seed();
        $author = User::create([
            'name' => 'Campus Writer',
            'email' => 'api-writer@example.com',
            'password' => 'a-unique-password',
            'role' => 'writer',
        ]);
        $section = Section::where('slug', 'campus-news')->firstOrFail();
        Article::create([
            'author_id' => $author->id,
            'section_id' => $section->id,
            'status' => 'published',
            'title' => 'Public API story',
            'slug' => 'public-api-story',
            'body' => 'This published story is visible through the REST API.',
            'published_at' => now()->subMinute(),
        ]);
        Article::create([
            'author_id' => $author->id,
            'section_id' => $section->id,
            'status' => 'draft',
            'title' => 'Private API draft',
            'slug' => 'private-api-draft',
            'body' => 'This draft must not be visible through public API routes.',
        ]);

        $this->getJson('/api/v1/articles?section=campus-news')
            ->assertOk()
            ->assertJsonPath('data.0.title', 'Public API story')
            ->assertJsonPath('data.0.section.slug', 'campus-news')
            ->assertJsonPath('data.0.author.name', 'Campus Writer')
            ->assertJsonMissing(['title' => 'Private API draft']);

        $this->getJson('/api/v1/articles/private-api-draft')->assertNotFound();
        $this->getJson('/api/v1/sections')
            ->assertOk()
            ->assertJsonPath('data.0.slug', 'campus-news')
            ->assertJsonPath('data.5.slug', 'comics');
    }

    public function test_staff_api_requires_a_valid_staff_token(): void
    {
        $this->seed();
        $this->getJson('/api/v1/staff/articles')->assertUnauthorized();

        $moderator = User::create([
            'name' => 'API Moderator',
            'email' => 'token-moderator@example.com',
            'password' => Hash::make('a-unique-password'),
            'role' => 'moderator',
        ]);

        $this->postJson('/api/v1/tokens', [
            'email' => $moderator->email,
            'password' => 'wrong-password',
            'device_name' => 'test-client',
        ])->assertUnauthorized();

        $tokenResponse = $this->postJson('/api/v1/tokens', [
            'email' => $moderator->email,
            'password' => 'a-unique-password',
            'device_name' => 'test-client',
        ])->assertCreated()
            ->assertJsonPath('token_type', 'Bearer');

        $token = $tokenResponse->json('access_token');

        $this->withToken($token)
            ->getJson('/api/v1/staff/articles')
            ->assertOk();
    }

    public function test_staff_api_rejects_legacy_roles(): void
    {
        $this->seed();
        $legacyWriter = User::create([
            'name' => 'Legacy Writer',
            'email' => 'legacy-writer@example.com',
            'password' => 'a-unique-password',
            'role' => 'writer',
        ]);

        $this->postJson('/api/v1/tokens', [
            'email' => $legacyWriter->email,
            'password' => 'a-unique-password',
            'device_name' => 'test-client',
        ])->assertUnauthorized();

        $this->actingAs($legacyWriter, 'sanctum')
            ->getJson('/api/v1/staff/articles')
            ->assertForbidden();
    }

    public function test_moderators_can_create_and_publish_stories(): void
    {
        $this->seed();
        $moderator = User::create([
            'name' => 'API Moderator',
            'email' => 'workflow-moderator@example.com',
            'password' => 'a-unique-password',
            'role' => 'moderator',
        ]);
        $section = Section::where('slug', 'campus-news')->firstOrFail();
        $payload = [
            'title' => 'A story submitted by API',
            'section_id' => $section->id,
            'body' => 'A moderator submits this story for editorial review through the API.',
            'status' => 'review',
            'tags' => ['campus', 'student life'],
        ];

        $this->actingAs($moderator, 'sanctum')
            ->postJson('/api/v1/staff/articles', $payload)
            ->assertCreated()
            ->assertJsonPath('data.status', 'review')
            ->assertJsonPath('data.tags.0.name', 'campus');

        $this->assertDatabaseHas('articles', [
            'slug' => 'a-story-submitted-by-api',
            'status' => 'review',
            'author_id' => $moderator->id,
        ]);
        $this->assertDatabaseCount('tags', 2);

        $this->actingAs($moderator, 'sanctum')
            ->postJson('/api/v1/staff/articles', array_merge($payload, [
                'title' => 'A story published by the moderator',
                'status' => 'published',
            ]))
            ->assertCreated()
            ->assertJsonPath('data.status', 'published');

        $this->assertDatabaseHas('articles', [
            'slug' => 'a-story-published-by-the-moderator',
            'status' => 'published',
        ]);
    }

    public function test_staff_api_accepts_photo_uploads_and_returns_ordered_credits(): void
    {
        $this->seed();
        Storage::fake('public');
        $moderator = User::create([
            'name' => 'API Moderator',
            'email' => 'api-photo-moderator@example.com',
            'password' => 'a-unique-password',
            'role' => 'moderator',
        ]);
        $section = Section::where('slug', 'campus-news')->firstOrFail();

        $response = $this->actingAs($moderator, 'sanctum')
            ->post('/api/v1/staff/articles', [
                'title' => 'An API photo story',
                'section_id' => $section->id,
                'body' => 'The API accepts a featured photo and ordered contributor credits.',
                'status' => 'published',
                'featured_image' => UploadedFile::fake()->image('api-photo.jpg'),
                'credits' => [
                    'words-by' => 'API Writer',
                    'photojournalists' => 'API Photographer',
                    'layout-by' => 'API Layout Artist',
                    'illustration-by' => 'API Illustrator',
                ],
            ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.credits.0.label', 'Words by:')
            ->assertJsonPath('data.credits.1.label', 'Photojournalist/s:')
            ->assertJsonPath('data.credits.3.label', 'Illustration By:');

        $this->assertStringContainsString('storage/article-images/', $response->json('data.featured_image_url'));
        $this->assertCount(1, Storage::disk('public')->allFiles('article-images'));
    }

    public function test_staff_api_allows_editors_to_publish_and_delete_articles(): void
    {
        $this->seed();
        $editor = User::create([
            'name' => 'API Editor-in-Chief',
            'email' => 'api-editor@example.com',
            'password' => 'a-unique-password',
            'role' => 'editor-in-chief',
        ]);
        $section = Section::where('slug', 'campus-news')->firstOrFail();
        $response = $this->actingAs($editor, 'sanctum')
            ->postJson('/api/v1/staff/articles', [
                'title' => 'An editor API story',
                'section_id' => $section->id,
                'body' => 'An editor publishes this story through the REST API.',
                'status' => 'published',
            ])
            ->assertCreated();

        $articleId = $response->json('data.id');

        $this->getJson('/api/v1/articles/an-editor-api-story')->assertOk();
        $this->patchJson("/api/v1/staff/articles/{$articleId}", ['title' => 'An updated editor API story'])
            ->assertOk()
            ->assertJsonPath('data.title', 'An updated editor API story');

        $this->deleteJson("/api/v1/staff/articles/{$articleId}")->assertNoContent();
        $this->assertDatabaseMissing('articles', ['id' => $articleId]);
    }

    public function test_staff_seeder_creates_the_four_requested_accounts(): void
    {
        $this->seed();

        $accounts = [
            'thequillpublication@online.htcgsc.edu.ph' => 'moderator',
            'htc_editorinchief@online.htcgsc.edu.ph' => 'editor-in-chief',
            'htc_associateEic@online.htcgsc.edu.ph' => 'associate-editor-in-chief',
            'htc_managingeditor@online.htcgsc.edu.ph' => 'managing-editor',
        ];

        foreach ($accounts as $email => $role) {
            $user = User::where('email', $email)->firstOrFail();
            $this->assertSame($role, $user->role);
            $this->assertTrue(Hash::check(config('quill.seed_password'), $user->password));
        }
    }
}
