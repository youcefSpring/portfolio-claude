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
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Follows every internal link from the home page and the dashboard, including
 * the ones inside side panels and forms. None may be dead.
 */
class LinkCheckTest extends TestCase
{
    use RefreshDatabase;

    private function content(User $admin): void
    {
        $by = ['user_id' => $admin->id];
        Project::create($by + ['title' => 'Drone app', 'description' => 'x', 'status' => 'featured']);
        Course::create($by + ['title' => 'Web basics', 'status' => 'active', 'is_published' => true]);
        Publication::create($by + ['title' => 'Paper', 'authors' => 'A', 'type' => 'journal', 'status' => 'published', 'year' => 2024]);
        BlogPost::create($by + ['title' => 'Post', 'content' => 'Text', 'status' => 'published', 'published_at' => now()->subDay()]);
        Skill::create(['name' => 'PHP', 'category' => 'other', 'proficiency_level' => 3, 'is_featured' => true]);
        Education::create($by + ['degree' => 'MSc', 'field_of_study' => 'IT', 'institution' => 'U', 'start_date' => '2018-01-01']);
        Experience::create($by + ['position' => 'Dev', 'company' => 'C', 'description' => 'x', 'start_date' => '2020-01-01', 'is_current' => true]);
        ContactMessage::create(['name' => 'Sara', 'email' => 's@example.com', 'subject' => 'Hi', 'message' => 'Hello', 'status' => 'unread']);
        $offer = JobOffer::create($by + ['title' => 'Dev wanted', 'description' => 'x', 'project_type' => 'freelance', 'location_type' => 'remote', 'status' => 'active']);
        JobApplication::create(['job_offer_id' => $offer->id, 'full_name' => 'Amina', 'email' => 'a@example.com', 'phone' => '0555123456', 'cv_file_path' => 'cvs/none.pdf', 'status' => 'pending', 'applied_at' => now()]);
    }

    private function crawl(array $queue): array
    {
        $seen = $broken = [];

        while ($queue) {
            [$url, $from] = array_pop($queue);
            $url = html_entity_decode(strtok($url, '#'));
            if (isset($seen[$url]) || str_contains($url, 'logout')) {
                continue;
            }
            $seen[$url] = true;

            // Fragments are where panels and forms keep their links
            foreach (str_contains($url, '/admin/') ? [[], ['X-Requested-With' => 'XMLHttpRequest']] : [[]] as $headers) {
                $response = $this->get($url, $headers);
                if ($response->getStatusCode() >= 400) {
                    $broken[] = "{$response->getStatusCode()} {$url} (linked from {$from})";
                }
                $html = $response->headers->get('content-type') === 'application/json' ? (string) $response->json('html') : (string) $response->getContent();
                preg_match_all('/<a\b[^>]*\bhref="([^"]*)"/', $html, $found);
                foreach ($found[1] as $href) {
                    if ($href === '') {
                        $broken[] = "Empty link on {$url}";
                    } elseif (str_starts_with($href, url('/'))) {
                        $queue[] = [$href, $url];
                    } elseif (str_starts_with($href, '#') && $href !== '#' && ! str_contains($html, 'id="' . substr($href, 1) . '"')) {
                        $broken[] = "{$href} has no target on {$url}";
                    }
                }
            }
        }

        $this->assertGreaterThan(8, count($seen));

        return array_unique($broken);
    }

    public function test_every_public_link_works(): void
    {
        $this->content(User::factory()->create(['role' => 'admin']));
        $this->assertSame([], $this->crawl([[url('/'), 'start']]));
    }

    public function test_every_public_link_works_on_an_empty_site(): void
    {
        $this->get('/')->assertOk();
        foreach (['about', 'courses.index', 'publications.index', 'blog.index', 'jobs.index', 'contact.show', 'login'] as $route) {
            $this->get(route($route))->assertOk();
        }
    }

    public function test_every_admin_link_works(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->content($admin);
        $this->assertSame([], $this->actingAs($admin)->crawl([[route('admin.dashboard'), 'start']]));
    }
}
