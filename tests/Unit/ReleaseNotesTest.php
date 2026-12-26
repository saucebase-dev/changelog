<?php

namespace Modules\Changelog\Tests\Unit;

use Modules\Changelog\Enums\EntryType;
use Modules\Changelog\ReleaseNotes;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ReleaseNotesTest extends TestCase
{
    /** What GitHub's "Generate release notes" button writes. */
    private const GENERATED = <<<'MD'
        <!-- Release notes generated using configuration in .github/release.yml at main -->

        ## What's Changed
        * feat(auth): sign in with a passkey by @octocat in https://github.com/acme/secret/pull/77
        * fix: the menu closes on Escape by @hubot in https://github.com/acme/secret/pull/78

        ## New Contributors
        * @hubot made their first contribution in https://github.com/acme/secret/pull/78

        **Full Changelog**: https://github.com/acme/secret/compare/v1.0.0...v1.1.0
        MD;

    public function test_generated_notes_keep_only_the_changes(): void
    {
        $notes = new ReleaseNotes(self::GENERATED, 'acme/secret');

        $this->assertSame(['Sign in with a passkey', 'The menu closes on Escape'], $notes->changes());
        $this->assertStringContainsString('<li>Sign in with a passkey</li>', $notes->html());
    }

    public function test_nothing_in_the_text_points_at_the_repository_or_its_authors(): void
    {
        $body = self::GENERATED."\n\nSee [the guide](https://github.com/Acme/Secret/blob/main/GUIDE.md), https://github.com/acme/secret/issues/4 and [our docs](https://acme.test/docs).";

        $html = (new ReleaseNotes($body, 'acme/secret'))->html();

        $this->assertStringNotContainsStringIgnoringCase('acme/secret', $html);
        $this->assertStringNotContainsString('octocat', $html);
        $this->assertStringNotContainsString('hubot', $html);
        $this->assertStringContainsString('the guide', $html);
        $this->assertStringContainsString('https://acme.test/docs', $html);
    }

    /** Every way GitHub writes a repository, in prose and at the end of a sentence. */
    public function test_no_address_or_reference_names_the_repository(): void
    {
        $html = (new ReleaseNotes(<<<'MD'
            Read https://github.com/acme/secret. Also http://www.github.com/acme/secret/pull/3, https://api.github.com/repos/acme/secret
            ![shot](https://raw.githubusercontent.com/acme/secret/main/a.png) and [notes](https://github.com/acme/secret).
            Closes acme/secret#12, clone git@github.com:acme/secret.git but keep https://github.com/acme/secret-sauce and acme/secretary#3
            MD, 'acme/secret'))->html();

        $this->assertDoesNotMatchRegularExpression('~acme/secret(?![\w-])~i', $html);
        $this->assertStringContainsString('https://github.com/acme/secret-sauce', $html);
        $this->assertStringContainsString('acme/secretary#3', $html);
        $this->assertStringContainsString('notes', $html);
    }

    public function test_semantic_release_notes_lose_their_commit_links(): void
    {
        $notes = new ReleaseNotes(<<<'MD'
            ### Bug Fixes

            * **auth:** keep the session ([#12](https://github.com/acme/app/issues/12)) ([ab12cd3](https://github.com/acme/app/commit/ab12cd3))
            MD, 'acme/app');

        $this->assertSame(['**auth:** keep the session'], $notes->changes());
    }

    public function test_html_in_the_notes_is_dropped(): void
    {
        $html = (new ReleaseNotes("Hello <script>alert(1)</script>\n\n[x](javascript:alert(1))", 'acme/app'))->html();

        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('javascript:', $html);
    }

    public function test_empty_notes_have_no_html(): void
    {
        $this->assertNull((new ReleaseNotes(null, 'acme/app'))->html());
        $this->assertNull((new ReleaseNotes('**Full Changelog**: https://github.com/acme/app/commits/v1', 'acme/app'))->html());
    }

    /** @return array<string, array{string, EntryType}> */
    public static function types(): array
    {
        return [
            'a feature among fixes' => ["* fix: a\n* feat: b", EntryType::New],
            'only fixes' => ["* fix: a\n* fix(ui): b", EntryType::Fixed],
            'anything else' => ["* chore: a\n* fix: b", EntryType::Improved],
            'a fix by a new contributor' => ["## What's Changed\n* fix: a by @hubot in https://github.com/acme/app/pull/7\n\n## New Contributors\n* @hubot made their first contribution in https://github.com/acme/app/pull/7\n\n**Full Changelog**: https://github.com/acme/app/compare/v1...v2", EntryType::Fixed],
            'plain words' => ['We made it faster.', EntryType::Improved],
            'semantic-release fixes' => ["## [1.2.4](https://github.com/acme/app/compare/v1.2.3...v1.2.4) (2026-12-01)\n\n### Bug Fixes\n\n* **auth:** keep the session", EntryType::Fixed],
            'semantic-release fixes and speed' => ["### Bug Fixes\n\n* one\n\n### Performance Improvements\n\n* two", EntryType::Improved],
        ];
    }

    #[DataProvider('types')]
    public function test_the_commit_prefixes_suggest_a_type(string $body, EntryType $type): void
    {
        $this->assertSame($type, (new ReleaseNotes($body, 'acme/app'))->type());
    }
}
