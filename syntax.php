<?php

use dokuwiki\Extension\SyntaxPlugin;

class syntax_plugin_fileimport extends SyntaxPlugin
{
    public function getType()
    {
        return 'substition';
    }

    public function getSort()
    {
        return 155;
    }


	public function connectTo($mode)
	{
		if ($mode !== 'base') {
			return;
		}

		$this->Lexer->addSpecialPattern(
			'\{\{fileimport(?:\s+.*?)?\}\}',
			$mode,
			'plugin_fileimport'
		);
	}


	public function handle(
		$match,
		$state,
		$pos,
		Doku_Handler $handler
	) {
		$params = [];

		$content = trim(
			substr(
				$match,
				strlen('{{fileimport'),
				-2
			)
		);

		preg_match_all(
			'/([a-zA-Z0-9_-]+)=(".*?"|\S+)/',
			$content,
			$matches,
			PREG_SET_ORDER
		);

		foreach ($matches as $match) {
			$params[$match[1]] =
				trim(
					$match[2],
					'"'
				);
		}

		return $params;
	}


	public function render(
		$mode,
		Doku_Renderer $renderer,
		$data
	) {
		if ($mode !== 'xhtml') {
			return false;
		}

		$renderer->nocache();

		global $ID;

		$namespace = getNS($ID);

		if (isset($data['namespace'])) {
			$namespace = $data['namespace'];
		}
		
		$importId =
			$_POST['fileimport_importid']
			?? '';



		/*
		 * ------------------------------------------------
		 * 1. Import-Ergebnis
		 * ------------------------------------------------
		 */
		if (
			isset($_POST['fileimport_import'])
			&& $importId !== ''
		) {

			$resultFile =
				DOKU_INC
				. 'data/meta/fileimport/'
				. basename($importId)
				. '/result.json';


			if (file_exists($resultFile)) {

				$result =
					json_decode(
						file_get_contents($resultFile),
						true
					);


				if (
					is_array($result)
				) {

					if (file_exists($resultFile)) {

						$result =
							json_decode(
								file_get_contents($resultFile),
								true
							);

						if (is_array($result)) {

							$renderer->doc .=
								'<h2>Import abgeschlossen</h2>';

							// Ergebnis-Tabelle:

							$renderer->doc .=
								'<table class="inline">';

							$renderer->doc .= '<tr>';
							$renderer->doc .= '<th></th>';
							$renderer->doc .= '<th>Anzahl</th>';
							$renderer->doc .= '</tr>';


							$renderer->doc .= '<tr>';
							$renderer->doc .= '<td>Wiki-Seiten</td>';
							$renderer->doc .= '<td>'
								. (int)($result['pages'] ?? 0)
								. '</td>';
							$renderer->doc .= '</tr>';


							$renderer->doc .= '<tr>';
							$renderer->doc .= '<td>Medien</td>';
							$renderer->doc .= '<td>'
								. (int)($result['media'] ?? 0)
								. '</td>';
							$renderer->doc .= '</tr>';


							$renderer->doc .= '<tr>';
							$renderer->doc .= '<td>Übersprungen</td>';
							$renderer->doc .= '<td>'
								. (int)($result['skipped'] ?? 0)
								. '</td>';
							$renderer->doc .= '</tr>';


							$renderer->doc .= '<tr>';
							$renderer->doc .= '<td>Fehler</td>';
							$renderer->doc .= '<td>'
								. (int)($result['errors'] ?? 0)
								. '</td>';
							$renderer->doc .= '</tr>';

							$renderer->doc .= '</table>';

							return true;
						}
					}

				}

			}

			if (
				!empty($result['error_list'])
			) {

				$renderer->doc .=
					'<h3>Fehler</h3>';

				$renderer->doc .=
					'<table class="inline">';

				$renderer->doc .= '<tr>';
				$renderer->doc .= '<th>Typ</th>';
				$renderer->doc .= '<th>Quelle</th>';
				$renderer->doc .= '<th>Ziel</th>';
				$renderer->doc .= '<th>Fehler</th>';
				$renderer->doc .= '</tr>';


				foreach (
					$result['error_list']
					as $error
				) {

					$renderer->doc .= '<tr>';

					$renderer->doc .=
						'<td>'
						. hsc($error['type'] ?? '')
						. '</td>';

					$renderer->doc .=
						'<td><code>'
						. hsc($error['source'] ?? '')
						. '</code></td>';

					$renderer->doc .=
						'<td><code>'
						. hsc($error['target'] ?? '')
						. '</code></td>';

					$renderer->doc .=
						'<td>'
						. hsc($error['error'] ?? '')
						. '</td>';

					$renderer->doc .= '</tr>';
				}

				$renderer->doc .= '</table>';
			}

		}


		/*
		 * 2. Vorschau vorhanden?
		 */
		if ($importId !== '') {

			$previewFile =
				DOKU_INC
				. 'data/meta/fileimport/'
				. basename($importId)
				. '/preview.json';


			if (file_exists($previewFile)) {

				$preview =
					json_decode(
						file_get_contents($previewFile),
						true
					);


				if (
					!is_array($preview)
					||
					!isset($preview['entries'])
				) {

					$renderer->doc .=
						'<p class="error">'
						. 'Vorschau konnte nicht geladen werden.'
						. '</p>';

					return true;
				}


				$renderer->doc .=
					'<h2>Import-Vorschau</h2>';


				$renderer->doc .=
					'<p>'
					. '<strong>Ziel:</strong> '
					. hsc($preview['target'] ?? '')
					. '</p>';


				$renderer->doc .=
					'<p>'
					. '<strong>ZIP:</strong> '
					. hsc($preview['zip'] ?? '')
					. '</p>';


				/*
				 * Neues Formular für den Import
				 */
				$renderer->doc .=
					'<form method="post">';


				/*
				 * Import-ID
				 */
				$renderer->doc .=
					'<input type="hidden" '
					. 'name="fileimport_importid" '
					. 'value="'
					. hsc($importId)
					. '">';


				/*
				 * Auswahlbuttons
				 */
				$renderer->doc .=
					'<p>';

				$renderer->doc .=
					'<button type="button" '
					. 'onclick="fileimportSelectAll(true)">'
					. 'Alle auswählen'
					. '</button>';


				$renderer->doc .=
					' ';


				$renderer->doc .=
					'<button type="button" '
					. 'onclick="fileimportSelectAll(false)">'
					. 'Alle abwählen'
					. '</button>';


				$renderer->doc .=
					'<p>'
					. '<label for="fileimport_date_filter">'
					. '<strong>Änderungen abwählen bis:</strong> '
					. '</label>'
					. '<input type="date" '
					. 'id="fileimport_date_filter" '
					. 'style="height:36px !important; '
					. 'padding:1px 4px; '
					. 'box-sizing:border-box;">'
					. ' '
					. '<button type="button" '
					. 'id="fileimport-date-filter-button">'
					. 'Anwenden'
					. '</button>'
					. '</p>';


				$renderer->doc .=
					'</p>';


				/*
				 * Anzahl
				 */
				$renderer->doc .=
					'<p id="fileimport-count">'
					. count($preview['entries'])
					. ' Einträge'
					. '</p>';


				/*
				 * Tabelle
				 */
				$renderer->doc .=
					'<table class="inline">';


				$renderer->doc .= '<tr>';

				$renderer->doc .= '<th></th>';
				$renderer->doc .= '<th>Typ</th>';
				$renderer->doc .= '<th>Quelle</th>';
				$renderer->doc .= '<th>Ziel</th>';
				$renderer->doc .= '<th>Aktion</th>';
				$renderer->doc .= '<th>Status</th>';
				$renderer->doc .= '<th>Letzte Änderung</th>';

				$renderer->doc .= '</tr>';


				foreach ($preview['entries'] as $entry) {

					$existingDate = '';
					$existingTimestamp = '';

					if (($entry['status'] ?? '') === 'Vorhanden') {

						if (($entry['type'] ?? '') === 'Seite') {
							$existingFile = wikiFN($entry['target']);
						} elseif (($entry['type'] ?? '') === 'Medium') {
							$existingFile = mediaFN($entry['target']);
						} else {
							$existingFile = '';
						}

						if ($existingFile !== '') {

							clearstatcache(true, $existingFile);

							if (is_file($existingFile)) {

								$mtime = filemtime($existingFile);

								if ($mtime !== false) {

									$existingTimestamp = (string)$mtime;

									$existingDate =
										date(
											'd.m.Y H:i:s',
											$mtime
										);
								}
							}
						}
					}
					
					
					$entryId =
						$entry['id']
						?? '';


					$renderer->doc .= '<tr>';


					/*
					 * Auswahl
					 */
					$renderer->doc .= '<td>';

					$renderer->doc .=
						'<input type="checkbox" '
						. 'name="fileimport_entries[]" '
						. 'value="' . hsc($entryId) . '" '
						. 'data-existing-timestamp="'
						. hsc((string)$existingTimestamp)
						. '" '
						. 'checked>';

					$renderer->doc .= '</td>';


					/*
					 * Typ
					 */
					$icon = '';

					if (
						($entry['type'] ?? '')
						=== 'Seite'
					) {

						$icon = '📄';

					} elseif (
						($entry['type'] ?? '')
						=== 'Medium'
					) {

						$icon = '🖼';
					}


					$renderer->doc .=
						'<td title="'
						. hsc($entry['type'] ?? '')
						. '">'
						. $icon
						. '</td>';


					/* Quelle */
					$renderer->doc .=
						'<td><code>'
						. hsc($entry['source'] ?? '')
						. '</code></td>';


					/* Ziel */
					if (
						($entry['status'] ?? '') === 'Vorhanden'
						&&
						($entry['type'] ?? '') === 'Seite'
					) {

						$renderer->doc .=
							'<td>'
							. '<a href="'
							. wl($entry['target'])
							. '" target="_blank" rel="noopener">'
							. hsc($entry['target'])
							. '</a>'
							. '</td>';

					} elseif (
						($entry['status'] ?? '') === 'Vorhanden'
						&&
						($entry['type'] ?? '') === 'Medium'
					) {

						$mediaUrl =
							DOKU_BASE
							. 'lib/exe/fetch.php?media='
							. rawurlencode(
								$entry['target']
							);

						$renderer->doc .=
							'<td>'
							. '<a href="'
							. hsc($mediaUrl)
							. '" target="_blank" rel="noopener">'
							. hsc($entry['target'])
							. '</a>'
							. '</td>';

					} else {

						$renderer->doc .=
							'<td><code>'
							. hsc($entry['target'] ?? '')
							. '</code></td>';
					}


					/* Aktion */
					$renderer->doc .=
						'<td>'
						. hsc($entry['action'] ?? '')
						. '</td>';

					/* Status */
					$renderer->doc .=
						'<td>'
						. hsc($entry['status'] ?? '')
						. '</td>';

					/* Zeitstempel letzte Änderung */
					$renderer->doc .=
						'<td>'
						. hsc($existingDate)
						. '</td>';

					$renderer->doc .= '</tr>';
				}


				$renderer->doc .= '</table>';


				/*
				 * Import starten
				 */
				$renderer->doc .=
					'<p>';


				$renderer->doc .=
					'<button type="submit" '
					. 'name="fileimport_import" '
					. 'value="1">'
					. 'Import starten'
					. '</button>';


				$renderer->doc .=
					'</p>';


				$renderer->doc .= '</form>';


				/*
				 * JavaScript laden
				 */
				$renderer->doc .=
					'<script src="'
					. DOKU_BASE
					. 'lib/plugins/fileimport/scripts/script.js?'
					. time()
					. '"></script>';


				return true;
			}
		}


		/*
		 * 3. Uploadformular
		 */
		$renderer->doc .=
			'<form method="post" enctype="multipart/form-data">';

		$renderer->doc .=
			'<input type="hidden" '
			. 'name="fileimport_namespace" '
			. 'value="' . hsc($namespace) . '">';

		$renderer->doc .=
			'<p><strong>Ziel-Namensraum:</strong><br>'
			. '<code>' . hsc($namespace) . '</code></p>';

		$renderer->doc .=
			'<p>ZIP-Datei:<br>'
			. '<input type="file" '
			. 'name="fileimport_zip" '
			. 'accept=".zip"></p>';

		$renderer->doc .=
			'<p><button type="submit" '
			. 'name="fileimport_preview" '
			. 'value="1">'
			. 'Vorschau erzeugen'
			. '</button></p>';

		$renderer->doc .=
			'</form>';

		return true;
	}

}