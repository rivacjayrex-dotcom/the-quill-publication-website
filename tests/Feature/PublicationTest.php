<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ArticleDailyView;
use App\Models\EditorialActivity;
use App\Models\EditorialBoard;
use App\Models\EditorialBoardPosition;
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
            ->assertSee('id="scheduled_at"', false)
            ->assertSee('>Scheduled</option>', false)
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
            $response->assertSessionHas('status');
            $this->assertDatabaseHas('articles', [
                'slug' => $slug,
                'status' => 'published',
                'author_id' => $staff->id,
            ]);
            $this->get(route('staff.articles.edit', ['article' => $article, 'status' => 'published']))
                ->assertOk()
                ->assertSee('id="action-success-dialog"', false)
                ->assertSee('Your story has been saved.');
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

        $article = Article::where('slug', 'live-campus-report')->firstOrFail();
        $this->get(route('staff.articles.edit', $article))
            ->assertOk()
            ->assertSee('data-confirm-title="Delete this story?"', false)
            ->assertSee('data-confirm-action="Yes, delete story"', false)
            ->assertSee('action-confirm-dialog', false)
            ->assertSee('No, go back');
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
        $this->get(route('staff.settings.edit'))
            ->assertOk()
            ->assertSee('id="action-success-dialog"', false)
            ->assertSee('Your account settings have been updated.')
            ->assertDontSee('staff-notice');
    }

    public function test_public_pages_show_success_feedback_in_a_modal_instead_of_a_banner(): void
    {
        $this->withSession(['status' => 'Your action was completed.'])
            ->get(route('home'))
            ->assertOk()
            ->assertSee('id="action-success-dialog"', false)
            ->assertSee('Your action was completed.')
            ->assertDontSee('class="wrap flash"', false);
    }

    public function test_story_views_are_stored_as_anonymous_daily_aggregates(): void
    {
        $this->seed();
        $author = User::create([
            'name' => 'Analytics Writer',
            'email' => 'analytics-writer@example.com',
            'password' => 'a-unique-password',
            'role' => 'writer',
        ]);
        $section = Section::where('slug', 'campus-news')->firstOrFail();
        $article = Article::create([
            'author_id' => $author->id,
            'section_id' => $section->id,
            'status' => 'published',
            'title' => 'A story for readership analytics',
            'slug' => 'story-for-readership-analytics',
            'body' => 'A public story whose visits are counted without identifying readers.',
            'published_at' => now(),
        ]);

        $this->get(route('stories.show', $article->slug))->assertOk();
        $this->assertSame(1, (int) ArticleDailyView::query()
            ->where('article_id', $article->id)
            ->whereDate('view_date', today())
            ->value('views'));

        $staff = User::create([
            'name' => 'Analytics Moderator',
            'email' => 'analytics-moderator@example.com',
            'password' => 'a-unique-password',
            'role' => 'moderator',
        ]);
        $this->actingAs($staff)->get(route('stories.show', $article->slug))->assertOk();
        $this->assertSame(1, (int) ArticleDailyView::query()
            ->where('article_id', $article->id)
            ->whereDate('view_date', today())
            ->value('views'));
    }

    public function test_scheduled_stories_publish_when_their_release_time_arrives(): void
    {
        $this->seed();
        $staff = User::create([
            'name' => 'Scheduling Moderator',
            'email' => 'scheduling-moderator@example.com',
            'password' => 'a-unique-password',
            'role' => 'moderator',
        ]);
        $section = Section::where('slug', 'campus-news')->firstOrFail();
        $releaseAt = now()->addDay()->startOfMinute();

        $this->actingAs($staff)
            ->post(route('staff.articles.store'), [
                'title' => 'A scheduled campus report',
                'section_id' => $section->id,
                'body' => 'A campus report that will be released automatically at its scheduled time.',
                'status' => 'scheduled',
                'scheduled_at' => $releaseAt->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect();

        $article = Article::where('slug', 'a-scheduled-campus-report')->firstOrFail();
        $this->assertSame('scheduled', $article->status);
        $this->assertDatabaseHas('editorial_activities', [
            'action' => 'scheduled',
            'article_id' => $article->id,
            'article_title' => $article->title,
        ]);
        $this->get(route('stories.show', $article->slug))->assertNotFound();

        $article->published_at = now()->subMinute();
        $article->save();
        $this->artisan('articles:publish-scheduled')->assertExitCode(0);

        $article->refresh();
        $this->assertSame('published', $article->status);
        $this->get(route('stories.show', $article->slug))->assertOk();
        $this->assertDatabaseHas('editorial_activities', [
            'action' => 'auto_published',
            'article_id' => $article->id,
        ]);
    }

    public function test_calendar_and_activity_pages_show_scheduled_editorial_work(): void
    {
        $this->seed();
        $staff = User::create([
            'name' => 'Calendar Moderator',
            'email' => 'calendar-moderator@example.com',
            'password' => 'a-unique-password',
            'role' => 'moderator',
        ]);
        $section = Section::where('slug', 'campus-news')->firstOrFail();
        $releaseAt = now()->addDays(3);
        $article = Article::create([
            'author_id' => $staff->id,
            'section_id' => $section->id,
            'status' => 'scheduled',
            'title' => 'Calendar scheduled feature',
            'slug' => 'calendar-scheduled-feature',
            'body' => 'A feature scheduled to appear on the newsroom publishing calendar.',
            'published_at' => $releaseAt,
        ]);
        EditorialActivity::create([
            'actor_id' => $staff->id,
            'article_id' => $article->id,
            'article_title' => $article->title,
            'action' => 'scheduled',
        ]);

        $this->actingAs($staff)
            ->get(route('staff.calendar', ['month' => $releaseAt->format('Y-m')]))
            ->assertOk()
            ->assertSee('Publishing calendar')
            ->assertSee($article->title);

        $this->get(route('staff.activity.index'))
            ->assertOk()
            ->assertSee('Editorial activity')
            ->assertSee($article->title)
            ->assertSee('scheduled a story');
    }

    public function test_public_editorial_board_displays_the_current_and_historical_archives_in_order(): void
    {
        $currentBoard = EditorialBoard::create(['year' => 2026, 'is_current' => true]);
        $historicalBoard = EditorialBoard::create(['year' => 2025, 'is_current' => false]);
        $currentBoard->members()->create([
            'name' => 'Zed Editor',
            'position_id' => $this->boardPosition('Photojournalist', 'staff')->id,
            'display_order' => 2,
        ]);
        $currentBoard->members()->create([
            'name' => 'Ari Editor',
            'position_id' => $this->boardPosition('Editor-in-Chief', 'executive')->id,
            'display_order' => 1,
        ]);
        $head = $currentBoard->members()->create([
            'name' => 'Writer Lead',
            'position_id' => $this->boardPosition('Head Writer', 'head')->id,
            'display_order' => 0,
        ]);
        $currentBoard->members()->create([
            'name' => 'Writer One',
            'position_id' => $this->boardPosition('Writer', 'staff')->id,
            'reports_to_member_id' => $head->id,
            'display_order' => 0,
        ]);
        $currentBoard->members()->create([
            'name' => 'Publication Adviser',
            'position_id' => $this->boardPosition('Moderator/Adviser', 'adviser')->id,
            'display_order' => 0,
        ]);
        $historicalBoard->members()->create([
            'name' => 'Former Editor',
            'position_id' => $this->boardPosition('Editor', 'staff')->id,
            'display_order' => 0,
        ]);

        $this->get(route('editorial-board.index'))
            ->assertOk()
            ->assertSee('Editorial Board')
            ->assertSee('EDB 2026')
            ->assertSee('Current board')
            ->assertSeeInOrder([
                'Executives',
                'Ari Editor',
                'Heads & their teams',
                'Writer Lead',
                'Writer One',
                'Editorial staff',
                'Zed Editor',
                'Moderator / Adviser',
                'Publication Adviser',
            ])
            ->assertSee('Head Writer team')
            ->assertDontSee('Former Editor');

        $this->get(route('editorial-board.index', ['year' => 2025]))
            ->assertOk()
            ->assertSee('EDB 2025')
            ->assertSee('Former Editor')
            ->assertDontSee('Ari Editor');
    }

    public function test_public_editorial_board_uses_an_empty_state_until_staff_add_real_people(): void
    {
        $this->get(route('editorial-board.index'))
            ->assertOk()
            ->assertSee('Editorial board archives are coming soon')
            ->assertDontSee('Ari Editor');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Editorial Board')
            ->assertDontSee('Meet EDB');
    }

    public function test_editorial_staff_can_manage_board_years_members_and_portrait_photos(): void
    {
        $this->seed();
        Storage::fake('public');
        $staff = User::create([
            'name' => 'Board Moderator',
            'email' => 'board-moderator@example.com',
            'password' => 'a-unique-password',
            'role' => 'moderator',
        ]);

        $this->actingAs($staff)
            ->post(route('staff.editorial-boards.store'), ['year' => 2025, 'is_current' => '1'])
            ->assertRedirect();
        $previousBoard = EditorialBoard::where('year', 2025)->firstOrFail();
        $this->get(route('staff.editorial-boards.edit', $previousBoard))
            ->assertOk()
            ->assertSee('Edit board year');

        $this->post(route('staff.editorial-boards.store'), ['year' => 2026, 'is_current' => '1'])
            ->assertRedirect();
        $board = EditorialBoard::where('year', 2026)->firstOrFail();
        $this->get(route('staff.editorial-boards.create'))
            ->assertOk()
            ->assertSee('Create a board year');
        $previousBoard->refresh();
        $this->assertFalse($previousBoard->is_current);
        $this->assertTrue($board->is_current);

        $this->get(route('staff.editorial-boards.show', $board))
            ->assertOk()
            ->assertSee('EDB 2026')
            ->assertSee('No members added')
            ->assertSee('action-confirm-dialog', false)
            ->assertSee('No, go back')
            ->assertSee('Yes, continue');
        $this->get(route('staff.editorial-boards.members.create', $board))
            ->assertOk()
            ->assertSee('Add a board member')
            ->assertSee('data-add-member', false)
            ->assertSee('name="members[0][name]"', false)
            ->assertDontSee('name="display_order"', false)
            ->assertSee('Associate Editor-in-Chief')
            ->assertSee('Head Photojournalist')
            ->assertSee('Photojournalist (PJ)')
            ->assertSee('Moderator/Adviser');

        $this->from(route('staff.editorial-boards.members.create', $board))
            ->post(route('staff.editorial-boards.members.store', $board), [
                'members' => [
                    ['name' => 'Head Reporter', 'position' => 'Head Writer', 'hierarchy' => 'head'],
                    ['name' => '', 'position' => 'Writer', 'hierarchy' => 'staff'],
                ],
            ])
            ->assertSessionHasErrors('members.1.name');
        $this->assertDatabaseCount('editorial_board_members', 0);

        $this->post(route('staff.editorial-boards.members.store', $board), [
            'members' => [[
                'name' => 'Head Reporter',
                'position' => 'Head Writer',
                'hierarchy' => 'head',
            ]],
        ])->assertRedirect(route('staff.editorial-boards.show', $board));
        $head = $board->members()
            ->whereHas('position', fn ($query) => $query->where('hierarchy', 'head'))
            ->firstOrFail();

        $this->post(route('staff.editorial-boards.members.store', $board), [
            'members' => [
                [
                    'name' => 'Second Writer',
                    'position' => 'Writer',
                    'hierarchy' => 'staff',
                    'reports_to_member_id' => $head->id,
                ],
                [
                    'name' => 'Jordan Reporter',
                    'position' => 'Writer',
                    'hierarchy' => 'staff',
                    'reports_to_member_id' => $head->id,
                    'bio' => 'A member of the editorial team.',
                    'photo' => UploadedFile::fake()->image('jordan.png'),
                ],
            ],
        ])->assertRedirect(route('staff.editorial-boards.show', $board));

        $member = $board->members()->where('name', 'Jordan Reporter')->firstOrFail();
        $secondWriter = $board->members()->where('name', 'Second Writer')->firstOrFail();
        $this->assertSame(0, $secondWriter->display_order);
        $this->assertSame(1, $member->display_order);
        $this->assertSame(
            1,
            EditorialBoardPosition::query()->where('title', 'Writer')->where('hierarchy', 'staff')->count()
        );
        $this->assertSame(
            2,
            $board->members()->whereHas('position', fn ($query) => $query->where('title', 'Writer'))->count()
        );
        $this->get(route('staff.editorial-boards.members.edit', [$board, $member]))
            ->assertOk()
            ->assertSee('Edit board member')
            ->assertSee('id="action-success-dialog"', false)
            ->assertSee('2 editorial board members were added.')
            ->assertDontSee('staff-notice');
        $this->get(route('staff.editorial-boards.show', $board))
            ->assertOk()
            ->assertSee('Heads &amp; teams', false)
            ->assertSee('data-member-sort-group', false)
            ->assertSee('data-drag-handle', false)
            ->assertSee('data-move-member="up"', false)
            ->assertSee('data-confirm-title="Remove board member?"', false)
            ->assertSee('data-confirm-action="Yes, remove member"', false);
        $originalPhotoPath = $member->photo_path;
        Storage::disk('public')->assertExists($originalPhotoPath);
        $this->assertDatabaseHas('editorial_activities', [
            'action' => 'board_member_created',
            'subject' => 'Jordan Reporter — Writer (EDB 2026)',
        ]);

        $this->get(route('editorial-board.index', ['year' => 2026]))
            ->assertOk()
            ->assertSee('Head Reporter')
            ->assertSee('Jordan Reporter')
            ->assertSee('Head Writer team')
            ->assertSee('Jordan Reporter');

        $this->putJson(route('staff.editorial-boards.members.reorder', $board), [
            'hierarchy' => 'staff',
            'reports_to_member_id' => $head->id,
            'member_ids' => [$member->id, $secondWriter->id],
        ])
            ->assertOk()
            ->assertJson(['message' => 'Member order saved.']);
        $this->assertSame(0, $member->fresh()->display_order);
        $this->assertSame(1, $secondWriter->fresh()->display_order);

        $this->putJson(route('staff.editorial-boards.members.reorder', $board), [
            'hierarchy' => 'staff',
            'reports_to_member_id' => $head->id,
            'member_ids' => [$member->id, $secondWriter->id, $head->id],
        ])->assertUnprocessable();

        $this->put(route('staff.editorial-boards.members.update', [$board, $head]), [
            'name' => 'Head Reporter',
            'position' => 'Head Writer',
            'hierarchy' => 'staff',
        ])->assertSessionHasErrors('hierarchy');
        $this->assertSame('head', $head->refresh()->hierarchy);

        $this->put(route('staff.editorial-boards.members.update', [$board, $member]), [
            'name' => 'Jordan Lee',
            'position' => 'Writer',
            'hierarchy' => 'staff',
            'reports_to_member_id' => $head->id,
            'bio' => '',
            'remove_photo' => '1',
        ])->assertRedirect(route('staff.editorial-boards.show', $board));

        $member->refresh();
        $this->assertSame('Jordan Lee', $member->name);
        $this->assertNull($member->photo_path);
        Storage::disk('public')->assertMissing($originalPhotoPath);

        $this->delete(route('staff.editorial-boards.members.destroy', [$board, $member]))
            ->assertRedirect(route('staff.editorial-boards.show', $board));
        $this->assertDatabaseMissing('editorial_board_members', ['id' => $member->id]);
        $this->assertSame(0, $secondWriter->fresh()->display_order);

        $this->delete(route('staff.editorial-boards.members.destroy', [$board, $head]))
            ->assertRedirect(route('staff.editorial-boards.show', $board));
        $this->assertNull($secondWriter->fresh()->reports_to_member_id);
        $this->assertSame(0, $secondWriter->fresh()->display_order);
    }

    public function test_only_editorial_staff_can_manage_editorial_board_archives(): void
    {
        $this->get(route('staff.editorial-boards.index'))
            ->assertRedirect(route('login'));

        $this->seed();
        $legacyWriter = User::create([
            'name' => 'Legacy Writer',
            'email' => 'board-legacy-writer@example.com',
            'password' => 'a-unique-password',
            'role' => 'writer',
        ]);

        $this->actingAs($legacyWriter)
            ->get(route('staff.editorial-boards.index'))
            ->assertForbidden();
    }

    private function boardPosition(string $title, string $hierarchy): EditorialBoardPosition
    {
        return EditorialBoardPosition::query()->firstOrCreate([
            'title' => $title,
            'hierarchy' => $hierarchy,
        ]);
    }
}
