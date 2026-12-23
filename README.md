# DokuWiki FileImport Plugin

The **[fileimport plugin](https://www.dokuwiki.org/plugin:fileimport)** imports the contents of a ZIP archive into DokuWiki as wiki pages and media files.

The archive is analyzed first. FileImport displays a preview of the detected entries, allowing the user to select which pages and media files should be imported. The selected entries are imported into a target namespace while preserving the directory structure contained in the ZIP archive.

## Features

- Import wiki pages and media files from a ZIP archive
- Preview detected files before importing
- Select or deselect individual entries, or all entries
- Display ZIP source paths, DokuWiki target IDs, planned actions, statuses, and modification dates
- Detect existing pages and media files
- Filter existing entries by modification date
- Save wiki pages using DokuWiki's `saveWikiText()` function
- Save media files using DokuWiki's `media_save()` function
- Preserve the ZIP directory structure
- Ignore common operating-system files and macOS metadata
- Adjust absolute wiki links, Include Plugin references, and configured media-link syntax to the target namespace
- Display an import summary and detailed error messages

## Requirements

- DokuWiki 2025-05-14b "Librarian" or a compatible version
- PHP with the ZIP extension enabled (`ZipArchive`)
- Write permissions for the DokuWiki data directory, including `data/meta/fileimport/`
- Permission to create or edit the target wiki pages and media files

The PHP `ZipArchive` class must be available. Without it, ZIP archives cannot be analyzed or imported.

## Installation

Install the plugin in:

```text
lib/plugins/fileimport/
```

The main plugin files are:

```text
fileimport/
├── action.php
├── syntax.php
├── zipreader.php
├── scripts/
│   └── script.js
├── conf/
│   ├── default.php
│   └── metadata.php
├── lang/
│   └── de/
│       └── settings.php
└── plugin.info.txt
```

## Usage

### Opening FileImport

Use the following syntax on a wiki page:

```text
{{fileimport}}
```

An optional target namespace can be specified:

```text
{{fileimport namespace=abteilungen:ks:anleitungen}}
```

If `namespace` is omitted, the namespace of the current wiki page is used.

### Upload and preview

1. Select the ZIP archive.
2. Specify the target namespace and the behavior for entries that already exist, as offered by the interface.
3. Start the preview.
4. Review the detected pages and media files.
5. Select the entries to be imported.
6. Click **Start import**.

The preview includes, among other things:

- a selection checkbox for each entry
- entry type (wiki page or media file)
- path inside the ZIP archive
- target page ID or media ID
- planned action and status
- modification date of an existing entry

Only entries selected when **Start import** is clicked are processed.

## ZIP archive structure

FileImport expects the archive to contain a top-level directory. This first directory is used as the root of the import. Subdirectories below it are converted into DokuWiki namespaces.

Example ZIP structure:

```text
Anleitungen/
├── anleitungen-dos.txt
├── datumuhrzeit-dos.txt
└── Unterordner/
    └── trommelabgleich-dos.txt
```

If the target namespace is:

```text
technik:import:2026
```

the resulting wiki page IDs are:

```text
technik:import:2026:Anleitungen:anleitungen-dos
technik:import:2026:Anleitungen:datumuhrzeit-dos
technik:import:2026:Anleitungen:unterordner:trommelabgleich-dos
```

The `.txt` extension is removed when a ZIP entry is converted into a wiki page ID. The same directory mapping is applied to media files, whose file extensions are retained.

## Wiki pages

Files with the `.txt` extension are imported as DokuWiki wiki pages. For example, `Anleitungen/installation.txt` becomes a page below the target namespace and the ZIP archive's top-level directory.

Wiki pages are saved using DokuWiki's `saveWikiText()` function.

## Media files

Files other than `.txt` files are treated as media-file candidates.

Media files are imported using DokuWiki's `media_save()` function. DokuWiki's normal media checks and permissions are therefore applied. The file extension must be permitted by the DokuWiki configuration; FileImport does not bypass DokuWiki's restrictions.

The media ID is derived from the target namespace and the relative path inside the ZIP archive. The original file extension is retained.

## Existing pages and media files

During preview, FileImport checks whether each target page or media file already exists. The preview indicates whether an entry is new or already present and displays the planned action according to the selected overwrite behavior.

For existing entries, the modification date of the current wiki page or media file is displayed. Where supported by the preview, the target can be opened directly in a new browser tab.

## Date filter

The preview provides the **Deselect changes up to** date filter.

Enter a date and click **Apply** to deselect existing entries whose modification date is on or after the specified date. New entries without an existing modification date remain selected.

The date filter only changes the current selection in the preview. It does not modify or delete files in the wiki.

## Automatic file filtering

FileImport automatically ignores common operating-system files and metadata that should not be imported:

- `desktop.ini`
- `Thumbs.db`
- `ehthumbs.db`
- `.DS_Store`
- files whose names start with `._`
- the `__MACOSX` directory and all its contents

These entries are excluded during ZIP analysis and do not appear in the import preview.

## Wiki link adjustment

When importing pages into a different namespace, absolute wiki links may need to be adjusted to point to the corresponding pages in the new location.

For example, if the target namespace is:

```text
nl:redaktionssystem
```

this link:

```text
[[redaktionssystem:ccms:infprod:tbl:original-betriebsanleitung]]
```

is changed to:

```text
[[nl:redaktionssystem:ccms:infprod:tbl:original-betriebsanleitung]]
```

The final component of the target namespace is recognized to prevent it from being added twice.

A link that already contains the complete target namespace is left unchanged. Relative links without a namespace separator, links using `.:` or `..:`, and external links such as `http:`, `https:`, `mailto:`, and `ftp:` are not adjusted.

A leading colon indicating an absolute DokuWiki link is preserved. Alternative link text is also preserved:

```text
[[redaktionssystem:ccms:infprod:tbl:original-betriebsanleitung|Operating instructions]]
```

## Include Plugin

FileImport also adjusts references made with the DokuWiki Include Plugin:

```text
{{page>redaktionssystem:ccms:infprod:tbl:original-betriebsanleitung}}
{{section>redaktionssystem:ccms:infprod:tbl:original-betriebsanleitung}}
```

With the target namespace `nl:redaktionssystem`, the references become:

```text
{{page>nl:redaktionssystem:ccms:infprod:tbl:original-betriebsanleitung}}
{{section>nl:redaktionssystem:ccms:infprod:tbl:original-betriebsanleitung}}
```

References that already contain the complete target namespace are left unchanged. Relative references are not adjusted.

## Configurable media-link syntax

FileImport can also adjust media IDs inside a configurable syntax pattern.

The configuration option is:

```text
media_link_syntax
```

The placeholder `...` represents the media ID. Example configuration:

```text
<wrap de>{{...}}</wrap>
```

If an imported page contains:

```text
<wrap de>{{redaktionssystem:ccms:infprod:tbl:original-betriebsanleitung.pdf}}</wrap>
```

and the target namespace is `nl:redaktionssystem`, the media ID is adjusted to:

```text
<wrap de>{{nl:redaktionssystem:ccms:infprod:tbl:original-betriebsanleitung.pdf}}</wrap>
```

Media IDs that already contain the complete target namespace are not modified. Relative media references are also left unchanged.

The configured pattern must contain the `...` placeholder. The text before and after the placeholder defines the syntax in which media IDs are adjusted.

## Import process

When the import is started, FileImport:

1. Loads the saved preview and uploaded ZIP archive.
2. Processes only the entries selected by the user.
3. Reads each selected entry from the ZIP archive.
4. Adjusts links in wiki-page content where applicable.
5. Saves wiki pages using `saveWikiText()`.
6. Saves media files using `media_save()`.
7. Records successful imports, skipped entries, and errors.

## Import result and error handling

After processing, FileImport displays a summary containing:

- number of imported wiki pages
- number of imported media files
- number of skipped entries
- number of errors

If an error occurs, the report also identifies the source path inside the ZIP archive, the target page or media ID, and the error message.

A media file may be rejected by DokuWiki, for example, if its extension is not permitted by the DokuWiki configuration.

## Temporary import data

During an import, FileImport stores temporary data below:

```text
data/meta/fileimport/<Import-ID>/
```

The directory contains, among other things:

```text
import.zip
preview.json
result.json
```

- `import.zip` is the uploaded archive used for the import.
- `preview.json` contains the results of the ZIP analysis.
- `result.json` contains the result of the import process.

These files keep the preview and import process associated with the same uploaded archive.

## Configuration

The plugin's configuration options are provided through the DokuWiki Configuration Manager.

The default configuration includes:

| Option | Default value | Description |
|---|---:|---|
| `maxfilesize` | `1073741824` (1 GB) | Maximum ZIP upload size in bytes |
| `batchsize` | `25` | Number of entries processed per batch, where applicable |
| `extensions` | `txt,md,pdf,jpg,jpeg,png,gif,docx,xlsx` | Configured file-extension list |
| `media_link_syntax` | `<wrap de>{{...}}</wrap>` | Syntax pattern used to identify and adjust media IDs |

DokuWiki's own media-extension restrictions still apply when files are saved.

## Plugin files

### `syntax.php`

Provides the `{{fileimport}}` syntax and displays the FileImport interface on a wiki page.

### `action.php`

Handles upload and import requests, adjusts links in imported page content, saves wiki pages and media files, and records the import result.

### `zipreader.php`

Analyzes the ZIP archive, determines the root directory, maps archive paths to DokuWiki page and media IDs, and filters ignored system files.

### `scripts/script.js`

Provides the client-side behavior for selection controls and the date filter in the preview.

### `conf/default.php` and `conf/metadata.php`

Define the plugin's default configuration values and their metadata.

### `lang/`

Contains language-specific configuration labels and descriptions.

## Security and permissions

FileImport uses DokuWiki's normal page and media-saving functions:

- `saveWikiText()` for wiki pages
- `media_save()` for media files

DokuWiki's normal permissions and media-extension restrictions therefore remain in effect.

Only import ZIP archives from trusted sources. A ZIP archive can contain many files and may use significant temporary storage and processing time.

## License

Please refer to the repository's license file or the license information distributed with the plugin.

