---
title: Changelog
description: Gather release notes on one page, one file per version or per month.
---

# Changelog

A changelog is a folder: its `index.md` is the page, and every other file is a release.

```
content/docs/changelog/
├── index.md
├── 1.0.0.md
└── 1.1.0.md
```

Give the `index.md` the `changelog` layout. Its `title` and `description` open the page,
followed by its own text, if any.

```md
---
title: Changelog
description: What's new in Acme.
layout: changelog
---
```

In [Manual discovery](/docs/vaults/discovery), set the layout on the page instead:

```php
Page::make('changelog/index')->slug('changelog')->layout('changelog');
```

A `docs`, `wiki` or `api` vault that lists the page in its sidebar keeps the sidebar around
it. Left out of the sidebar, with `hidden: true` for instance, the page stands on its own,
full width.

## A release

```md
---
version: 1.1.0
date: 2026-11-12
---

## Added

- Export a project as PDF.

## Fixed

- The search finds accented words.
```

| Key       | Effect                                                            |
|-----------|-------------------------------------------------------------------|
| `date`    | The heading of the release, in the page's language. Sorts it.     |
| `version` | Shown beside the date. Quote a two-part one: `"1.10"`.            |
| `title`   | Replaces the date as heading.                                     |

The latest release comes first. Those without a `date` follow, sorted by file name:
for monthly notes, `2026-12.md` with `title: December 2026` is enough.

The page shows ten releases, then links to the older ones. The file name is the
release's anchor: `/docs/changelog#1.1.0`.

## Several releases in a file

When you release often, keep one file per month and give each release a heading, as in
[Keep a Changelog](https://keepachangelog.com):

```md
---
title: December 2026
---

## [1.2.0] - 2026-12-27

### Added

- Import a project from a CSV file.

## [1.1.1] - 2026-12-23

### Fixed

- The search finds accented words.
```

The page shows them as if each had its own file. The version, between brackets, is the
anchor. Text above the first release is left out.

::: note
- Files starting with `_` and subfolders are left out.
- `canSeePage()` applies to each release.
- In Auto discovery, releases are pages too. Add `hidden: true` to keep them out of the
  sidebar.
:::

## In your app

Open the page with [`?embed`](/docs/vaults/embedding) in a dialog to show what's new
without leaving the app:

```html
<iframe src="/docs/changelog?embed" title="What's new"></iframe>
```
