# DokuWiki FileImport Plugin

The **[fileimport plugin](https://www.dokuwiki.org/plugin:fileimport)**  importing ZIP files as wiki pages and media files.

## Requirements

* DokuWiki 2025-05-14b "Librarian" or a compatible version
* PHP with the ZIP extension enabled (`ZipArchive`)
* Write permissions for the DokuWiki data directory

## Features

The plugin imports content from a ZIP file into a specified DokuWiki namespace.

Supported features include:

* Wiki pages from `.txt` files
* Media files and other supported file types
* Subdirectories within the ZIP archive
* Preview before importing
* Selection of individual files
* Select all / deselect all files
* Display of source and destination
* Display of file type
* Display of existing file status
* Creation of a "New Version" when pages or media files already exist
* Filter by modification date
* Adjustment of absolute wiki links to the new namespace
* Adjustment of Include plugin references
* Adjustment of media IDs within a configurable syntax
* Detailed error messages after importing
* Automatic filtering of typical operating system files

## Installation

Copy the plugin directory to:

```text
lib/plugins/fileimport/
```

The plugin should then appear in the DokuWiki administration area under the installed plugins.

If changes to the configuration files are not immediately visible, it may be necessary to uninstall and reinstall the plugin so that DokuWiki reloads the plugin metadata.

## Usage

The plugin can be opened via the FileImport page.

First, select a ZIP file. A preview is then generated.

The preview displays the detected files, including:

* Selection
* Type
* Source
* Destination
* Action
* Status
* Modification date or existing file

Individual files can then be selected or deselected.

Click **Start Import** to perform the actual import.

## ZIP Structure

The first directory inside the ZIP archive becomes the first namespace of the import.

Example:

```text
Anleitungen/
├── anleitungen-dos.txt
├── Maschine1.txt
└── Drehmaschine/
    └── Anleitung.txt
```

For a target namespace of:

```text
technik:import:2026
```

the following namespaces are created:

```text
technik:import:2026:Anleitungen:anleitungen-dos
technik:import:2026:Anleitungen:Maschine1
technik:import:2026:Anleitungen:Drehmaschine:Anleitung
```

The first directory level of the ZIP archive is not added as an additional directory level. Instead, it is used as the first import namespace.

## Wiki Pages

Files with the extension:

```text
.txt
```

are imported as wiki pages.

Example:

```text
Anleitungen/Maschine1.txt
```

becomes:

```text
technik:import:2026:Anleitungen:Maschine1
```

## Media Files

All files that are not recognized as `.txt` files are treated as media files.

The plugin uses DokuWiki to determine the file extension and MIME type and then passes the file to `media_save()`.

This ensures that the standard DokuWiki rules for media files are applied.

## Automatic File Filtering

Certain files are automatically ignored during ZIP analysis.

These include typical system and metadata files:

```text
desktop.ini
Thumbs.db
ehthumbs.db
.DS_Store
```

macOS metadata files such as:

```text
._file.pdf
```

are also ignored.

The entire directory:

```text
__MACOSX/
```

is ignored as well.

These files therefore do not appear in the preview and do not generate import errors.

## Adjusting Wiki Links

During import, absolute wiki links are adjusted to the new target namespace.

Example:

```text
[[technik:maschinen:drehmaschine]]
```

with the target namespace:

```text
technik:import:2026
```

becomes:

```text
[[technik:import:2026:technik:maschinen:drehmaschine]]
```

The notation with a leading colon is also supported:

```text
[[:technik:maschinen:drehmaschine]]
```

Relative links, however, are not modified.

For example, the following links remain unchanged:

```text
[[drehmaschine]]
[[.:drehmaschine]]
[[..:maschinen:drehmaschine]]
```

This ensures that local and relative references are preserved.

## Include Plugin

References used by the DokuWiki Include plugin are also adjusted.

For example, the following syntax is supported:

```text
{{page>technik:foo}}
{{page>:technik:foo}}
{{section>technik:foo}}
{{section>:technik:foo}}
```

Options are preserved:

```text
{{page>technik:foo&noheader}}
{{section>technik:foo#abschnitt}}
```

Relative references are not modified.

## Media Link Syntax

The syntax used for media links can be defined through the DokuWiki configuration.

Default value:

```text
<wrap de>{{...}}</wrap>
```

The placeholder:

```text
...
```

represents the media ID.

Example:

```text
<wrap de>{{technik:maschinen:drehmaschine.jpg}}</wrap>
```

is adjusted to the corresponding target namespace during import.

The setting can be found in the DokuWiki Configuration Manager under:

```text
plugin»fileimport»media_link_syntax
```

Example:

```text
<wrap de>{{...}}</wrap>
```

Media IDs outside this configured syntax are not modified.

## Date Filter

The preview allows you to specify a date. Files can then be deselected based on this date.

Files whose existing timestamp is later than the specified date are automatically deselected.

The displayed timestamp refers to the existing file in the DokuWiki file system.

## Error Handling

Errors are recorded individually during the import process.

The following information is stored for each error:

* Type
* Source file within the ZIP archive
* Target page or target media ID
* Specific error message

Example:

```text
FileImport Error [Media]:
playground/david/bild.jpg
→ en:playground:david:bild.jpg
–
Upload denied. This file extension is not allowed.
```

A summary is also displayed after the import:

```text
Import completed with 1 error(s).
1 page(s) and 0 media file(s) were imported.
```

The complete result data is stored under the corresponding import ID:

```text
data/meta/fileimport/<import-id>/result.json
```

## Import Result

The result contains, among other things:

```json
{
    "success": false,
    "count": 1,
    "pages": 1,
    "media": 0,
    "skipped": 0,
    "errors": 1,
    "error_list": [
        {
            "type": "Media",
            "source": "bilder/bild.jpg",
            "target": "ziel:bilder:bild.jpg",
            "error": "Upload denied. This file extension is not allowed."
        }
    ]
}
```

This makes it possible to identify which files caused errors at a later time.

## Import Data

Temporary data for an ongoing import is stored under:

```text
data/meta/fileimport/<import-id>/
```

This directory contains, in particular:

```text
import.zip
preview.json
result.json
```

`preview.json` contains the data for the import preview.

`result.json` contains the result of the completed import, including the error list.

## Supported File Extensions

Allowed file extensions are defined through the plugin configuration.

Default values:

```text
txt,md,pdf,jpg,jpeg,png,gif,docx,xlsx
```

The configuration can be found under:

```text
plugin»fileimport»extensions
```

## Configuration

Important settings:

| Setting             | Description                                      |
| ------------------- | ------------------------------------------------ |
| `maxfilesize`       | Maximum ZIP file size                            |
| `batchsize`         | Batch size for processing steps                  |
| `extensions`        | Allowed file extensions                          |
| `media_link_syntax` | Syntax within which media IDs are adjusted       |

Example:

```php
$conf['maxfilesize'] = 1024 * 1024 * 1024;
$conf['batchsize']   = 25;
$conf['extensions']  = 'txt,md,pdf,jpg,jpeg,png,gif,docx,xlsx';

$conf['media_link_syntax'] =
    '<wrap de>{{...}}</wrap>';
```

## Plugin Files

The main plugin files are:

```text
fileimport/
├── action.php
├── syntax.php
├── zipreader.php
├── plugin.info.txt
├── conf/
│   ├── default.php
│   └── metadata.php
├── lang/
│   └── de/
│       └── settings.php
└── scripts/
    └── script.js
```

## License

The plugin was developed for use with DokuWiki.

Use and modification of the plugin are at your own risk.
