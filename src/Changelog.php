<?php

declare(strict_types=1);

namespace Meetplume\Plume;

use Illuminate\Http\Request;

/**
 * A changelog page: the `index.md` of a folder whose other files are the
 * releases, one file per version or per month, latest first.
 */
final readonly class Changelog
{
    public const int PER_PAGE = 10;

    public function __construct(
        private Vault $vault,
        private Page $page,
        private ?string $language = null,
        private ?string $version = null,
    ) {}

    /**
     * The releases the reader of the request sees, dated ones first, then by
     * file name in natural order (`0.10.0` comes after `0.9.0`).
     *
     * @return list<array{page: Page, id: string, title: ?string, date: ?string, version: ?string, content: string}>
     */
    public function releases(Request $request): array
    {
        $releases = [];

        foreach ($this->vault->folderPages($this->page, $this->language, $this->version) as $page) {
            if ($this->vault->pageIsVisible($request, $page, $this->language, $this->version)) {
                $releases[] = $this->release($page);
            }
        }

        usort($releases, fn (array $a, array $b): int => ($b['date'] ?? '') <=> ($a['date'] ?? '') ?: strnatcmp($b['id'], $a['id']));

        return $releases;
    }

    /**
     * @return array{page: Page, id: string, title: ?string, date: ?string, version: ?string, content: string}
     */
    private function release(Page $page): array
    {
        $raw = (string) file_get_contents($this->vault->resolveFilePath($page, $this->language, $this->version));
        $frontmatter = Frontmatter::parse($raw);
        $date = self::date($frontmatter['date'] ?? null);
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
    private static function date(mixed $date): ?string
    {
        if (is_int($date)) {
            return gmdate('Y-m-d', $date);
        }

        $timestamp = is_string($date) ? strtotime($date) : false;

        return $timestamp === false ? null : date('Y-m-d', $timestamp);
    }
}
