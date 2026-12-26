<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureStaff;
use App\Models\BlogPost;
use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class AdminAreaTest extends TestCase
{
    use RefreshDatabase;

    private function message(): ContactMessage
    {
        return ContactMessage::create(['name' => 'A', 'email' => 'a@example.com', 'subject' => "It's", 'message' => "Line one\nLine 'two'", 'status' => 'unread']);
    }

    public function test_only_staff_roles_reach_the_admin_area(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'editor']))->get(route('admin.dashboard'))->assertOk();

        // The users table only allows staff roles today, so check the guard itself
        $request = Request::create('/admin/dashboard');
        $request->setUserResolver(fn () => new User(['role' => 'visitor']));
        $this->expectException(HttpException::class);
        (new EnsureStaff)->handle($request, fn () => response('ok'));
    }

    public function test_the_layout_shows_the_signed_in_user_and_unread_count(): void
    {
        $this->message();

        $this->actingAs(User::factory()->create(['role' => 'admin', 'name' => 'Real Name']))
            ->get(route('admin.dashboard'))
            ->assertSee('Real Name')->assertSee('1 unread message')->assertDontSee('Sarah Johnson');
    }

    public function test_message_actions_work(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $first = $this->message();
        $second = $this->message();

        $this->post(route('admin.contact.mark-all-read'))->assertRedirect(route('admin.contact.index'));
        $this->assertSame(0, ContactMessage::unread()->count());

        $this->get(route('admin.contact.show', $first))->assertRedirect(route('admin.contact.index', ['open' => 'show:' . $first->id]));
        $this->put(route('admin.contact.update-status', $first), ['status' => 'spam'])->assertSessionHasNoErrors();
        $this->assertSame('spam', $first->refresh()->status);

        $this->delete(route('admin.contact.bulk-delete'), ['message_ids' => [$first->id, $second->id]])->assertSessionHas('success');
        $this->assertSame(0, ContactMessage::count());
    }

    public function test_a_post_can_be_saved_without_changing_its_slug(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $post = BlogPost::create(['user_id' => $admin->id, 'title' => 'Hello', 'content' => str_repeat('a', 120), 'status' => 'published', 'published_at' => now()->subDay()]);

        $this->actingAs($admin)->put(route('admin.blog.update', $post), [
            'title' => 'Hello', 'slug' => 'hello', 'content' => str_repeat('b', 120), 'status' => 'published',
        ])->assertSessionHasNoErrors();

        $this->get(route('admin.blog.show', $post), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertJsonPath('title', 'Hello');
    }
}
