<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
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

        $writer = User::create([
            'name' => 'API Writer',
            'email' => 'token-writer@example.com',
            'password' => Hash::make('a-unique-password'),
            'role' => 'writer',
        ]);

        $this->postJson('/api/v1/tokens', [
            'email' => $writer->email,
            'password' => 'wrong-password',
            'device_name' => 'test-client',
        ])->assertUnauthorized();

        $tokenResponse = $this->postJson('/api/v1/tokens', [
            'email' => $writer->email,
            'password' => 'a-unique-password',
            'device_name' => 'test-client',
        ])->assertCreated()
            ->assertJsonPath('token_type', 'Bearer');

        $token = $tokenResponse->json('access_token');

        $this->withToken($token)
            ->getJson('/api/v1/staff/articles')
            ->assertOk();
    }

    public function test_staff_api_enforces_editorial_workflow_and_creates_articles(): void
    {
        $this->seed();
        $writer = User::create([
            'name' => 'API Writer',
            'email' => 'workflow-writer@example.com',
            'password' => 'a-unique-password',
            'role' => 'writer',
        ]);
        $section = Section::where('slug', 'campus-news')->firstOrFail();
        $payload = [
            'title' => 'A story submitted by API',
            'section_id' => $section->id,
            'body' => 'A writer submits this story for editorial review through the API.',
            'status' => 'review',
            'tags' => ['campus', 'student life'],
        ];

        $this->actingAs($writer, 'sanctum')
            ->postJson('/api/v1/staff/articles', $payload)
            ->assertCreated()
            ->assertJsonPath('data.status', 'review')
            ->assertJsonPath('data.tags.0.name', 'campus');

        $this->assertDatabaseHas('articles', [
            'slug' => 'a-story-submitted-by-api',
            'status' => 'review',
            'author_id' => $writer->id,
        ]);
        $this->assertDatabaseCount('tags', 2);

        $this->actingAs($writer, 'sanctum')
            ->postJson('/api/v1/staff/articles', array_merge($payload, [
                'title' => 'A story published without an editor',
                'status' => 'published',
            ]))
            ->assertForbidden();

        $this->assertDatabaseMissing('articles', ['slug' => 'a-story-published-without-an-editor']);
    }

    public function test_staff_api_allows_editors_to_publish_and_delete_articles(): void
    {
        $this->seed();
        $editor = User::create([
            'name' => 'API Editor',
            'email' => 'api-editor@example.com',
            'password' => 'a-unique-password',
            'role' => 'editor',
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
}
