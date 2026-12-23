<?php

use dokuwiki\Extension\ActionPlugin;


function fileimport_move($source, $destination)
{
    return rename(
        $source,
        $destination
    );
}


class action_plugin_fileimport extends ActionPlugin
{

	public function register(Doku_Event_Handler $controller)
	{
		$controller->register_hook(
			'ACTION_ACT_PREPROCESS',
			'BEFORE',
			$this,
			'handleUpload'
		);
	}


	public function renderAction(
		Doku_Event $event,
		$param
	) {
		global $ACT;

		if ($ACT !== 'fileimport') {
			return;
		}


		echo '<h1>FileImport</h1>';

		echo '<form method="post" enctype="multipart/form-data">';

		echo '<input type="file" name="fileimport_zip">';

		echo '<br><br>';

		echo '<button name="fileimport_preview" value="1">';
		echo 'Vorschau erzeugen';
		echo '</button>';

		echo '</form>';


		$event->preventDefault();
	}


	public function renderFileImport(
		Doku_Event $event,
		$param
	) {
		if (
			empty($_GET['do'])
			||
			$_GET['do'] !== 'fileimport'
		) {
			return;
		}


		echo '<div class="page">';

		echo '<h1>FileImport</h1>';

		echo '<p>ZIP-Datei auswählen:</p>';

		echo '<form method="post" enctype="multipart/form-data">';

		echo '<input type="file" name="fileimport_zip">';

		echo '<br><br>';

		echo '<button name="fileimport_preview">';
		echo 'Vorschau erzeugen';
		echo '</button>';

		echo '</form>';

		echo '</div>';
	}


	private function showFileImport()
	{
		echo '<h1>FileImport</h1>';

		echo '<p>';
		echo 'ZIP-Datei auswählen und Import starten.';
		echo '</p>';

		echo '<form method="post" enctype="multipart/form-data">';

		echo '<input type="file" '
			. 'name="fileimport_zip">';

		echo '<br><br>';

		echo '<input type="submit" '
			. 'name="fileimport_preview" '
			. 'value="Vorschau erzeugen">';

		echo '</form>';
	}


	/**
	 * Passt importierte Wiki-, Include- und Media-Links
	 * an den neuen Ziel-Namensraum an.
	 *
	 * Beispiel:
	 *
	 * Ziel-Namensraum:
	 *
	 * nl:redaktionssystem
	 *
	 * Ausgang:
	 *
	 * redaktionssystem:ccms:infprod:tbl:original-betriebsanleitung
	 *
	 * Ergebnis:
	 *
	 * nl:redaktionssystem:ccms:infprod:tbl:original-betriebsanleitung
	 */
	private function adjustImportedLinks(
		string $content,
		string $targetNamespace
	): string {

		$targetNamespace =
			trim(
				$targetNamespace,
				':'
			);


		if ($targetNamespace === '') {
			return $content;
		}


		/*
		 * ============================================================
		 * Letzten Bestandteil des Ziel-Namensraums ermitteln
		 * ============================================================
		 *
		 * Beispiel:
		 *
		 * nl:redaktionssystem
		 *
		 * wird zu:
		 *
		 * redaktionssystem
		 *
		 * Dieser Bestandteil kann bereits am Anfang eines
		 * importierten Links vorhanden sein.
		 */
		$targetParts =
			explode(
				':',
				$targetNamespace
			);

		$targetBase =
			end(
				$targetParts
			);


		/*
		 * ============================================================
		 * 1. Normale Wiki-Links
		 * ============================================================
		 *
		 * Angepasst:
		 *
		 * [[technik:maschinen:drehmaschine]]
		 * [[:technik:maschinen:drehmaschine]]
		 *
		 * Nicht angepasst:
		 *
		 * [[drehmaschine]]
		 * [[.:drehmaschine]]
		 * [[..:maschinen:drehmaschine]]
		 */
		$content =
			preg_replace_callback(
				'/\[\[([^\]\n]+)\]\]/',
				function ($match) use (
					$targetNamespace,
					$targetBase
				) {

					$link =
						$match[1];


					/*
					 * Ziel und Linktext trennen
					 *
					 * [[ziel|Text]]
					 */
					$parts =
						explode(
							'|',
							$link,
							2
						);


					$target =
						trim(
							$parts[0]
						);


					/*
					 * Externe Links nicht verändern
					 */
					if (
						preg_match(
							'/^(?:https?:|mailto:|ftp:)/i',
							$target
						)
					) {
						return $match[0];
					}


					/*
					 * Führenden Doppelpunkt merken
					 */
					$leadingColon =
						str_starts_with(
							$target,
							':'
						);


					$targetWithoutColon =
						trim(
							$target,
							':'
						);


					/*
					 * Relative Links nicht verändern
					 */
					if (
						strpos(
							$targetWithoutColon,
							':'
						) === false

						||

						str_starts_with(
							$targetWithoutColon,
							'.:'
						)

						||

						str_starts_with(
							$targetWithoutColon,
							'..:'
						)
					) {
						return $match[0];
					}


					/*
					 * ====================================================
					 * Prüfen, ob der Link bereits den kompletten
					 * Ziel-Namensraum enthält.
					 *
					 * Beispiel:
					 *
					 * nl:redaktionssystem:ccms:...
					 *
					 * wird nicht erneut verändert.
					 * ====================================================
					 */
					if (
						$targetWithoutColon ===
						$targetNamespace

						||

						str_starts_with(
							$targetWithoutColon,
							$targetNamespace . ':'
						)
					) {

						$newTarget =
							$targetWithoutColon;

					/*
					 * ====================================================
					 * Prüfen, ob der Link bereits mit dem letzten
					 * Namensraumteil beginnt.
					 *
					 * Beispiel:
					 *
					 * Ziel:
					 *
					 * nl:redaktionssystem
					 *
					 * Link:
					 *
					 * redaktionssystem:ccms:infprod:...
					 *
					 * Ergebnis:
					 *
					 * nl:redaktionssystem:ccms:infprod:...
					 * ====================================================
					 */
					} elseif (
						$targetWithoutColon ===
						$targetBase

						||

						str_starts_with(
							$targetWithoutColon,
							$targetBase . ':'
						)
					) {

						$newTarget =
							$targetNamespace
							. substr(
								$targetWithoutColon,
								strlen($targetBase)
							);

					} else {

						/*
						 * Normaler Fall:
						 *
						 * Ziel-Namensraum voranstellen.
						 */
						$newTarget =
							$targetNamespace
							. ':'
							. $targetWithoutColon;
					}


					/*
					 * Führenden Doppelpunkt wiederherstellen
					 */
					if ($leadingColon) {

						$newTarget =
							':'
							. $newTarget;
					}


					/*
					 * Linktext wieder anhängen
					 */
					if (
						isset(
							$parts[1]
						)
					) {

						$newTarget .=
							'|'
							. $parts[1];
					}


					return
						'[['
						. $newTarget
						. ']]';
				},
				$content
			);


		/*
		 * ============================================================
		 * 2. Include-Plugin
		 *
		 *    {{page>...}}
		 *    {{section>...}}
		 * ============================================================
		 */
		$content =
			preg_replace_callback(
				'/(\{\{(?:page|section)>)([^}\n]+)(\}\})/i',
				function ($match) use (
					$targetNamespace,
					$targetBase
				) {

					$prefix =
						$match[1];

					$reference =
						trim(
							$match[2]
						);

					$suffix =
						$match[3];


					/*
					 * Ziel und Optionen trennen
					 *
					 * {{page>technik:foo&noheader}}
					 * {{page>technik:foo#abschnitt}}
					 */
					if (
						preg_match(
							'/^([^&#]+)(.*)$/',
							$reference,
							$parts
						)
					) {

						$target =
							trim(
								$parts[1]
							);

						$options =
							$parts[2];

					} else {

						$target =
							$reference;

						$options =
							'';
					}


					/*
					 * Führenden Doppelpunkt merken
					 */
					$leadingColon =
						str_starts_with(
							$target,
							':'
						);


					$targetWithoutColon =
						trim(
							$target,
							':'
						);


					/*
					 * Relative Referenzen nicht verändern
					 */
					if (
						strpos(
							$targetWithoutColon,
							':'
						) === false

						||

						str_starts_with(
							$targetWithoutColon,
							'.:'
						)

						||

						str_starts_with(
							$targetWithoutColon,
							'..:'
						)
					) {
						return $match[0];
					}


					/*
					 * Bereits vollständigen Ziel-Namensraum
					 * nicht nochmals ergänzen.
					 */
					if (
						$targetWithoutColon ===
						$targetNamespace

						||

						str_starts_with(
							$targetWithoutColon,
							$targetNamespace . ':'
						)
					) {

						$newTarget =
							$targetWithoutColon;

					/*
					 * Der Link beginnt bereits mit dem letzten
					 * Namensraumteil.
					 */
					} elseif (
						$targetWithoutColon ===
						$targetBase

						||

						str_starts_with(
							$targetWithoutColon,
							$targetBase . ':'
						)
					) {

						$newTarget =
							$targetNamespace
							. substr(
								$targetWithoutColon,
								strlen($targetBase)
							);

					} else {

						/*
						 * Normaler Fall
						 */
						$newTarget =
							$targetNamespace
							. ':'
							. $targetWithoutColon;
					}


					/*
					 * Führenden Doppelpunkt wiederherstellen
					 */
					if ($leadingColon) {

						$newTarget =
							':'
							. $newTarget;
					}


					return
						$prefix
						. $newTarget
						. $options
						. $suffix;
				},
				$content
			);


		/*
		 * ============================================================
		 * 3. Konfigurierte Media-Syntax
		 * ============================================================
		 *
		 * Default:
		 *
		 * <wrap de>{{...}}</wrap>
		 */
		$mediaLinkSyntax =
			trim(
				$this->getConf(
					'media_link_syntax'
				)
			);


		if (
			$mediaLinkSyntax !== ''
			&&
			strpos(
				$mediaLinkSyntax,
				'...'
			) !== false
		) {

			/*
			 * Syntax am Platzhalter aufteilen
			 */
			$parts =
				explode(
					'...',
					$mediaLinkSyntax,
					2
				);


			$prefix =
				preg_quote(
					$parts[0],
					'/'
				);


			$suffix =
				preg_quote(
					$parts[1],
					'/'
				);


			$pattern =
				'/('
				. $prefix
				. ')([^}\n]+)('
				. $suffix
				. ')/i';


			$content =
				preg_replace_callback(
					$pattern,
					function ($match) use (
						$targetNamespace,
						$targetBase
					) {

						$media =
							trim(
								$match[2]
							);


						/*
						 * Führenden Doppelpunkt merken
						 */
						$leadingColon =
							str_starts_with(
								$media,
								':'
							);


						$mediaWithoutColon =
							trim(
								$media,
								':'
							);


						/*
						 * Relative Media-Referenzen
						 * nicht verändern
						 */
						if (
							strpos(
								$mediaWithoutColon,
								':'
							) === false

							||

							str_starts_with(
								$mediaWithoutColon,
								'.:'
							)

							||

							str_starts_with(
								$mediaWithoutColon,
								'..:'
							)
						) {
							return $match[0];
						}


						/*
						 * Bereits vollständigen Ziel-Namensraum
						 * nicht nochmals ergänzen.
						 */
						if (
							$mediaWithoutColon ===
							$targetNamespace

							||

							str_starts_with(
								$mediaWithoutColon,
								$targetNamespace . ':'
							)
						) {

							$newMedia =
								$mediaWithoutColon;

						/*
						 * Media-ID beginnt bereits mit dem letzten
						 * Bestandteil des Ziel-Namensraums.
						 */
						} elseif (
							$mediaWithoutColon ===
							$targetBase

							||

							str_starts_with(
								$mediaWithoutColon,
								$targetBase . ':'
							)
						) {

							$newMedia =
								$targetNamespace
								. substr(
									$mediaWithoutColon,
									strlen($targetBase)
								);

						} else {

							/*
							 * Normaler Fall
							 */
							$newMedia =
								$targetNamespace
								. ':'
								. $mediaWithoutColon;
						}


						/*
						 * Führenden Doppelpunkt wiederherstellen
						 */
						if ($leadingColon) {

							$newMedia =
								':'
								. $newMedia;
						}


						return
							$match[1]
							. $newMedia
							. $match[3];
					},
					$content
				);
		}


		return $content;
	}


	public function handleUpload(
		Doku_Event $event,
		$param
	) {
		/*
		 * ============================================================
		 * 1. Import durchführen
		 * ============================================================
		 */
		if (isset($_POST['fileimport_import'])) {

			$importId =
				$_POST['fileimport_importid']
				?? '';


			if ($importId === '') {

				msg(
					'Keine Import-ID vorhanden.',
					-1
				);

				return;
			}


			/*
			 * Import-Verzeichnis
			 */
			$importDir =
				DOKU_INC
				. 'data/meta/fileimport/'
				. basename($importId);


			if (!is_dir($importDir)) {

				msg(
					'Importdaten nicht gefunden.',
					-1
				);

				return;
			}


			/*
			 * Vorschau laden
			 */
			$previewFile =
				$importDir
				. '/preview.json';


			if (!file_exists($previewFile)) {

				msg(
					'Vorschau-Datei fehlt.',
					-1
				);

				return;
			}


			$preview =
				json_decode(
					file_get_contents($previewFile),
					true
				);


			$targetNamespace =
				$preview['target'] ?? '';


			if (
				!is_array($preview)
				||
				!isset($preview['entries'])
			) {

				msg(
					'Vorschau konnte nicht gelesen werden.',
					-1
				);

				return;
			}


			/*
			 * Ausgewählte Einträge
			 */
			$selected =
				$_POST['fileimport_entries']
				?? [];


			$importEntries = [];


			foreach (
				$preview['entries']
				as $entry
			) {

				if (
					in_array(
						$entry['id'],
						$selected,
						true
					)
				) {

					$importEntries[] =
						$entry;
				}
			}


			/*
			 * DokuWiki-Funktionen
			 */
			require_once(
				DOKU_INC . 'inc/media.php'
			);

			require_once(
				DOKU_INC . 'inc/io.php'
			);


			/*
			 * ZIP öffnen
			 */
			$zip =
				new ZipArchive();


			if (
				$zip->open(
					$importDir . '/import.zip'
				) !== true
			) {

				msg(
					'Import-ZIP konnte nicht geöffnet werden.',
					-1
				);

				return;
			}


			/*
			 * Zähler
			 */
			$importCount = 0;
			$pageCount   = 0;
			$mediaCount  = 0;
			$skipCount   = 0;
			$errorCount  = 0;

			$errors = [];


			/*
			 * ========================================================
			 * Ausgewählte Einträge importieren
			 * ========================================================
			 */
			foreach (
				$importEntries
				as $entry
			) {

				/*
				 * ----------------------------------------------------
				 * Wiki-Seite
				 * ----------------------------------------------------
				 */
				if ($entry['type'] === 'Seite') {

					$content =
						$zip->getFromName(
							$entry['zip_path']
						);


					if ($content === false) {

						$errorCount++;

						$errors[] = [
							'type'   => 'Seite',
							'source' => $entry['zip_path'],
							'target' => $entry['target'],
							'error'  =>
								'Datei konnte nicht gelesen werden.'
						];

						continue;
					}


					/*
					 * Wiki- und Media-Links an den
					 * neuen Ziel-Namensraum anpassen
					 */
					$content =
						$this->adjustImportedLinks(
							$content,
							$targetNamespace
						);


					saveWikiText(
						$entry['target'],
						$content,
						'Import über FileImport Plugin'
					);


					$importCount++;
					$pageCount++;

					continue;
				}


				/*
				 * ----------------------------------------------------
				 * Medium
				 * ----------------------------------------------------
				 */
				if (
					$entry['type'] === 'Medium'
				) {

					$content =
						$zip->getFromName(
							$entry['zip_path']
						);


					if ($content === false) {

						$errorCount++;

						$errors[] = [
							'type'   => 'Medium',
							'source' => $entry['zip_path'],
							'target' => $entry['target'],
							'error' =>
								'Medium konnte nicht aus der ZIP-Datei gelesen werden.'
						];

						continue;
					}


					/*
					 * Temporäre Datei
					 */
					$tmpFile =
						tempnam(
							sys_get_temp_dir(),
							'fi_'
						);


					if ($tmpFile === false) {

						$errorCount++;

						$errors[] = [
							'type'   => 'Medium',
							'source' => $entry['zip_path'],
							'target' => $entry['target'],
							'error' =>
								'Temporäre Datei konnte nicht erzeugt werden.'
						];

						continue;
					}


					if (
						file_put_contents(
							$tmpFile,
							$content
						) === false
					) {

						$errorCount++;

						$errors[] = [
							'type'   => 'Medium',
							'source' => $entry['zip_path'],
							'target' => $entry['target'],
							'error' =>
								'Temporäre Datei konnte nicht geschrieben werden.'
						];

						@unlink($tmpFile);

						continue;
					}


					/*
					 * MIME / Erweiterung
					 */
					[
						$ext,
						$mime,
						$download
					] =
						mimetype(
							basename($entry['zip_path']),
							false
						);


					/*
					 * Upload-Array
					 */
					$file = [
						'name' =>
							$tmpFile,

						'tmp_name' =>
							$tmpFile,

						'type' =>
							$mime,

						'size' =>
							filesize(
								$tmpFile
							),

						'error' =>
							UPLOAD_ERR_OK,

						'ext' =>
							$ext,

						'mime' =>
							$mime
					];


					/*
					 * Berechtigung
					 */
					$auth =
						auth_quickaclcheck(
							$entry['target']
						);


					/*
					 * Medium speichern
					 */
					$saveResult =
						media_save(
							$file,
							$entry['target'],
							true,
							$auth,
							'fileimport_move'
						);


					@unlink($tmpFile);


					if (
						is_array($saveResult)
						&&
						isset($saveResult[1])
						&&
						$saveResult[1] < 0
					) {

						msg(
							'MEDIENIMPORT: '
							. hsc(
								(string)$saveResult[0]
							),
							-1
						);


						$errorCount++;


						$errors[] = [
							'type'   => 'Medium',
							'source' => $entry['zip_path'],
							'target' => $entry['target'],
							'error'  => $saveResult[0]
						];


						continue;
					}


					$importCount++;
					$mediaCount++;

					continue;
				}


				/*
				 * Unbekannter Typ
				 */
				$skipCount++;
			}


			$zip->close();


			/*
			 * ============================================================
			 * Importergebnis speichern
			 * ============================================================
			 */
			$result = [
				'success' =>
					($errorCount === 0),

				'count' =>
					$importCount,

				'pages' =>
					$pageCount,

				'media' =>
					$mediaCount,

				'skipped' =>
					$skipCount,

				'errors' =>
					$errorCount,

				'error_list' =>
					$errors
			];


			file_put_contents(
				$importDir . '/result.json',
				json_encode(
					$result,
					JSON_PRETTY_PRINT
					|
					JSON_UNESCAPED_UNICODE
				)
			);


			/*
			 * ============================================================
			 * Ergebnis anzeigen
			 * ============================================================
			 */
			if ($errorCount === 0) {

				msg(
					'FileImport abgeschlossen: '
					. $pageCount
					. ' Seite(n) und '
					. $mediaCount
					. ' Medium/Medien erfolgreich importiert.',
					1
				);

			} else {

				msg(
					'FileImport abgeschlossen mit '
					. $errorCount
					. ' Fehler(n). '
					. $pageCount
					. ' Seite(n) und '
					. $mediaCount
					. ' Medium/Medien wurden importiert.',
					-1
				);


				foreach ($errors as $error) {

					$type =
						$error['type']
						?? 'Unbekannt';

					$source =
						$error['source']
						?? '';

					$target =
						$error['target']
						?? '';

					$message =
						$error['error']
						?? 'Unbekannter Fehler';


					msg(
						'FileImport-Fehler [' . $type . ']: '
						. $source
						. ' → '
						. $target
						. ' – '
						. $message,
						-1
					);
				}
			}


			return;
		}


		/*
		 * ============================================================
		 * 2. ZIP-Vorschau erzeugen
		 * ============================================================
		 */
		if (
			!isset(
				$_POST['fileimport_preview']
			)
		) {
			return;
		}


		/*
		 * ZIP-Datei prüfen
		 */
		if (
			empty(
				$_FILES['fileimport_zip']['tmp_name']
			)
		) {

			msg(
				'Keine ZIP-Datei ausgewählt.',
				-1
			);

			return;
		}


		if (
			$_FILES['fileimport_zip']['error']
			!== UPLOAD_ERR_OK
		) {

			msg(
				'Fehler beim ZIP-Upload.',
				-1
			);

			return;
		}


		/*
		 * ZIP-Erweiterung
		 */
		if (!class_exists('ZipArchive')) {

			msg(
				'Die PHP ZIP-Erweiterung (ZipArchive) fehlt.',
				-1
			);

			return;
		}


		/*
		 * ZipReader
		 */
		require_once(
			__DIR__
			. '/zipreader.php'
		);


		$reader =
			new fileimport_zipreader();


		$namespace =
			$_POST['fileimport_namespace']
			?? '';


		$overwrite =
			$_POST['fileimport_overwrite']
			?? 'skip';


		try {

			$result =
				$reader->analyze(
					$_FILES['fileimport_zip']['tmp_name'],
					$namespace,
					$overwrite
				);


			/*
			 * Import-ID
			 */
			$importId =
				bin2hex(
					random_bytes(8)
				);


			/*
			 * ID für syntax.php
			 */
			$_POST['fileimport_importid'] =
				$importId;


			$importDir =
				DOKU_INC
				. 'data/meta/fileimport/'
				. $importId;


			if (!is_dir($importDir)) {

				mkdir(
					$importDir,
					0777,
					true
				);
			}


			/*
			 * ZIP speichern
			 */
			copy(
				$_FILES['fileimport_zip']['tmp_name'],
				$importDir . '/import.zip'
			);


			/*
			 * Vorschau speichern
			 */
			$previewJson =
				json_encode(
					$result,
					JSON_PRETTY_PRINT
					|
					JSON_UNESCAPED_UNICODE
				);


			file_put_contents(
				$importDir . '/preview.json',
				$previewJson
			);

		} catch (Exception $e) {

			msg(
				$e->getMessage(),
				-1
			);

			return;
		}


		return;
	}

}