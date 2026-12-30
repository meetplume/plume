<?php

declare(strict_types=1);

use Meetplume\Plume\Plume;
use Tests\Fixtures\ChangelogTestVault;

beforeEach(function (): void {
    app()->forgetInstance(Plume::class);
    app(Plume::class)->configure()->vaults([ChangelogTestVault::class]);
    app(Plume::class)->getConfiguration()->boot();
});

function changelogProps(string $url): array
{
    return test()->get($url, ['X-Inertia' => 'true'])->assertOk()->json('props');
}

it('gathers the files of the folder, latest first', function (): void {
    $props = changelogProps('/product/changelog');

    expect($props['layout'])->toBe('changelog')
        ->and($props['title'])->toBe('Changelog')
        ->and($props['content'])->toBe('')
        ->and(array_column($props['releases'], 'id'))->toBe([
            '0.11.0', '0.10.0', '0.9.0', '0.8.0', '0.7.0', '0.6.0', '0.5.0', '0.4.0', '0.3.0', '0.2.0',
        ])
        ->and($props['releases'][0])->toBe([
            'id' => '0.11.0',
            'title' => null,
            'date' => '2026-03-11',
            'version' => '0.11.0',
            'content' => "## Added\n\n- Feature 11.\n",
            'contentAssetBase' => '/product/_content/en/changelog',
        ]);
});

it('keeps the older releases for the next page', function (): void {
    $first = changelogProps('/product/changelog');
    $second = changelogProps('/product/changelog?page=2');

    expect($first['newer'])->toBeNull()
        ->and($first['older'])->toBe([
            'release' => ['title' => null, 'date' => '2026-03-01', 'version' => '0.1.0'],
            'href' => '/product/changelog?page=2',
        ])
        ->and(array_column($second['releases'], 'id'))->toBe(['0.1.0'])
        ->and($second['older'])->toBeNull()
        ->and($second['newer']['release']['version'])->toBe('0.2.0')
        ->and($second['newer']['href'])->toBe('/product/changelog');
});

it('answers 404 for a page of releases that does not exist', function (string $page): void {
    $this->get('/product/changelog?page='.$page)->assertNotFound();
})->with(['0', '3', 'latest']);

it('leaves out a release the reader does not see', function (): void {
    expect(array_column(changelogProps('/product/changelog')['releases'], 'id'))->not->toContain('0.11.1')
        ->and(array_column(changelogProps('/product/changelog?staff=1')['releases'], 'id'))->toContain('0.11.1');
});

it('shows a release not translated yet in the default language, with its images', function (): void {
    [$translated, $fallback] = changelogProps('/product/changelog?lang=fr')['releases'];

    expect($translated['content'])->toContain('Fonction 11')
        ->and($translated['contentAssetBase'])->toBe('/product/_content/fr/changelog')
        ->and($fallback['content'])->toContain('Feature 10')
        ->and($fallback['contentAssetBase'])->toBe('/product/_content/en/changelog');
});

it('names a release without a date after its heading or its file', function (): void {
    $releases = changelogProps('/product/months')['releases'];

    expect(array_column($releases, 'title', 'id'))->toBe([
        'quoted' => null,
        '2026-12' => 'December 2026',
        '2026-11' => '2026-11',
    ])
        ->and($releases[0]['date'])->toBe('2026-10-05')
        ->and($releases[1]['content'])->toBe("## Tasks\n\n- One list.\n");
});

it('splits a file into the releases it holds', function (): void {
    $releases = changelogProps('/product/monthly')['releases'];

    expect(array_column($releases, 'date', 'id'))->toBe([
        'bbb1111' => '2026-12-27',
        'ccc1111' => '2026-12-27',
        'aaa1111' => '2026-11-30',
    ])
        ->and($releases[0]['title'])->toBeNull()
        ->and($releases[0]['version'])->toBe('bbb1111')
        ->and($releases[0]['content'])->toBe("## Added\n\n- Second of the day.\n\n```md\n## [1.0.0] - 2020-01-01\n~~~\n### Added\n```\n\n## Fixed\n\n- Search.\n")
        ->and($releases[1]['content'])->toBe("## Added\n\n- First of the day.\n");
});

it('serves a changelog written in a single file as it is', function (): void {
    $props = changelogProps('/product/notes');

    expect($props)->not->toHaveKey('releases')
        ->and($props['content'])->toContain('One file.');
});

it('keeps the sidebar of the documentation that lists it', function (): void {
    expect(changelogProps('/product/changelog')['sidebar'])->toBeTrue();
});

it('stands on its own when the sidebar does not list it', function (): void {
    expect(changelogProps('/product/months')['sidebar'])->toBeFalse();
});

it('knows which vaults have a sidebar', function (string $layout, bool $sidebar): void {
    $vault = new class($layout) extends ChangelogTestVault
    {
        public function __construct(string $layout)
        {
            $this->layout = $layout;
        }
    };

    expect($vault->hasSidebar())->toBe($sidebar);
})->with([['docs', true], ['wiki', true], ['api', true], ['page', false], ['blog', false], ['changelog', false]]);
