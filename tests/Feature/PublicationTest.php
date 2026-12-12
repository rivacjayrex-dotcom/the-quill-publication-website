<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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

        $publishedStory = Article::create([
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
            ->assertSee('data-live-article-feed', false)
            ->assertSee('data-articles-endpoint="'.route('api.v1.articles.index').'"', false)
            ->assertSee('data-latest-article-id="'.$publishedStory->id.'"', false)
            ->assertSee('Auto-updates every 30 seconds')
            ->assertDontSee('By Campus Writer')
            ->assertDontSee('A private draft');

        $this->get(route('stories.show', 'private-draft'))->assertNotFound();
    }

    public function test_long_headlines_use_smaller_sizes_on_public_pages(): void
    {
        $this->seed();
        $author = User::create([
            'name' => 'Campus Writer',
            'email' => 'headline-writer@example.com',
            'password' => 'a-unique-password',
            'role' => 'writer',
        ]);
        $section = Section::where('slug', 'campus-news')->firstOrFail();
        $veryLongTitle = str_repeat('Campus publication headline ', 4);
        $article = Article::create([
            'author_id' => $author->id,
            'section_id' => $section->id,
            'status' => 'published',
            'title' => $veryLongTitle,
            'slug' => 'very-long-campus-headline',
            'body' => 'A published campus story with an unusually long headline.',
            'published_at' => now(),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('headline-very-long', false);

        $this->get(route('sections.show', $section))
            ->assertOk()
            ->assertSee('headline-very-long', false);

        $this->get(route('search', ['q' => 'Campus publication']))
            ->assertOk()
            ->assertSee('headline-very-long', false);

        $this->get(route('stories.show', $article->slug))
            ->assertOk()
            ->assertSee('headline-very-long', false);
    }

    public function test_legacy_roles_cannot_access_the_staff_area(): void
    {
        $this->seed();
        $legacyWriter = User::create([
            'name' => 'Legacy Writer',
            'email' => 'legacy-writer@example.com',
            'password' => 'a-unique-password',
            'role' => 'writer',
        ]);

        $this->actingAs($legacyWriter)
            ->get(route('staff.dashboard'))
            ->assertForbidden();

        auth()->logout();
        $this->post(route('login.store'), [
            'email' => $legacyWriter->email,
            'password' => 'a-unique-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_seeded_editorial_account_can_log_in(): void
    {
        $this->seed();

        $this->post(route('login.store'), [
            'email' => 'thequillpublication@online.htcgsc.edu.ph',
            'password' => config('quill.seed_password'),
        ])->assertRedirect(route('staff.dashboard'));

        $this->assertAuthenticatedAs(
            User::where('email', 'thequillpublication@online.htcgsc.edu.ph')->firstOrFail()
        );
    }

    public function test_story_form_shows_the_photo_icon_and_credit_fields_in_order(): void
    {
        $this->seed();
        $moderator = User::create([
            'name' => 'Form Moderator',
            'email' => 'form-moderator@example.com',
            'password' => 'a-unique-password',
            'role' => 'moderator',
        ]);

        $this->actingAs($moderator)
            ->get(route('staff.articles.create'))
            ->assertOk()
            ->assertSee('name="featured_image"', false)
            ->assertSeeInOrder([
                'Words by:',
                'Photojournalist/s:',
                'Layout By:',
                'Illustration By:',
            ], false)
            ->assertDontSee('Featured image URL');
    }

    public function test_all_four_staff_roles_can_publish_stories(): void
    {
        $this->seed();
        $section = Section::where('slug', 'campus-news')->firstOrFail();

        foreach (User::EDITORIAL_ROLES as $index => $role) {
            $staff = User::create([
                'name' => ucfirst($role),
                'email' => "staff-{$index}@example.com",
                'password' => 'a-unique-password',
                'role' => $role,
            ]);
            $title = 'A story by '.$role;
            $slug = Str::slug($title);

            $response = $this->actingAs($staff)
                ->post(route('staff.articles.store'), [
                    'title' => $title,
                    'section_id' => $section->id,
                    'body' => 'An editorial staff member publishes this campus story.',
                    'status' => 'published',
                ]);

            $article = Article::where('slug', $slug)->firstOrFail();
            $response->assertRedirect(route('staff.articles.edit', ['article' => $article, 'status' => 'published']));
            $this->assertDatabaseHas('articles', [
                'slug' => $slug,
                'status' => 'published',
                'author_id' => $staff->id,
            ]);
        }
    }

    public function test_staff_can_upload_a_featured_photo_and_ordered_credits(): void
    {
        $this->seed();
        Storage::fake('public');
        $moderator = User::create([
            'name' => 'Photo Editor',
            'email' => 'photo-editor@example.com',
            'password' => 'a-unique-password',
            'role' => 'moderator',
        ]);
        $section = Section::where('slug', 'campus-news')->firstOrFail();

        $this->actingAs($moderator)
            ->post(route('staff.articles.store'), [
                'title' => 'A story with a photo and credits',
                'section_id' => $section->id,
                'body' => 'A published story with a photo and clearly ordered staff credits.',
                'status' => 'published',
                'featured_image' => UploadedFile::fake()->image('campus-photo.jpg'),
                'credits' => [
                    'words-by' => 'Writer One',
                    'photojournalists' => 'Photo One, Photo Two',
                    'layout-by' => 'Layout Artist',
                    'illustration-by' => 'Illustrator',
                ],
            ])
            ->assertRedirect();

        $article = Article::where('slug', 'a-story-with-a-photo-and-credits')->firstOrFail();
        Storage::disk('public')->assertExists($article->featured_image_path);
        $this->assertDatabaseCount('article_credits', 5);

        $storyPage = $this->get(route('stories.show', $article->slug))
            ->assertOk()
            ->assertSee('storage/'.$article->featured_image_path)
            ->assertSee('story-contributor-credits', false)
            ->assertDontSee('Photo Editor')
            ->assertDontSee('<strong>Words by:</strong>', false);

        $this->assertSame(4, substr_count($storyPage->getContent(), 'class="story-credit-item"'));
        $this->assertStringContainsString('aria-label="Words by: Writer One"', $storyPage->getContent());
        $this->assertStringContainsString('aria-label="Photojournalist/s: Photo One, Photo Two"', $storyPage->getContent());
    }

    public function test_editors_can_publish_a_story_with_normalized_tags(): void
    {
        $this->seed();
        $editor = User::create([
            'name' => 'Editor-in-Chief',
            'email' => 'editor@example.com',
            'password' => 'a-unique-password',
            'role' => 'editor-in-chief',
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
            ->assertRedirect(route('staff.articles.edit', ['article' => 1, 'status' => 'published']));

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

    public function test_staff_login_icon_opens_a_modal_with_the_existing_sign_in_form(): void
    {
        $this->seed();

        $this->get('/')
            ->assertOk()
            ->assertSee('data-login-modal-trigger', false)
            ->assertSee('<dialog class="login-dialog" id="staff-login-dialog"', false)
            ->assertSee('action="'.route('login.store').'"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('data-login-modal-close', false);
    }

    public function test_failed_modal_sign_in_reopens_with_the_validation_error(): void
    {
        $this->seed();

        $this->from(route('home'))
            ->post(route('login.store'), [
                'email' => 'staff@example.com',
                'password' => 'incorrect-password',
            ])
            ->assertRedirect(route('home'))
            ->assertSessionHasErrors('email');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-open-on-load', false)
            ->assertSee('Those credentials do not match our records.');
    }

    public function test_staff_dashboard_shows_published_story_overview(): void
    {
        $this->seed();
        $staff = User::create([
            'name' => 'Newsroom Moderator',
            'email' => 'newsroom-moderator@example.com',
            'password' => 'a-unique-password',
            'role' => 'moderator',
        ]);
        $section = Section::where('slug', 'campus-news')->firstOrFail();
        Article::create([
            'author_id' => $staff->id,
            'section_id' => $section->id,
            'status' => 'published',
            'title' => 'The latest campus story',
            'slug' => 'latest-campus-story',
            'body' => 'A published campus story with enough words to appear in the newsroom.',
            'published_at' => now(),
        ]);

        $this->actingAs($staff)
            ->get(route('staff.dashboard'))
            ->assertOk()
            ->assertSee('Good day, Newsroom Moderator.')
            ->assertSee('Published stories')
            ->assertSee('The latest campus story')
            ->assertSee(route('staff.posts.index'), false)
            ->assertSee(route('staff.settings.edit'), false);
    }

    public function test_staff_posts_page_lists_only_live_published_stories_and_can_search(): void
    {
        $this->seed();
        $staff = User::create([
            'name' => 'Posts Moderator',
            'email' => 'posts-moderator@example.com',
            'password' => 'a-unique-password',
            'role' => 'moderator',
        ]);
        $section = Section::where('slug', 'campus-news')->firstOrFail();
        foreach ([
            ['Live campus report', 'published', now()->subHour()],
            ['Story awaiting review', 'review', null],
            ['Unpublished draft report', 'draft', null],
            ['Scheduled future report', 'published', now()->addDay()],
        ] as [$title, $status, $publishedAt]) {
            Article::create([
                'author_id' => $staff->id,
                'section_id' => $section->id,
                'status' => $status,
                'title' => $title,
                'slug' => Str::slug($title),
                'body' => 'A campus report with enough content for the staff publication workflow.',
                'published_at' => $publishedAt,
            ]);
        }

        $this->actingAs($staff)
            ->get(route('staff.posts.index'))
            ->assertOk()
            ->assertSee('Live campus report')
            ->assertDontSee('Unpublished draft report')
            ->assertDontSee('Scheduled future report');

        $this->get(route('staff.posts.index', ['status' => 'review']))
            ->assertOk()
            ->assertSee('Story awaiting review')
            ->assertDontSee('Live campus report');

        $this->get(route('staff.posts.index', ['status' => 'draft']))
            ->assertOk()
            ->assertSee('Unpublished draft report')
            ->assertDontSee('Story awaiting review');

        $this->get(route('staff.posts.index', ['q' => 'Live campus']))
            ->assertOk()
            ->assertSee('Live campus report')
            ->assertDontSee('Nothing published yet');
    }

    public function test_staff_can_update_profile_and_change_password_in_settings(): void
    {
        $this->seed();
        $staff = User::create([
            'name' => 'Settings Moderator',
            'email' => 'settings-moderator@example.com',
            'password' => 'old-secure-password',
            'role' => 'moderator',
        ]);

        $this->actingAs($staff)
            ->get(route('staff.settings.edit'))
            ->assertOk()
            ->assertSee('Account settings')
            ->assertSee('settings-moderator@example.com');

        $this->put(route('staff.settings.update'), [
            'name' => 'Updated Moderator',
            'current_password' => 'old-secure-password',
            'new_password' => 'new-secure-password-2026',
            'new_password_confirmation' => 'new-secure-password-2026',
        ])
            ->assertRedirect(route('staff.settings.edit'))
            ->assertSessionHas('status');

        $staff->refresh();
        $this->assertSame('Updated Moderator', $staff->name);
        $this->assertTrue(Hash::check('new-secure-password-2026', $staff->password));
    }
}
