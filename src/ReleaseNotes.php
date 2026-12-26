<?php

namespace Modules\Changelog;

use Illuminate\Support\Str;
use Modules\Changelog\Enums\EntryType;

/**
 * A GitHub release's notes, as a first draft for people who don't read pull requests:
 * no authors, no commit prefixes, and nothing that names or links to the repository,
 * which may be private.
 */
final class ReleaseNotes
{
    private const PREFIX = '(?:feat|fix|perf|refactor|chore|docs|style|test|build|ci|revert)(?:\([^)]*\))?!?:\s*';

    private const CONTRIBUTORS = '~^#+ New Contributors\s*$.*?(?=^#|^\**Full Changelog|\z)~msi';

    private readonly string $markdown;

    public function __construct(private readonly ?string $body, string $repository)
    {
        $name = preg_quote($repository, '~');
        // The website, the API, raw files and git itself; not a longer name that starts the same.
        $repositoryUrl = "(?:(?:https?://)?(?:[\w-]+\.)*github(?:usercontent)?\.com/(?:repos/)?|git@github\.com:){$name}(?:\.git\b)?(?![\w-]|\.\w)";

        $markdown = (string) preg_replace([
            '~<!--.*?-->~s',
            self::CONTRIBUTORS,
            '~^\**Full Changelog\**:.*$~mi',
            '~^#+ What.s Changed\s*$~miu',
            '~ by @\S+ in https://github\.com/\S+~i',
            // ([#12](…)) and ([ab12cd3](…)), as semantic-release writes them.
            '~\s*\(\[[^\]]*\]\(https://github\.com/[^)\s]*\)\)~i',
        ], '', str_replace("\r\n", "\n", (string) $body));

        $markdown = (string) preg_replace("~!?\[([^\]]*)\]\({$repositoryUrl}[^)\s]*\)~i", '$1', $markdown);
        $markdown = (string) preg_replace("~{$repositoryUrl}(?:[/?#][^\s)]*)?~i", '', $markdown);
        // acme/app#12 and acme/app@ab12cd3
        $markdown = (string) preg_replace("~(?<![\w./-]){$name}(?:#\d+|@[0-9a-f]{7,40})\b~i", '', $markdown);

        $this->markdown = trim((string) preg_replace_callback(
            '~^(\s*[*-]\s+)'.self::PREFIX.'(\S)~mu',
            fn (array $line): string => $line[1].mb_strtoupper($line[2]),
            $markdown,
        ));
    }

    /**
     * The notes' list items, as Markdown.
     *
     * @return list<string>
     */
    public function changes(): array
    {
        preg_match_all('~^[*-]\s+(.+)$~m', $this->markdown, $lines);

        return array_map(trim(...), $lines[1]);
    }

    /** The one change that is all the notes say, as plain text. */
    public function onlyChange(): ?string
    {
        $changes = $this->changes();

        return count($changes) === 1 && ! str_contains($this->markdown, "\n")
            ? trim(html_entity_decode(strip_tags(Str::inlineMarkdown($changes[0], ['html_input' => 'strip'])), ENT_QUOTES))
            : null;
    }

    public function html(): ?string
    {
        return $this->markdown === ''
            ? null
            : Str::markdown($this->markdown, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }

    /** A guess from the commit prefixes, or the headings semantic-release writes. */
    public function type(): EntryType
    {
        // Its list names people, not changes.
        $body = (string) preg_replace(self::CONTRIBUTORS, '', str_replace("\r\n", "\n", (string) $this->body));

        if (preg_match('~^\s*[*-]\s+feat\b|^#+ Features\b~mi', $body)) {
            return EntryType::New;
        }

        // Under these headings the lines have lost their prefix.
        preg_match_all('~^###+ (.+?)\s*$~m', $body, $headings);

        if ($headings[1] !== [] && array_unique($headings[1]) === ['Bug Fixes']) {
            return EntryType::Fixed;
        }

        $fixes = preg_match_all('~^\s*[*-]\s+fix\b~mi', $body);

        return $fixes > 0 && $fixes === preg_match_all('~^\s*[*-]\s+\S~m', $body)
            ? EntryType::Fixed
            : EntryType::Improved;
    }
}
