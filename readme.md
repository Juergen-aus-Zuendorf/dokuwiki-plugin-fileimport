# FileImport

DokuWiki-Plugin zum Importieren von ZIP-Dateien als Wiki-Seiten und Medien.

## Voraussetzungen

* DokuWiki 2025-05-14b „Librarian“ oder kompatible Version
* PHP mit aktivierter ZIP-Erweiterung (`ZipArchive`)
* Schreibrechte für den DokuWiki-Datenbereich

## Funktionen

Das Plugin importiert Inhalte aus einer ZIP-Datei in einen angegebenen DokuWiki-Namensraum.

Unterstützt werden:

* Wiki-Seiten aus `.txt`-Dateien
* Medien und sonstige unterstützte Dateitypen
* Unterverzeichnisse innerhalb der ZIP
* Vorschau vor dem Import
* Auswahl einzelner Dateien
* Auswahl aller bzw. keiner Dateien
* Anzeige von Quelle und Ziel
* Anzeige des Dateityps
* Anzeige des vorhandenen Status
* Erzeugung einer „Neuen Version“ bei vorhandenen Seiten/Medien
* Filter nach Änderungsdatum
* Anpassung absoluter Wiki-Links an den neuen Namensraum
* Anpassung von Include-Plugin-Referenzen
* Anpassung von Medien-IDs innerhalb einer konfigurierbaren Syntax
* detaillierte Fehlermeldungen nach dem Import
* automatische Filterung typischer Betriebssystem-Dateien

## Installation

Das Plugin-Verzeichnis nach

```text
lib/plugins/fileimport/
```

kopieren.

Danach sollte das Plugin im DokuWiki-Administrationsbereich unter den installierten Plugins erscheinen.

Falls Änderungen an den Konfigurationsdateien nicht sofort sichtbar werden, kann eine Deinstallation und anschließende Neuinstallation des Plugins erforderlich sein, damit DokuWiki die Plugin-Metadaten neu einliest.

## Verwendung

Das Plugin kann über die FileImport-Seite geöffnet werden.

Zunächst wird eine ZIP-Datei ausgewählt. Anschließend wird eine Vorschau erzeugt.

Die Vorschau zeigt die gefundenen Dateien mit unter anderem:

* Auswahl
* Typ
* Quelle
* Ziel
* Aktion
* Status
* Änderungsdatum bzw. vorhandene Datei

Anschließend können einzelne Dateien ausgewählt oder abgewählt werden.

Mit **Import starten** wird der eigentliche Import durchgeführt.

## ZIP-Struktur

Das erste Verzeichnis innerhalb der ZIP bildet den ersten Namensraum des Imports.

Beispiel:

```text
Anleitungen/
├── anleitungen-dos.txt
├── Maschine1.txt
└── Drehmaschine/
    └── Anleitung.txt
```

Bei einem Ziel-Namensraum

```text
technik:import:2026
```

entsteht daraus:

```text
technik:import:2026:Anleitungen:anleitungen-dos
technik:import:2026:Anleitungen:Maschine1
technik:import:2026:Anleitungen:Drehmaschine:Anleitung
```

Die erste Verzeichnisebene der ZIP wird dabei nicht zusätzlich als Dateiebene übernommen, sondern als erster Import-Namensraum verwendet.

## Wiki-Seiten

Dateien mit der Endung

```text
.txt
```

werden als Wiki-Seiten importiert.

Beispiel:

```text
Anleitungen/Maschine1.txt
```

wird zu:

```text
technik:import:2026:Anleitungen:Maschine1
```

## Medien

Alle Dateien, die nicht als `.txt` erkannt werden, werden als Medien behandelt.

Das Plugin verwendet DokuWiki zur Ermittlung von Dateiendung und MIME-Typ und übergibt die Datei anschließend an `media_save()`.

Dadurch werden die normalen DokuWiki-Regeln für Medien berücksichtigt.

## Automatische Dateifilterung

Bestimmte Dateien werden bereits bei der ZIP-Analyse automatisch ignoriert.

Dazu gehören typische System- und Metadateien:

```text
desktop.ini
Thumbs.db
ehthumbs.db
.DS_Store
```

Außerdem werden macOS-Metadateien wie

```text
._datei.pdf
```

ignoriert.

Das komplette Verzeichnis

```text
__MACOSX/
```

wird ebenfalls ignoriert.

Diese Dateien erscheinen dadurch nicht in der Vorschau und erzeugen keine Importfehler.

## Anpassung von Wiki-Links

Beim Import werden absolute Wiki-Links an den neuen Ziel-Namensraum angepasst.

Beispiel:

```text
[[technik:maschinen:drehmaschine]]
```

bei einem Ziel-Namensraum

```text
technik:import:2026
```

wird zu:

```text
[[technik:import:2026:technik:maschinen:drehmaschine]]
```

Auch die Schreibweise mit führendem Doppelpunkt wird unterstützt:

```text
[[:technik:maschinen:drehmaschine]]
```

Relative Links werden dagegen nicht verändert.

Nicht verändert werden beispielsweise:

```text
[[drehmaschine]]
[[.:drehmaschine]]
[[..:maschinen:drehmaschine]]
```

Damit bleiben lokale und relative Verweise erhalten.

## Include-Plugin

Auch Referenzen des DokuWiki Include-Plugins werden angepasst.

Unterstützt werden beispielsweise:

```text
{{page>technik:foo}}
{{page>:technik:foo}}
{{section>technik:foo}}
{{section>:technik:foo}}
```

Optionen bleiben erhalten:

```text
{{page>technik:foo&noheader}}
{{section>technik:foo#abschnitt}}
```

Relative Referenzen werden nicht verändert.

## Medien-Link-Syntax

Die Syntax für Medien-Links kann über die DokuWiki-Konfiguration festgelegt werden.

Standardwert:

```text
<wrap de>{{...}}</wrap>
```

Der Platzhalter

```text
...
```

steht für die Media-ID.

Beispiel:

```text
<wrap de>{{technik:maschinen:drehmaschine.jpg}}</wrap>
```

wird beim Import in den entsprechenden Ziel-Namensraum angepasst.

Die Einstellung befindet sich im DokuWiki-Konfigurationsmanager unter:

```text
plugin»fileimport»media_link_syntax
```

Beispiel:

```text
<wrap de>{{...}}</wrap>
```

Medien-IDs außerhalb dieser konfigurierten Syntax werden nicht verändert.

## Datumsfilter

In der Vorschau kann ein Datum angegeben werden, bis zu dem Änderungen abgewählt werden sollen.

Dateien, deren vorhandener Zeitstempel nach dem angegebenen Datum liegt, werden entsprechend abgewählt.

Der angezeigte Zeitstempel bezieht sich auf die vorhandene Datei im DokuWiki-Dateisystem.

## Fehlerbehandlung

Während des Imports werden Fehler einzeln erfasst.

Für jeden Fehler werden gespeichert:

* Typ
* Quelldatei innerhalb der ZIP
* Zielseite bzw. Ziel-Media-ID
* konkrete Fehlermeldung

Beispiel:

```text
FileImport-Fehler [Medium]:
playground/david/bild.jpg
→ en:playground:david:bild.jpg
–
Hochladen verweigert. Diese Dateiendung ist nicht erlaubt.
```

Zusätzlich wird nach dem Import eine Zusammenfassung angezeigt:

```text
Import abgeschlossen mit 1 Fehler(n).
1 Seite(n) und 0 Medium/Medien wurden importiert.
```

Die vollständigen Ergebnisdaten werden unter der jeweiligen Import-ID gespeichert:

```text
data/meta/fileimport/<import-id>/result.json
```

## Importergebnis

Das Ergebnis enthält unter anderem:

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
            "type": "Medium",
            "source": "bilder/bild.jpg",
            "target": "ziel:bilder:bild.jpg",
            "error": "Hochladen verweigert. Diese Dateiendung ist nicht erlaubt."
        }
    ]
}
```

Dadurch kann später nachvollzogen werden, welche Dateien einen Fehler verursacht haben.

## Importdaten

Für einen laufenden Import werden temporäre Daten unter

```text
data/meta/fileimport/<import-id>/
```

gespeichert.

Dort befinden sich insbesondere:

```text
import.zip
preview.json
result.json
```

`preview.json` enthält die Daten der Importvorschau.

`result.json` enthält das Ergebnis des durchgeführten Imports einschließlich der Fehlerliste.

## Unterstützte Dateiendungen

Die erlaubten Dateiendungen werden über die Plugin-Konfiguration festgelegt.

Standardmäßig:

```text
txt,md,pdf,jpg,jpeg,png,gif,docx,xlsx
```

Die Konfiguration befindet sich unter:

```text
plugin»fileimport»extensions
```

## Konfiguration

Wichtige Einstellungen:

| Einstellung         | Bedeutung                                          |
| ------------------- | -------------------------------------------------- |
| `maxfilesize`       | Maximale Größe der ZIP-Datei                       |
| `batchsize`         | Batch-Größe für Verarbeitungsschritte              |
| `extensions`        | Erlaubte Dateiendungen                             |
| `media_link_syntax` | Syntax, innerhalb derer Media-IDs angepasst werden |

Beispiel:

```php
$conf['maxfilesize'] = 1024 * 1024 * 1024;
$conf['batchsize']   = 25;
$conf['extensions']  = 'txt,md,pdf,jpg,jpeg,png,gif,docx,xlsx';

$conf['media_link_syntax'] =
    '<wrap de>{{...}}</wrap>';
```

## Plugin-Dateien

Die wesentlichen Dateien des Plugins sind:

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

## Lizenz

Das Plugin wurde für den Einsatz mit DokuWiki entwickelt.

Die Verwendung und Anpassung des Plugins erfolgt auf eigene Verantwortung.
