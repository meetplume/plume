import { type PlumePageContext, MarkdownRenderer } from '@/components/plume/markdown-renderer';
import { formatDate } from '@/lib/dates';
import { cn } from '@/lib/utils';
import { usePage } from '@inertiajs/react';
import { useMemo } from 'react';

export interface ReleaseName {
    title: string | null;
    date: string | null;
    version: string | null;
}

export interface ChangelogRelease extends ReleaseName {
    /** The anchor of the release: its file name, or its version in a file of several. */
    id: string;
    content: string;
    contentAssetBase: string;
}

export function useLocale(): string {
    const { locale } = usePage().props as { locale?: string };

    return locale ?? 'en';
}

/** What a release goes by: its title, else its date, else its version. */
export function releaseHeading(release: ReleaseName, locale: string): string {
    return release.title ?? (release.date ? formatDate(release.date, locale) : (release.version ?? ''));
}

interface ChangelogProps {
    page: PlumePageContext;
    releases: ChangelogRelease[];
    proseSize?: string;
}

/**
 * The releases, one under the other: the date beside the changes where there is
 * room, above them on a phone or in a narrow frame.
 */
export function Changelog({ page, releases, proseSize }: ChangelogProps) {
    return (
        <div className="@container">
            {releases.map((release) => (
                <Release key={release.id} page={page} release={release} proseSize={proseSize} />
            ))}
        </div>
    );
}

function Release({ page, release, proseSize }: { page: PlumePageContext; release: ChangelogRelease; proseSize?: string }) {
    const heading = releaseHeading(release, useLocale());
    const context = useMemo(
        () => ({ ...page, content: release.content, contentAssetBase: release.contentAssetBase }),
        [page, release.content, release.contentAssetBase],
    );

    return (
        <section
            id={release.id}
            className="plume-release grid scroll-mt-(--plume-header-height) gap-x-16 gap-y-5 border-t border-border py-10 first:border-t-0 first:pt-0 @3xl:grid-cols-[11rem_minmax(0,1fr)] @3xl:py-14"
        >
            <div className="flex items-center justify-between gap-3 self-start @3xl:sticky @3xl:top-[calc(var(--plume-header-height)+2rem)] @3xl:flex-col @3xl:items-start">
                <h2 className="leading-7 font-semibold">
                    <a href={`#${release.id}`} className="underline-offset-4 hover:underline">
                        {heading}
                    </a>
                </h2>
                {release.version && release.version !== heading && (
                    <span className="shrink-0 rounded-full bg-muted px-2.5 py-0.5 font-mono text-[0.8125rem] text-muted-foreground">
                        {release.version}
                    </span>
                )}
            </div>
            <div className={cn('prose max-w-none min-w-0 dark:prose-invert', proseSize)}>
                <MarkdownRenderer page={context} headingIdPrefix={`${release.id}-`} />
            </div>
        </section>
    );
}
