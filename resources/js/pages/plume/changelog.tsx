import { type ChangelogRelease, type ReleaseName, Changelog, releaseHeading, useLocale } from '@/components/plume/changelog';
import { type DocsFooterProps, DocsFooter } from '@/components/plume/docs-footer';
import { type DocsHeaderProps, DocsHeader } from '@/components/plume/docs-header';
import { type PlumePageContext, MarkdownRenderer } from '@/components/plume/markdown-renderer';
import { type BackLink } from '@/components/plume/sidebar-nav';
import { formatDate } from '@/lib/dates';
import { useTexts } from '@/lib/texts';
import { Head } from '@inertiajs/react';

interface ReleasesLink {
    release: ReleaseName;
    href: string;
}

interface ChangelogPageProps extends PlumePageContext {
    layout: 'changelog';
    header?: DocsHeaderProps;
    footer?: DocsFooterProps;
    languages?: DocsHeaderProps['languages'];
    site?: { name: string; logo: string | null; logoDark: string | null };
    searchIndexUrl?: string | null;
    backLink?: BackLink | null;
    /** Missing when the page's own Markdown is the changelog. */
    releases?: ChangelogRelease[];
    newer?: ReleasesLink | null;
    older?: ReleasesLink | null;
}

export default function ChangelogLayout(page: ChangelogPageProps) {
    const t = useTexts();
    const locale = useLocale();
    const date = page.meta?.date as string | number | undefined;

    // The version names a page of releases better than a date does.
    const name = (release: ReleaseName) => release.version ?? releaseHeading(release, locale);

    return (
        <>
            <Head>
                {page.title && <title>{page.title}</title>}
                {page.description && <meta name="description" content={page.description} />}
            </Head>
            <DocsHeader
                {...page.header}
                links={[...(page.header?.links ?? []), ...(page.backLink ? [page.backLink] : [])]}
                collectionTitle={page.site?.name}
                languages={page.languages}
                searchIndexUrl={page.searchIndexUrl}
            />
            {page.releases ? (
                <div className="mx-auto max-w-5xl px-6">
                    <main className="pt-16">
                        <div className="border-b border-border pb-12">
                            {page.title && <h1 className="text-4xl font-bold tracking-tight">{page.title}</h1>}
                            {page.description && <p className="mt-3 text-muted-foreground">{page.description}</p>}
                            {page.content.trim() !== '' && (
                                <div className="prose mt-6 max-w-none dark:prose-invert">
                                    <MarkdownRenderer page={page} />
                                </div>
                            )}
                        </div>
                        <div className="pt-14">
                            <Changelog page={page} releases={page.releases} />
                        </div>
                    </main>
                    <DocsFooter
                        {...page.footer}
                        className="border-border lg:max-w-none"
                        prev={
                            page.newer && {
                                caption: t('Newer'),
                                label: t(':release and later').replace(':release', name(page.newer.release)),
                                href: page.newer.href,
                            }
                        }
                        next={
                            page.older && {
                                caption: t('Older'),
                                label: t(':release and earlier').replace(':release', name(page.older.release)),
                                href: page.older.href,
                            }
                        }
                    />
                </div>
            ) : (
                <>
                    <article className="mx-auto prose max-w-full px-6 py-12 lg:max-w-3xl dark:prose-invert">
                        {page.title && <h1>{page.title}</h1>}
                        {date && <time className="text-sm text-muted-foreground">{formatDate(date, locale)}</time>}
                        <MarkdownRenderer page={page} />
                    </article>
                    <DocsFooter {...page.footer} />
                </>
            )}
        </>
    );
}
