<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TagAdminTest extends TestCase
{
    use RefreshDatabase;

    private const AJAX = ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'];

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($this->admin);
    }

    private function usedTag(string $name = 'Used'): Tag
    {
        $tag = Tag::create(['name' => $name]);
        Project::create(['user_id' => $this->admin->id, 'title' => 'Drone app', 'description' => 'x', 'status' => 'active'])
            ->tags()->attach($tag);

        return $tag;
    }

    public function test_the_page_and_its_fragments_load(): void
    {
        $tag = $this->usedTag();

        $this->get(route('admin.tags.index'))->assertOk()->assertSee('data-crud=', false)->assertSee('1 item');
        $this->get(route('admin.tags.index'), self::AJAX)->assertOk()->assertJsonStructure(['title', 'html'])
            ->assertHeader('Vary', 'X-Requested-With');
        $this->get(route('admin.tags.create'), self::AJAX)->assertJsonPath('title', 'Add tag');
        $this->get(route('admin.tags.edit', $tag), self::AJAX)->assertJsonPath('title', 'Edit tag');
        $this->assertStringContainsString('Drone app', $this->get(route('admin.tags.show', $tag), self::AJAX)->json('html'));
    }

    public function test_old_urls_open_the_item_on_the_list_page(): void
    {
        $tag = Tag::create(['name' => 'PHP']);

        $this->get(route('admin.tags.create'))->assertRedirect(route('admin.tags.index', ['open' => 'create']));
        $this->get(route('admin.tags.show', $tag))->assertRedirect(route('admin.tags.index', ['open' => 'show:php']));
        $this->get(route('admin.tags.edit', $tag))->assertRedirect(route('admin.tags.index', ['open' => 'edit:php']));
    }

    public function test_a_tag_is_created_and_updated(): void
    {
        $this->post(route('admin.tags.store'), ['name' => 'Machine Learning', 'slug' => ''], self::AJAX)->assertOk();
        $tag = Tag::sole();
        $this->assertSame('machine-learning', $tag->slug);

        // Saving without changes used to fail with "already exists"
        $this->put(route('admin.tags.update', $tag), ['name' => $tag->name, 'slug' => $tag->slug], self::AJAX)->assertOk();

        // The slug follows a rename, unless one was typed
        $this->put(route('admin.tags.update', $tag), ['name' => 'AI', 'slug' => 'machine-learning'], self::AJAX)->assertOk();
        $this->assertSame('ai', $tag->refresh()->slug);
        $this->put(route('admin.tags.update', $tag), ['name' => 'AI tools', 'slug' => 'custom'], self::AJAX)->assertOk();
        $this->assertSame('custom', $tag->refresh()->slug);
    }

    public function test_invalid_tags_are_rejected(): void
    {
        Tag::create(['name' => 'C']);

        $this->post(route('admin.tags.store'), ['name' => ''], self::AJAX)->assertJsonValidationErrors('name');
        $this->post(route('admin.tags.store'), ['name' => 'C++'], self::AJAX)->assertJsonValidationErrors('slug');
        $this->post(route('admin.tags.store'), ['name' => '++'], self::AJAX)->assertJsonValidationErrors('slug');
        $this->post(route('admin.tags.store'), ['name' => 'Create'], self::AJAX)->assertJsonValidationErrors('slug');
    }

    public function test_only_unused_tags_can_be_deleted(): void
    {
        $used = $this->usedTag();
        $free = Tag::create(['name' => 'Free']);
        Tag::create(['name' => 'Also free']);

        $this->delete(route('admin.tags.destroy', $used), [], self::AJAX)->assertStatus(409);
        $this->delete(route('admin.tags.destroy', $free), [], self::AJAX)->assertOk();
        $this->delete(route('admin.tags.bulk-delete-unused'), [], self::AJAX)->assertOk();

        $this->assertSame(['Used'], Tag::pluck('name')->all());
    }

    public function test_search_filters_and_sorting(): void
    {
        $this->usedTag('Zeta');
        Tag::create(['name' => 'Alpha']);
        $html = fn ($query) => $this->get(route('admin.tags.index', $query), self::AJAX)->json('html');

        $this->assertStringNotContainsString('Alpha', $html(['search' => 'zet']));
        $this->assertStringNotContainsString('Zeta', $html(['usage' => 'unused']));
        $this->assertLessThan(strpos($html(['sort' => 'usage']), 'Alpha'), strpos($html(['sort' => 'usage']), 'Zeta'));
    }
}
