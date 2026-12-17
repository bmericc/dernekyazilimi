<?php

namespace Modules\Admin\Tests\Feature;

use App\Models\User;
use App\Modules\ModuleOverrides;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModuleSettingsTest extends TestCase
{
    use RefreshDatabase;

    private string $path;

    protected function setUp(): void
    {
        parent::setUp();

        $this->path = sys_get_temp_dir().'/modules-'.uniqid().'.json';
        config(['modules.overrides_path' => $this->path]);
    }

    protected function tearDown(): void
    {
        @unlink($this->path);

        parent::tearDown();
    }

    public function test_only_owners_can_open_the_page(): void
    {
        $this->actingAs(User::factory()->create(['role' => 2]))->get('/admin/settings/modules')->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 1]))->get('/admin/settings/modules')->assertOk()->assertSee('Fonzip');
    }

    public function test_switches_are_saved_and_locked_modules_are_ignored(): void
    {
        $this->actingAs(User::factory()->create(['role' => 1]))
            ->put('/admin/settings/modules', ['modules' => ['donation', 'dues']])
            ->assertRedirect('/admin/settings/modules');

        $saved = ModuleOverrides::read($this->path);
        $this->assertTrue($saved['donation']);
        $this->assertFalse($saved['seminar']);
        $this->assertArrayNotHasKey('admin', $saved);
    }

    public function test_unknown_and_locked_names_are_rejected(): void
    {
        $owner = User::factory()->create(['role' => 1]);

        $this->actingAs($owner)->put('/admin/settings/modules', ['modules' => ['nope']])->assertSessionHasErrors('modules.0');
        $this->actingAs($owner)->put('/admin/settings/modules', ['modules' => ['admin']])->assertSessionHasErrors('modules.0');
        $this->assertFileDoesNotExist($this->path);
    }

    public function test_overrides_beat_the_environment_and_pull_in_requirements(): void
    {
        ModuleOverrides::write($this->path, ['donation' => false, 'seminar' => false, 'dues' => true, 'membership' => false, 'fonzip-import' => false]);

        $modules = new \App\Modules\ModuleManager(ModuleOverrides::apply(config('modules.modules'), $this->path));

        $this->assertTrue($modules->enabled('admin'));
        $this->assertFalse($modules->enabled('donation'));
        $this->assertFalse($modules->enabled('seminar'));
        $this->assertTrue($modules->enabled('dues'));
        $this->assertTrue($modules->enabled('membership'), 'required by dues');
        $this->assertSame(['dues'], array_values(array_intersect($modules->requiredBy('membership'), ['dues'])));
    }
}
