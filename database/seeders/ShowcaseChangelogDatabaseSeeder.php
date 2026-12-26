<?php

namespace Modules\Changelog\Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Modules\Changelog\Enums\EntryStatus;
use Modules\Changelog\Enums\EntryType;
use Modules\Changelog\Models\Entry;
use Saucebase\Core\Attributes\DemoAccount;
use Spatie\Permission\Models\Role;

#[DemoAccount('changelog@saucebase.dev', 'staff: the changelog admin')]
class ShowcaseChangelogDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // A staff account that sees only this module's admin area.
        Role::findOrCreate('changelog admin')->syncPermissions(['access admin panel', 'manage changelog']);
        $staff = User::firstOrCreate(
            ['email' => 'changelog@saucebase.dev'],
            ['name' => 'Changelog Admin', 'password' => bcrypt(config('saucebase.demo_password'))],
        );
        $staff->syncRoles('changelog admin');

        $entries = [
            [
                'title' => 'Dark mode, everywhere',
                'content' => '<p>Every page now has a dark theme. It follows your system by default, and you can pin light or dark from your settings.</p><ul><li>Charts and code blocks have their own dark colors</li><li>Your choice is kept on every device you sign in on</li></ul>',
                'type' => EntryType::New,
                'version' => 'v2.4.0',
                'cover' => 'dark-mode.jpg',
                'days' => 3,
            ],
            [
                'title' => 'Search finds what you meant',
                'content' => '<p>Results now forgive typos and put the closest match first. On large workspaces they also arrive about twice as fast.</p>',
                'type' => EntryType::Improved,
                'version' => 'v2.3.2',
                'cover' => 'search.jpg',
                'days' => 11,
            ],
            [
                'title' => 'Exports no longer stop at 10,000 rows',
                'content' => null,
                'type' => EntryType::Fixed,
                'version' => 'v2.3.1',
                'days' => 16,
            ],
            [
                'title' => 'Invite your team',
                'content' => '<p>Work on the same projects together. Invite people by email, choose what each of them can change, and see who did what.</p><h3>Roles</h3><p>Start with <strong>Owner</strong>, <strong>Editor</strong> and <strong>Viewer</strong>. You can change someone\'s role at any time.</p>',
                'type' => EntryType::New,
                'version' => 'v2.3.0',
                'cover' => 'invite-your-team.jpg',
                'days' => 34,
            ],
        ];

        foreach ($entries as $entry) {
            $published = Entry::firstOrCreate(['title' => $entry['title']], [
                'content' => $entry['content'],
                'type' => $entry['type'],
                'version' => $entry['version'],
                'status' => EntryStatus::Published,
                'published_at' => now()->subDays($entry['days']),
            ]);

            if (isset($entry['cover']) && ! $published->hasMedia('cover')) {
                $published->addMedia(__DIR__.'/../../resources/assets/images/'.$entry['cover'])
                    ->preservingOriginal()
                    ->toMediaCollection('cover', 'public');
            }
        }

        // What an import leaves for the admin to edit.
        Entry::firstOrCreate(['title' => 'Webhooks retry for a day before they give up'], [
            'type' => EntryType::Improved,
            'published_at' => now()->subDay(),
            'repository' => 'acme/app',
            'tag' => 'v2.4.1',
        ]);
    }
}
