<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Illuminate\Http\Request;
use Meetplume\Plume\Language;
use Meetplume\Plume\NavGroup;
use Meetplume\Plume\Page;
use Meetplume\Plume\Vault;

/**
 * Changelogs in a vault whose app picks the language, French being half translated.
 */
class ChangelogTestVault extends Vault
{
    protected string $prefix = '/product';

    protected string $path = __DIR__.'/../Unit/fixtures/changelog';

    protected string $layout = 'docs';

    public function navigation(): array
    {
        return [
            NavGroup::make('releases')->pages([
                Page::make('changelog/index')->slug('changelog')->layout('changelog'),
            ]),
        ];
    }

    public function pages(): array
    {
        return [
            Page::make('months/index')->slug('months')->layout('changelog'),
            Page::make('monthly/index')->slug('monthly')->layout('changelog'),
            Page::make('notes')->layout('changelog'),
        ];
    }

    public function languages(): array
    {
        return [
            Language::make('en', 'English')->default(),
            Language::make('fr', 'Français'),
        ];
    }

    public function languageFor(Request $request): ?string
    {
        return $request->query('lang') === 'fr' ? 'fr' : 'en';
    }

    public function canAccess(Request $request): bool
    {
        return true;
    }

    public function canSeePage(Request $request, string $key, array $frontmatter): bool
    {
        return ($frontmatter['internal'] ?? false) !== true || $request->query('staff') === '1';
    }
}
