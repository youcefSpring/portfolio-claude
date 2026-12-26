<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\ContactMessage;
use App\Models\Course;
use App\Models\Education;
use App\Models\Experience;
use App\Models\JobApplication;
use App\Models\JobOffer;
use App\Models\Project;
use App\Models\Publication;
use App\Models\Skill;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The same contract for every single-page CRUD: fragments and messages for
 * AJAX, redirects for ordinary requests.
 */
class CrudAdminTest extends TestCase
{
    use RefreshDatabase;

    private const AJAX = ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'];

    private User $admin;

    private array $uploads = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($this->admin);
    }

    protected function tearDown(): void
    {
        foreach ($this->uploads as $path) {
            @unlink(public_path($path));
        }
        parent::tearDown();
    }

    public static function resources(): array
    {
        return [
            'skills' => ['skills', Skill::class, ['name' => 'Laravel', 'is_featured' => '1'], 'name'],
            'education' => ['education', Education::class, ['degree' => 'Master', 'field_of_study' => 'IT', 'institution' => 'UMBB', 'start_date' => '2018-09-01', 'end_date' => '2020-06-01'], 'degree'],
            'experiences' => ['experiences', Experience::class, ['position' => 'Developer', 'company' => 'Acme', 'description' => 'Built things', 'start_date' => '2021-01-01', 'is_current' => '1'], 'position'],
            'projects' => ['projects', Project::class, ['title' => 'Drone app', 'description' => 'Controls drones', 'status' => 'active'], 'title'],
            'courses' => ['courses', Course::class, ['title' => 'Web basics', 'status' => 'archived', 'is_published' => '1'], 'title'],
            'publications' => ['publications', Publication::class, ['title' => 'Secure drones', 'authors' => 'Y. B.', 'type' => 'journal', 'status' => 'published', 'year' => '2024', 'journal_name' => 'IEEE'], 'title'],
            'blog' => ['blog', BlogPost::class, ['title' => 'First post', 'content' => '## Hi ' . 'word word word word word word word word word word word word word word word word word word word word word', 'status' => 'draft'], 'title'],
            'job-offers' => ['job-offers', JobOffer::class, ['title' => 'PHP developer', 'description' => 'Join us', 'project_type' => 'freelance', 'location_type' => 'remote', 'status' => 'active'], 'title'],
        ];
    }

    #[DataProvider('resources')]
    public function test_full_cycle(string $route, string $model, array $input, string $label): void
    {
        $url = fn (string $action, $item = null) => route("admin.{$route}.{$action}", $item);

        // Empty page, then the form
        $this->get($url('index'))->assertOk()->assertSee('yet');
        $this->get($url('create'), self::AJAX)->assertOk()->assertJsonStructure(['title', 'html']);

        // Nothing filled in: errors, no record
        $this->post($url('store'), [], self::AJAX)->assertUnprocessable()->assertJsonValidationErrorFor($label);
        $this->assertSame(0, $model::count());

        $this->post($url('store'), $input, self::AJAX)->assertOk()->assertJsonStructure(['message']);
        $item = $model::sole();

        $this->assertStringContainsString($input[$label], $this->get($url('index'), self::AJAX)->assertOk()->json('html'));
        $this->assertStringContainsString(e($input[$label]), $this->get($url('edit', $item), self::AJAX)->assertOk()->json('html'));
        $this->get($url('show', $item), self::AJAX)->assertOk()->assertJsonPath('title', $input[$label]);

        // Direct visits open the same thing on the list page
        $this->get($url('create'))->assertRedirect(route("admin.{$route}.index", ['open' => 'create']));
        $this->get($url('show', $item))->assertRedirect(route("admin.{$route}.index", ['open' => 'show:' . $item->getRouteKey()]));
        $this->get($url('edit', $item))->assertRedirect(route("admin.{$route}.index", ['open' => 'edit:' . $item->getRouteKey()]));

        $this->put($url('update', $item), [$label => 'Renamed'] + $input, self::AJAX)->assertOk();
        $this->assertSame('Renamed', $item->fresh()->$label);
        $this->assertSame($item->slug, $item->fresh()->slug, 'Renaming must not break shared links');

        // Without JavaScript
        $this->put($url('update', $item->fresh()), $input)->assertRedirect($url('index'))->assertSessionHas('success');

        $this->delete($url('destroy', $item->fresh()), [], self::AJAX)->assertOk();
        $this->assertSame(0, $model::count());
    }

    public function test_search_does_not_escape_the_other_filters(): void
    {
        foreach (['draft' => 'Alpha draft', 'archived' => 'Alpha archived'] as $status => $title) {
            BlogPost::create(['user_id' => $this->admin->id, 'title' => $title, 'content' => 'Alpha', 'status' => $status]);
        }

        $html = $this->get(route('admin.blog.index', ['search' => 'Alpha', 'status' => 'draft']), self::AJAX)->json('html');

        $this->assertStringContainsString('Alpha draft', $html);
        $this->assertStringNotContainsString('Alpha archived', $html);
    }

    public function test_the_last_tag_and_skill_can_be_removed_from_a_project(): void
    {
        $tag = Tag::create(['name' => 'Drones']);
        $skill = Skill::create(['name' => 'PHP', 'category' => 'other', 'proficiency_level' => 3]);
        $input = ['title' => 'App', 'description' => 'x', 'status' => 'active'];

        $this->post(route('admin.projects.store'), $input + ['tag_ids' => [$tag->id], 'skill_ids' => [$skill->id]], self::AJAX)->assertOk();
        $project = Project::sole();
        $this->assertCount(1, $project->tags);

        $this->put(route('admin.projects.update', $project), $input + ['tag_ids' => '', 'skill_ids' => ''], self::AJAX)->assertOk();
        $this->assertCount(0, $project->fresh()->tags);
        $this->assertCount(0, $project->fresh()->skills);
    }

    public function test_new_project_pictures_are_added_and_only_ticked_ones_removed(): void
    {
        $input = ['title' => 'App', 'description' => 'x', 'status' => 'active'];
        $this->post(route('admin.projects.store'), $input + ['images' => [UploadedFile::fake()->image('a.png')]], self::AJAX)->assertOk();
        $project = Project::sole();
        [$first] = $this->uploads = $project->images;

        $this->put(route('admin.projects.update', $project), $input + ['images' => [UploadedFile::fake()->image('b.png')]], self::AJAX)->assertOk();
        $this->uploads = $project->fresh()->images;
        $this->assertCount(2, $this->uploads);

        $this->put(route('admin.projects.update', $project), $input + ['remove_images' => [$first, '../.env']], self::AJAX)->assertOk();
        $this->assertSame([$this->uploads[1]], $project->fresh()->images);
        $this->assertFileDoesNotExist(public_path($first));
        $this->assertFileExists(public_path($this->uploads[1]));
    }

    public function test_job_offer_actions_and_repeated_titles(): void
    {
        $input = ['title' => 'PHP developer', 'description' => 'x', 'project_type' => 'freelance', 'location_type' => 'remote', 'status' => 'active'];
        $this->post(route('admin.job-offers.store'), $input, self::AJAX)->assertOk();
        $this->post(route('admin.job-offers.store'), $input, self::AJAX)->assertOk();
        $this->assertSame(2, JobOffer::distinct()->count('slug'));

        $offer = JobOffer::first();
        $this->put(route('admin.job-offers.update-status', $offer), ['status' => 'closed'], self::AJAX)->assertOk();
        $this->post(route('admin.job-offers.toggle-featured', $offer), [], self::AJAX)->assertOk();
        $this->assertSame('closed', $offer->fresh()->status);
        $this->assertTrue($offer->fresh()->featured);
    }

    public function test_applications_can_be_reviewed_one_by_one_and_in_bulk(): void
    {
        $offer = JobOffer::create(['user_id' => $this->admin->id, 'title' => 'Dev', 'description' => 'x', 'project_type' => 'freelance', 'location_type' => 'remote', 'status' => 'active']);
        $apply = fn ($name) => JobApplication::create(['job_offer_id' => $offer->id, 'full_name' => $name, 'email' => 'a@example.com', 'phone' => '0555123456', 'cv_file_path' => 'cvs/none.pdf', 'status' => 'pending', 'applied_at' => now()]);
        [$one, $two] = [$apply('Amina'), $apply('Karim')];

        $this->assertStringContainsString('Amina', $this->get(route('admin.job-applications.index'), self::AJAX)->json('html'));
        $this->get(route('admin.job-applications.show', $one), self::AJAX)->assertOk()->assertJsonPath('title', 'Amina');

        $this->put(route('admin.job-applications.update-status', $one), ['status' => 'shortlisted', 'notes' => 'Good'], self::AJAX)->assertOk();
        $this->assertSame(['shortlisted', 'Good'], [$one->fresh()->status, $one->fresh()->notes]);

        $this->post(route('admin.job-applications.bulk-status'), ['application_ids' => [$one->id, $two->id], 'status' => 'rejected'], self::AJAX)->assertOk();
        $this->assertSame(2, JobApplication::where('status', 'rejected')->count());

        $this->delete(route('admin.job-applications.bulk-delete'), ['application_ids' => [$one->id, $two->id]], self::AJAX)->assertOk();
        $this->assertSame(0, JobApplication::count());
    }

    public function test_opening_a_message_marks_it_read_and_updates_the_count(): void
    {
        $message = ContactMessage::create(['name' => 'Sara', 'email' => 's@example.com', 'subject' => 'Hi', 'message' => '<b>Hello</b>', 'status' => 'unread']);

        // A plain visit only redirects, so link previews cannot mark it read
        $this->get(route('admin.contact.show', $message));
        $this->assertTrue($message->fresh()->isUnread());

        $html = $this->get(route('admin.contact.show', $message), self::AJAX)->assertOk()->json('html');
        $this->assertStringContainsString('data-crud-refresh', $html);
        $this->assertStringContainsString('&lt;b&gt;', $html);
        $this->assertStringContainsString('data-unread="0"', $this->get(route('admin.contact.index'), self::AJAX)->json('html'));
    }

    public function test_an_uploaded_cv_gets_a_name_nobody_can_guess(): void
    {
        $offer = JobOffer::create(['user_id' => $this->admin->id, 'title' => 'Dev', 'description' => 'x', 'project_type' => 'freelance', 'location_type' => 'remote', 'status' => 'active']);
        $this->post(route('jobs.apply', $offer), ['full_name' => 'X', 'email' => 'x@example.com', 'phone' => '0555123456', 'cv_file' => UploadedFile::fake()->create('My CV.pdf', 20, 'application/pdf')])->assertSessionHasNoErrors();
        $saved = JobApplication::latest('id')->first()->cv_file_path;
        $this->uploads[] = $saved;
        $this->assertMatchesRegularExpression('#^cvs/[A-Za-z0-9]{40}\.pdf$#', $saved);
    }

    public function test_profile_links_and_cv_are_saved(): void
    {
        Storage::fake('local');

        $this->put(route('admin.profile.social'), ['github' => 'https://github.com/x', 'google_scholar' => 'https://scholar.google.com/x'])->assertSessionHasNoErrors();
        $this->assertSame('https://github.com/x', $this->admin->fresh()->github);

        $this->post(route('admin.profile.upload-cv'), ['cv_file' => UploadedFile::fake()->create('cv.pdf', 50, 'application/pdf')])->assertSessionHas('success');
        $this->assertTrue($this->admin->fresh()->hasCv());
        $this->get(route('admin.profile.edit'))->assertSee('Download current CV');
        $this->get('/')->assertSee('Download CV');
    }
}
