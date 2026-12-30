<?php

declare(strict_types=1);

namespace Meetplume\Plume;

use Illuminate\Http\Request;

/**
 * A changelog page: the `index.md` of a folder whose other files are the
 * releases, one file per version, or per month with a heading per release,
 * latest first.
 */
final readonly class Changelog
{
    public const int PER_PAGE = 10;

    /** A release inside a file, as in Keep a Changelog: `## [1.1.0] - 2026-12-27`. */
    private const string RELEASE_HEADING = '/^## \[([^\]]+)\](?:\([^)]*\))? [-–—] (\d{4}-\d{2}-\d{2})\s*$/';

    public function __construct(
        private Vault $vault,
        private Page $page,
        private ?string $language = null,
        private ?string $version = null,
    ) {}

    /**
     * The releases the reader of the request sees, dated ones first, then by
     * file name in natural order (`0.10.0` comes after `0.9.0`). Those of a same
     * day in a file keep the order they are written in.
     *
     * @return list<array{page: Page, id: string, title: ?string, date: ?string, version: ?string, content: string}>
     */
    public function releases(Request $request): array
    {
        $releases = [];

        foreach ($this->vault->folderPages($this->page, $this->language, $this->version) as $page) {
            if ($this->vault->pageIsVisible($request, $page, $this->language, $this->version)) {
                array_push($releases, ...$this->releasesOf($page));
            }
        }

        usort($releases, fn (array $a, array $b): int => ($b['date'] ?? '') <=> ($a['date'] ?? '') ?: strnatcmp($b['page']->key, $a['page']->key));

        return $releases;
    }

    /**
     * The releases of a file: one per release heading, or the whole file.
     *
     * @return list<array{page: Page, id: string, title: ?string, date: ?string, version: ?string, content: string}>
     */
    private function releasesOf(Page $page): array
    {
        $raw = (string) file_get_contents($this->vault->resolveFilePath($page, $this->language, $this->version));
        $releases = [];
        $fence = null;

        foreach (explode("\n", Frontmatter::strip($raw)) as $line) {
            if ($fence === null && preg_match(self::RELEASE_HEADING, $line, $matches) === 1) {
                $releases[] = ['page' => $page, 'id' => $matches[1], 'title' => null, 'date' => $matches[2], 'version' => $matches[1], 'content' => ''];

                continue;
            }

            if ($releases === []) {
                continue;
            }

            // A code block may show headings of its own.
            if (preg_match('/^\s*(`{3,}|~{3,})/', $line, $matches) === 1) {
                $fence = match (true) {
                    $fence === null => $matches[1],
                    str_starts_with($matches[1], $fence) => null,
                    default => $fence,
                };
            } elseif ($fence === null) {
                // Its groups take the level they have in a file of their own.
                $line = preg_replace('/^#(##+ )/', '$1', $line);
            }

            $releases[count($releases) - 1]['content'] .= $line."\n";
        }

        if ($releases === []) {
            return [$this->release($page, $raw)];
        }

        return array_map(fn (array $release): array => [...$release, 'content' => trim($release['content'])."\n"], $releases);
    }

    /**
     * @return array{page: Page, id: string, title: ?string, date: ?string, version: ?string, content: string}
     */
    private function release(Page $page, string $raw): array
    {
        $frontmatter = Frontmatter::parse($raw);
        $date = $this->date($frontmatter['date'] ?? null);
        $version = $frontmatter['version'] ?? null;
        $title = $frontmatter['title'] ?? null;

        // Without a date, something must still name the release.
        if ($title === null && $date === null) {
            $title = Frontmatter::firstHeading($raw) ?? (is_scalar($version) ? null : basename($page->key));
        }

        return [
            'page' => $page,
            'id' => basename($page->key),
            'title' => is_scalar($title) ? (string) $title : null,
            'date' => $date,
            'version' => is_scalar($version) ? (string) $version : null,
            'content' => Frontmatter::withoutTitle($raw),
        ];
    }

    /**
     * The day of a frontmatter date: YAML reads an unquoted one as a timestamp.
     */
    private function date(mixed $date): ?string
    {
        if (is_int($date)) {
            return gmdate('Y-m-d', $date);
        }

        $timestamp = is_string($date) ? strtotime($date) : false;

        return $timestamp === false ? null : date('Y-m-d', $timestamp);
    }
}
