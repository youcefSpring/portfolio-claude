<?php

namespace Tests\Feature;

use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class SkillLogoTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    /**
     * Skill logos live under public/images/skills so they do not depend on the
     * public/storage symlink — clean up whatever a test uploaded.
     */
    protected function tearDown(): void
    {
        File::deleteDirectory(public_path('images/skills'));

        parent::tearDown();
    }

    public function test_skill_is_created_with_a_picked_logo(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.skills.store'), [
                'name' => 'Laravel',
                'simple_icon' => 'laravel',
                'is_featured' => '1',
            ])
            ->assertRedirect(route('admin.skills.index'));

        $skill = Skill::firstWhere('name', 'Laravel');

        $this->assertNotNull($skill);
        $this->assertSame('laravel', $skill->simple_icon);
        $this->assertTrue($skill->is_featured);
        $this->assertSame('laravel', $skill->slug);
        // Defaults fill in for the fields the simplified form no longer asks about.
        $this->assertSame('other', $skill->category);
        $this->assertSame(3, $skill->proficiency_level);
    }

    public function test_skill_is_created_with_an_uploaded_logo(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.skills.store'), [
                'name' => 'In House Tool',
                'logo' => UploadedFile::fake()->image('tool.png'),
            ])
            ->assertRedirect(route('admin.skills.index'));

        $skill = Skill::firstWhere('name', 'In House Tool');

        $this->assertNotNull($skill->logo);
        $this->assertStringStartsWith('images/skills/', $skill->logo);
        $this->assertFileExists(public_path($skill->logo));
    }

    public function test_picked_logo_is_updated(): void
    {
        $skill = Skill::create([
            'name' => 'React',
            'slug' => 'react',
            'category' => 'other',
            'proficiency_level' => 3,
            'simple_icon' => 'react',
        ]);

        $this->actingAs($this->admin())
            ->put(route('admin.skills.update', $skill), [
                'name' => 'React',
                'simple_icon' => 'vuedotjs',
            ])
            ->assertRedirect(route('admin.skills.index'));

        $this->assertSame('vuedotjs', $skill->fresh()->simple_icon);
        $this->assertFalse($skill->fresh()->is_featured);
    }

    public function test_uploaded_logo_replaces_the_old_file_and_can_be_removed(): void
    {
        $skill = Skill::create([
            'name' => 'Docker',
            'slug' => 'docker',
            'category' => 'other',
            'proficiency_level' => 3,
            'logo' => 'images/skills/' . UploadedFile::fake()
                ->image('old.png')
                ->move(public_path('images/skills'), 'old.png')
                ->getFilename(),
        ]);
        $oldLogo = $skill->logo;

        $this->actingAs($this->admin())
            ->put(route('admin.skills.update', $skill), [
                'name' => 'Docker',
                'logo' => UploadedFile::fake()->image('new.png'),
            ])
            ->assertRedirect(route('admin.skills.index'));

        $newLogo = $skill->fresh()->logo;
        $this->assertNotSame($oldLogo, $newLogo);
        $this->assertFileDoesNotExist(public_path($oldLogo));
        $this->assertFileExists(public_path($newLogo));

        $this->actingAs($this->admin())
            ->put(route('admin.skills.update', $skill), [
                'name' => 'Docker',
                'remove_logo' => '1',
            ]);

        $this->assertNull($skill->fresh()->logo);
        $this->assertFileDoesNotExist(public_path($newLogo));
    }

    public function test_featured_skill_logo_renders_on_the_homepage(): void
    {
        User::factory()->create(['role' => 'admin']);

        Skill::create([
            'name' => 'PHP',
            'slug' => 'php',
            'category' => 'other',
            'proficiency_level' => 3,
            'simple_icon' => 'php',
            'is_featured' => true,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('PHP')
            ->assertSee('simple-icons@latest/icons/php.svg', false);
    }

    public function test_skills_added_in_the_admin_appear_in_the_homepage_hero(): void
    {
        $this->actingAs($this->admin());
        $this->post(route('admin.skills.store'), ['name' => 'Laravel', 'simple_icon' => 'laravel', 'is_featured' => '1']);
        $this->post(route('admin.skills.store'), ['name' => 'Private Skill']);

        $html = $this->get('/')->assertOk()->getContent();
        $hero = substr($html, strpos($html, 'data-hero-skills'), strpos($html, '<h1') - strpos($html, 'data-hero-skills'));

        $this->assertStringContainsString('Laravel', $hero);
        $this->assertStringContainsString('icons/laravel.svg', $hero);
        $this->assertStringNotContainsString('Private Skill', $hero);
    }
}
