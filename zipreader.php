<?php

class fileimport_zipreader
{

    public function analyze($filename, $namespace, $overwrite = 'skip')
    {
        $zip = new ZipArchive();


        if ($zip->open($filename) !== true) {
            throw new Exception(
                'ZIP konnte nicht geöffnet werden.'
            );
        }


        /*
         * Erstes Verzeichnis innerhalb der ZIP ermitteln
         */
        $root = '';

        for ($i = 0; $i < $zip->numFiles; $i++) {

            $entry = $zip->getNameIndex($i);


            /*
             * Verzeichnisse ignorieren
             */
            if (str_ends_with($entry, '/')) {
                continue;
            }


            /*
             * System- und Metadateien ignorieren
             */
            if (
                $this->isIgnoredFile(
                    $entry
                )
            ) {
                continue;
            }


            $parts = explode(
                '/',
                $entry
            );


            if (count($parts) > 1) {

                $root = cleanID(
                    $parts[0]
                );

                break;
            }
        }


        if ($root === '') {

            throw new Exception(
                'Kein oberstes Verzeichnis in der ZIP gefunden.'
            );
        }


        $target = cleanID(
            $namespace . ':' . $root
        );


        $entries = [];
        $errors = [];


        for ($i = 0; $i < $zip->numFiles; $i++) {

            $entry = $zip->getNameIndex($i);


            /*
             * Verzeichnisse ignorieren
             */
            if (str_ends_with($entry, '/')) {
                continue;
            }


            /*
             * ====================================================
             * System- und Metadateien ignorieren
             * ====================================================
             *
             * Beispiele:
             *
             * desktop.ini
             * Thumbs.db
             * ehthumbs.db
             * .DS_Store
             * ._datei.pdf
             * __MACOSX/...
             */
            if (
                $this->isIgnoredFile(
                    $entry
                )
            ) {
                continue;
            }


            /*
             * ZIP-Root entfernen
             *
             * Aus:
             *
             * prozessbeschreibungen/start.txt
             *
             * wird:
             *
             * start.txt
             */
            $relative = $this->removeRoot(
                $entry,
                $root
            );


            if ($relative === false) {

                $errors[] =
                    'Datei außerhalb der ZIP-Struktur: '
                    . $entry;

                continue;
            }


            $extension = strtolower(
                pathinfo(
                    $relative,
                    PATHINFO_EXTENSION
                )
            );


            /*
             * ====================================================
             * Wiki-Seite
             * ====================================================
             */
            if ($extension === 'txt') {

                $pageId =
                    $this->buildPageId(
                        $target,
                        $relative
                    );


                $pageExists =
                    page_exists(
                        $pageId
                    );


                $entries[] = [
                    'id' =>
                        md5($entry),

                    'selected' => true,

                    'type' => 'Seite',

                    /*
                     * Originalpfad im ZIP
                     */
                    'zip_path' =>
                        $entry,

                    /*
                     * Anzeige Quelle
                     */
                    'source' =>
                        $entry,

                    /*
                     * Ziel-Wiki-ID
                     */
                    'target' =>
                        $pageId,

                    'action' =>
                        $pageExists
                            ? 'Neue Version'
                            : 'Anlegen',

                    'status' =>
                        $pageExists
                            ? 'Vorhanden'
                            : 'Neu'
                ];

            } else {

                /*
                 * =================================================
                 * Medium
                 * =================================================
                 */
                $mediaId =
                    $this->buildMediaId(
                        $target,
                        $relative
                    );


                $mediaExists =
                    media_exists(
                        $mediaId
                    );


                $entries[] = [
                    'id' =>
                        md5($entry),

                    'selected' => true,

                    'type' => 'Medium',

                    /*
                     * Originalpfad im ZIP
                     */
                    'zip_path' =>
                        $entry,

                    /*
                     * Anzeige Quelle
                     */
                    'source' =>
                        $entry,

                    /*
                     * Ziel Media-ID
                     */
                    'target' =>
                        $mediaId,

                    'action' =>
                        $mediaExists
                            ? 'Neue Version'
                            : 'Anlegen',

                    'status' =>
                        $mediaExists
                            ? 'Vorhanden'
                            : 'Neu'
                ];

            }

        }


        $zip->close();


        return [
            'zip' => $root,
            'target' => $target,
            'entries' => $entries,
            'errors' => $errors
        ];
    }


    /**
     * Prüft, ob ein ZIP-Eintrag eine bekannte
     * System- oder Metadatei ist.
     *
     * Solche Dateien werden nicht importiert
     * und erscheinen auch nicht in der Vorschau.
     */
    private function isIgnoredFile(string $zipPath): bool
    {
        /*
         * ZIP-Pfad vereinheitlichen
         */
        $zipPath =
            str_replace(
                '\\',
                '/',
                $zipPath
            );


        $zipPath =
            ltrim(
                $zipPath,
                '/'
            );


        /*
         * Leerer Pfad
         */
        if ($zipPath === '') {
            return true;
        }


        /*
         * ========================================================
         * macOS-Metadatenverzeichnis
         * ========================================================
         *
         * Alles unterhalb von __MACOSX/
         * wird ignoriert.
         */
        if (
            $zipPath === '__MACOSX'
            ||
            str_starts_with(
                $zipPath,
                '__MACOSX/'
            )
        ) {
            return true;
        }


        /*
         * Dateiname ermitteln
         */
        $filename =
            basename(
                $zipPath
            );


        /*
         * ========================================================
         * Windows-Systemdateien
         * ========================================================
         */
        $ignoredNames = [
            'desktop.ini',
            'Thumbs.db',
            'ehthumbs.db'
        ];


        if (
            in_array(
                $filename,
                $ignoredNames,
                true
            )
        ) {
            return true;
        }


        /*
         * ========================================================
         * macOS-Dateien
         * ========================================================
         */
        if (
            $filename === '.DS_Store'
            ||
            str_starts_with(
                $filename,
                '._'
            )
        ) {
            return true;
        }


        return false;
    }



    /**
     * Entfernt das oberste ZIP-Verzeichnis
     */
    private function removeRoot($path, $root)
    {
        $prefix = $root . '/';


        if (
            str_starts_with(
                $path,
                $prefix
            )
        ) {

            return substr(
                $path,
                strlen($prefix)
            );
        }


        return false;
    }



    /**
     * Erzeugt Wiki-Seiten-ID
     *
     * Beispiel:
     *
     * start.txt
     *
     * wird:
     *
     * namespace:start
     */
    private function buildPageId($target, $file)
    {
        $file = preg_replace(
            '/\.txt$/i',
            '',
            $file
        );


        $parts = explode(
            '/',
            $file
        );


        $parts = array_map(
            'cleanID',
            $parts
        );


        return cleanID(
            $target
            . ':'
            . implode(':', $parts)
        );
    }



    /**
     * Erzeugt Media-ID
     */
    private function buildMediaId($target, $file)
    {
        $parts = explode(
            '/',
            $file
        );


        $parts = array_map(
            'cleanID',
            $parts
        );


        return
            $target
            . ':'
            . implode(':', $parts);
    }


    private function getAction(
        $id,
        $media,
        $overwrite
    ) {

        $exists =
            $media
            ? media_exists($id)
            : page_exists($id);


        if (!$exists) {
            return 'Anlegen';
        }


        switch ($overwrite) {

            case 'version':
                return 'Neue Version';


            case 'skip':
            default:
                return 'Überspringen';
        }
    }


    private function exists($id, $type)
    {
        if ($type === 'Seite') {
            return page_exists($id);
        }


        if ($type === 'Medium') {
            return media_exists($id);
        }


        return false;
    }

}