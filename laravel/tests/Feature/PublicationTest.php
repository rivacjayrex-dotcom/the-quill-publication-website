<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_only_lists_published_stories(): void
    {
        $this->seed();
        $author = User::create([
            'name' => 'Campus Writer',
            'email' => 'writer@example.com',
            'password' => 'a-unique-password',
            'role' => 'writer',
        ]);
        $section = Section::where('slug', 'campus-news')->firstOrFail();

        Article::create([
            'author_id' => $author->id,
            'section_id' => $section->id,
            'status' => 'published',
            'title' => 'A published campus story',
            'slug' => 'published-campus-story',
            'body' => 'This is a published campus story with enough words to appear on the website.',
            'published_at' => now(),
        ]);
        Article::create([
            'author_id' => $author->id,
            'section_id' => $section->id,
            'status' => 'draft',
            'title' => 'A private draft',
            'slug' => 'private-draft',
            'body' => 'This is a private draft that should never be visible to public readers.',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('A published campus story')
            ->assertDontSee('A private draft');

        $this->get(route('stories.show', 'private-draft'))->assertNotFound();
    }

    public function test_writers_cannot_publish_stories_directly(): void
    {
        $this->seed();
        $writer = User::create([
            'name' => 'Campus Writer',
            'email' => 'writer@example.com',
            'password' => 'a-unique-password',
            'role' => 'writer',
        ]);
        $section = Section::where('slug', 'campus-news')->firstOrFail();

        $this->actingAs($writer)
            ->post(route('staff.articles.store'), [
                'title' => 'A story awaiting editorial review',
                'section_id' => $section->id,
                'body' => 'A sufficiently long story body that a writer tries to publish directly.',
                'status' => 'published',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('articles', ['slug' => 'a-story-awaiting-editorial-review']);
    }

    public function test_editors_can_publish_a_story_with_normalized_tags(): void
    {
        $this->seed();
        $editor = User::create([
            'name' => 'Campus Editor',
            'email' => 'editor@example.com',
            'password' => 'a-unique-password',
            'role' => 'editor',
        ]);
        $section = Section::where('slug', 'campus-news')->firstOrFail();

        $this->actingAs($editor)
            ->post(route('staff.articles.store'), [
                'title' => 'A story from the newsroom',
                'section_id' => $section->id,
                'body' => 'An editor publishes this campus story for readers to discover.',
                'status' => 'published',
                'tags' => 'campus, student life, CAMPUS',
            ])
            ->assertRedirect(route('staff.articles.edit', 1));

        $this->assertDatabaseHas('articles', [
            'slug' => 'a-story-from-the-newsroom',
            'status' => 'published',
        ]);
        $this->assertDatabaseCount('tags', 2);
        $this->get(route('stories.show', 'a-story-from-the-newsroom'))
            ->assertOk()
            ->assertSee('A story from the newsroom');
    }

    public function test_primary_navigation_shows_only_the_requested_sections_in_order(): void
    {
        $this->seed();

        $this->get('/')
            ->assertOk()
            ->assertSeeInOrder(['Home', 'Campus News', 'Features', 'Opinions', 'Sports', 'Literary', 'Comics'], false)
            ->assertDontSee('Arts & Culture');
    }
}
