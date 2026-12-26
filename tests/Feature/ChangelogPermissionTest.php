<?php

namespace Modules\Changelog\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Changelog\Database\Seeders\DatabaseSeeder;
use Modules\Changelog\Filament\Pages\ChangelogSettings;
use Modules\Changelog\Filament\Resources\Entries\EntryResource;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ChangelogPermissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    /** @return array<string, array{class-string}> */
    public static function pages(): array
    {
        return ['entries' => [EntryResource::class], 'settings' => [ChangelogSettings::class]];
    }

    #[DataProvider('pages')]
    public function test_a_changelog_admin_can_open_it(string $page): void
    {
        $this->actingAs($this->staff('access admin panel', 'manage changelog'))->get($page::getUrl())->assertOk();
    }

    #[DataProvider('pages')]
    public function test_panel_access_alone_does_not_open_it(string $page): void
    {
        $this->actingAs($this->staff('access admin panel'))->get($page::getUrl())->assertForbidden();
    }

    private function staff(string ...$permissions): User
    {
        Permission::findOrCreate('access admin panel');

        return User::factory()->create(['email_verified_at' => now()])->givePermissionTo($permissions);
    }
}
