<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\ContactMessage;
use App\Models\Publication;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    private function owner(array $attributes = []): User
    {
        return User::factory()->create(['role' => 'admin', 'name' => 'Site Owner'] + $attributes);
    }

    public function test_every_public_page_opens_on_an_empty_site(): void
    {
        foreach (['home', 'about', 'courses.index', 'publications.index', 'blog.index', 'contact.show', 'jobs.index', 'login'] as $route) {
            $this->get(route($route))->assertOk();
        }
    }

    public function test_pages_show_the_admin_as_the_site_owner(): void
    {
        $owner = $this->owner();

        $this->get(route('about'))->assertOk()->assertSee('Site Owner');
        $this->get(route('contact.show'))->assertOk()->assertSee($owner->email);
    }

    public function test_the_cv_downloads_once_uploaded(): void
    {
        Storage::fake('local');
        $owner = $this->owner();
        $this->get(route('download-cv'))->assertNotFound();

        Storage::disk('local')->put('documents/cv/cv.pdf', 'pdf');
        $owner->update(['cv_file_path' => 'documents/cv/cv.pdf']);

        $this->get(route('download-cv'))->assertOk()->assertDownload('site_owner_CV.pdf');
    }

    public function test_blog_lists_filters_and_shows_posts(): void
    {
        $owner = $this->owner();
        $tag = Tag::create(['name' => 'Laravel']);
        $make = fn ($title, $date, $content = 'Plain text body') => BlogPost::create([
            'user_id' => $owner->id, 'title' => $title, 'content' => $content, 'status' => 'published', 'published_at' => $date,
        ]);
        $first = $make('First post', '2026-01-10', "## Heading\n\nSome **bold** text");
        $second = $make('Second post', '2026-03-05');
        $first->tags()->attach($tag);
        $second->tags()->attach($tag);

        $this->get(route('blog.index'))->assertOk()->assertSee('First post')->assertSee('Jan 2026 (1)');
        $this->get(route('blog.index', ['year' => 2026, 'month' => 3]))->assertSee('Second post')->assertDontSee('First post');
        $this->get(route('blog.show', $first))->assertOk()->assertSee('<strong>bold</strong>', false)->assertSee('Second post');
        $this->get(route('blog.show', $second))->assertOk()->assertSee('Plain text body');
    }

    public function test_publications_list_and_details_open(): void
    {
        $publication = Publication::create([
            'user_id' => $this->owner()->id, 'title' => 'Secure drones', 'authors' => 'Site Owner',
            'year' => 2025, 'type' => 'journal', 'status' => 'published', 'journal' => 'Security Journal',
        ]);

        $this->get(route('publications.index'))->assertOk()->assertSee('Secure drones');
        $this->get(route('publications.show', $publication))->assertOk()->assertSee('Security Journal');
    }

    public function test_a_visitor_can_send_a_message(): void
    {
        $this->post(route('contact.store'), [
            'name' => 'Visitor', 'email' => 'visitor@example.com', 'subject' => 'Hello', 'message' => 'I would like to talk.',
        ])->assertSessionHas('success');

        $this->assertSame('unread', ContactMessage::sole()->status);
    }
}
