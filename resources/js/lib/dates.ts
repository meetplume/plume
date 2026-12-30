/**
 * A frontmatter date in the page's language: “November 12, 2026”. YAML turns an
 * unquoted date into a timestamp in seconds. A text that is no date stays as it is.
 */
export function formatDate(date: string | number, locale: string): string {
    const parsed = new Date(typeof date === 'number' ? date * 1000 : date);

    if (Number.isNaN(parsed.getTime())) return String(date);

    return new Intl.DateTimeFormat(locale.replace('_', '-'), { dateStyle: 'long', timeZone: 'UTC' }).format(parsed);
}
