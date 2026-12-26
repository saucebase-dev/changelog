<?php

namespace Modules\Changelog\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Modules\Changelog\Database\Seeders\DatabaseSeeder;
use Modules\Changelog\Database\Seeders\ShowcaseChangelogDatabaseSeeder;
use Modules\Changelog\Models\Entry;
use Saucebase\Core\Testing\AssertsDemoAccounts;
use Tests\TestCase;

class ShowcaseTest extends TestCase
{
    use AssertsDemoAccounts;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    /** With and without a cover: the page has to look right both ways. */
    public function test_some_entries_have_a_cover(): void
    {
        $this->seed([DatabaseSeeder::class, ShowcaseChangelogDatabaseSeeder::class]);

        $this->assertSame(3, Entry::published()->whereHas('media')->count());
        $this->assertSame(1, Entry::published()->whereDoesntHave('media')->count());
    }

    public function test_seeding_twice_adds_the_entries_once(): void
    {
        $this->seed([DatabaseSeeder::class, ShowcaseChangelogDatabaseSeeder::class]);
        $count = Entry::published()->count();

        $this->seed(ShowcaseChangelogDatabaseSeeder::class);

        $this->assertGreaterThan(0, $count);
        $this->assertSame($count, Entry::published()->count());
    }

    /** The accounts the seeder declares (#[DemoAccount]) are the ones it creates. */
    public function test_every_declared_demo_account_is_created(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDemoAccountsSeeded(ShowcaseChangelogDatabaseSeeder::class);
    }
}
