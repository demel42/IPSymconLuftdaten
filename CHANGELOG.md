# Versions-Historie

- 1.26 @ 18.12.2026 15:00
  - Neu: optional Darstellungen statt Variablenprofilen (ab Symcon 9.0; Voreinstellung bei neuen Instanzen); bei Darstellungen werden keine Variablenprofile mehr angelegt, nicht mehr benutzte lassen sich im Experten-Bereich löschen
  - Änderung: Konfigurationsformular: Panel „Protokollierung und Debug“ (LuftdatenLocal: WebHook-Passwort unmaskiert im Debug), Experten-Bereich mit Variablenprofilen, Modul-Informationen und Ressourcenverbrauch, Version in der Kopfzeile
  - Änderung: Variablenprofile werden erst beim Übernehmen der Konfiguration angelegt
  - Änderung: Mindestversion Symcon 8.0
  - Änderung: Voreinstellung „Darstellungen statt Variablenprofilen“ jetzt über `Migrate()`: bestehende Instanzen behalten beim Update verlässlich die Variablenprofile, neue Instanzen erhalten Darstellungen
  - update submodule CommonStubs
    - Darstellungen statt Variablenprofilen
    - Formular: Panel „Protokollierung und Debug“, Modul-Informationen als Dialog und auch im Debug
    - Darstellungen: negative Werte in roter Schrift (nicht bei dBm), Wertanzeige mit Abstufung der Einheit bzw. als Dauer
    - Prüfung von Werten gegen die Profil-Definition auch ohne angelegtes Variablenprofil
    - ApiCallCollect(): wechselnde Zahlen im Fehlertext von curl vereinheitlicht
    - Darstellungen: Hilfsfunktion für eine Datenrate mit Abstufung der Einheit
    - bestehende Instanzen behalten beim Update die Variablenprofile (über `Migrate()`)

- 1.25.1 @ 07.12.2026 11:16
  - Neu: LuftdatenLocal: der WebHook lässt sich mit Benutzer und Passwort absichern (in der Sensor-Station bei "An eigene API senden" einzutragen); ohne Absicherung steht oben im Formular ein Hinweis
  - Fix: LuftdatenLocal: der WebHook nimmt nur noch Daten per POST und bis zu einer Größe von 16 KB an
  - Änderung: LuftdatenLocal: Zugangsdaten werden im Debug maskiert; im Panel „Information“ lassen sie sich für eine begrenzte Zeit einblenden
  - interne Änderungen
    - GitHub-Action (Style-Check) entfernt

- 1.25 @ 02.12.2026 16:03
  - Fix: LuftdatenLocal: der WebHook verarbeitet Daten nur noch bei gültigem Instanz-Status (sonst HTTP 503) und überschreibt dabei keinen Fehlerstatus (z. B. "kein Sensor") mehr; fehlerhafte Daten werden mit HTTP 400 beantwortet
  - Fix: LuftdatenLocal: nach Änderung der Bezeichnung des WebHook wird der bisherige WebHook-Eintrag entfernt
  - Fix: LuftdatenLocal: Werte der Sensoren PMS, HTU21D und DS18B20 wurden nicht übernommen (Variablen wurden nicht angelegt); der von der Station mitgeschickte Wert `interval` wird ignoriert
  - Fix: unbekannte Messwerte wurden per echo ausgegeben (Fehlermeldung im Log bzw. in der Antwort an die Sensor-Station), jetzt nur noch im Debug; fehlerhafte Einträge werden übersprungen
  - Fix: LuftdatenPublic: Antwort von data.sensor.community wird auf gültiges JSON und vollständige Datensätze geprüft; Zeitstempel einheitlich als UTC ausgewertet
  - Fix: LuftdatenPublic: "Prüfe Konfiguration" meldete bei PMS-Sensoren (PMS1003 … PMS7003) fälschlich eine abweichende Konfiguration
  - Fix: LuftdatenPublic: Update-Intervall beim Systemstart nur noch bei aktiver Instanz gesetzt
  - Änderung: LuftdatenPublic: Sensor-ID darf nur aus Ziffern bestehen
  - Änderung: LuftdatenPublic: nach HTTP 404 wird beim nächsten Intervall erneut abgerufen (wie bei einem Serverfehler), statt den Abruf bis zum erneuten Speichern einzustellen
  - Versions-Historie aus dem README nach CHANGELOG.md verschoben; README überarbeitet (Mindestversion 6.2 gemäß library.json, Funktionsreferenz, Schreibfehler)
  - interne Änderungen
  - update submodule CommonStubs
    - `GetArrayElem()` korrigiert
    - `MaskSecrets()` inkl. optionaler unmaskierter Ausgabe
    - `GetOAuthState()`, `CheckOAuthState()`, `ClearOAuthState()`, `UnregisterOAuth()`
    - Fix `UnregisterHook()`
    - Submodul `.style` entfernt

- 1.24 @ 11.05.2026 15:02
  - Fix: Änderung von deprecated php code
  - update submodule CommonStubs

- 1.23 @ 27.03.2026 14:18
  - Verbesserung: Absicherung der Eingabe des WebHook durch einen regulären Ausdruck
  - Fix: Anpassung für IPS 9
  - interne Änderung
  - update submodule CommonStubs

- 1.22 @ 02.01.2025 14:28
  - interne Änderung
  - update submodule CommonStubs

- 1.21 @ 06.02.2024 09:46
  - Verbesserung: Angleichung interner Bibliotheken anlässlich IPS 7
  - update submodule CommonStubs

- 1.20 @ 03.11.2023 11:06
  - Neu: Ermittlung von Speicherbedarf und Laufzeit (aktuell und für 31 Tage) und Anzeige im Panel "Information"
  - update submodule CommonStubs

- 1.19 @ 04.07.2023 14:44
  - Vorbereitung auf IPS 7 / PHP 8.2
  - update submodule CommonStubs
    - Absicherung bei Zugriff auf Objekte und Inhalte

- 1.18 @ 09.12.2022 09:14
  - Neu: Bezeichnung des Webhook kann angepasst werden
  - update submodule CommonStubs

- 1.17.1 @ 07.10.2022 13:59
  - update submodule CommonStubs
    Fix: Update-Prüfung wieder funktionsfähig

- 1.17 @ 07.07.2022 12:24
  - einige Funktionen (GetFormElements, GetFormActions) waren fehlerhafterweise "protected" und nicht "private"
  - interne Funktionen sind nun private und ggfs nur noch via IPS_RequestAction() erreichbar
  - Fix: Angabe der Kompatibilität auf 6.2 korrigiert
  - Verbesserung: IPS-Status wird nur noch gesetzt, wenn er sich ändert
  - update submodule CommonStubs

- 1.16.2 @ 17.05.2022 15:38
  - update submodule CommonStubs
    Fix: Absicherung gegen fehlende Objekte

- 1.16.1 @ 10.05.2022 15:06
  - update submodule CommonStubs

- 1.16 @ 01.05.2022 16:50
  - IPS-Version ist nun minimal 6.0
  - Anzeige der Modul/Bibliotheks-Informationen, Referenzen und Timer
  - Implememtierung einer Update-Logik
  - Überlagerung von Translate und Aufteilung von locale.json in 3 translation.json (Modul, libs und CommonStubs)
  - diverse interne Änderungen

- 1.15.1 @ 06.01.2022 16:37
  - automatischer Retry nach HTTP-Server-Error

- 1.15 @ 29.12.2021 17:38
  - API-URL hat sich geändert
  - Anzeige der Modul/Bibliotheks-Informationen

- 1.14 @ 25.09.2021 09:11
  - Lärmsensor (DNMS) hinzugefügt

- 1.13 @ 14.07.2021 18:40
  - PHP_CS_FIXER_IGNORE_ENV=1 in github/workflows/style.yml eingefügt
  - Schalter "Instanz ist deaktiviert" umbenannt in "Instanz deaktivieren"

- 1.12 @ 23.07.2020 09:50
  - LICENSE.md hinzugefügt
  - define's durch statische Klassen-Variablen ersetzt
  - library.php in local.php umbenannt
  - lokale Funktionen aus common.php in locale.php verlagert

- 1.11 @ 30.12.2019 10:56
  - Anpassungen an IPS 5.3
    - Formular-Elemente: 'label' in 'caption' geändert
  - Fix in CreateVarProfile()

- 1.10 @ 10.10.2019 17:27
  - Anpassungen an IPS 5.2
    - IPS_SetVariableProfileValues(), IPS_SetVariableProfileDigits() nur bei INTEGER, FLOAT
    - Dokumentation-URL in module.json
  - Umstellung auf strict_types=1
  - Umstellung von StyleCI auf php-cs-fixer

- 1.9 @ 09.08.2019 14:32
  - Schreibfehler korrigiert

- 1.8 @ 26.04.2019 16:44
  - Übersetzung korrigiert

- 1.7 @ 29.03.2019 16:19
  - SetValue() abgesichert

- 1.6 @ 21.03.2019 17:04
  - Anpassungen IPS 5, Abspaltung von Branch _ips_4.4_
  - Schalter, um ein Modul (temporär) zu deaktivieren
  - form.json in GetConfigurationForm() abgebildet
  - Konfigurations-Element IntervalBox -> NumberSpinner

- 1.5 @ 23.01.2019 18:18
  - curl_errno() abfragen

- 1.4 @ 30.12.2018 15:26
  - Werte für den Sensor _BMP280_ haben nicht (wie in der Doku steht) den Prefix _BMP_ sondern _BMP280_

- 1.3 @ 22.12.2018 11:37
  - Fehler in der http-Kommunikation nun nicht mehr mit _echo_ (also als **ERROR**) sondern mit _LogMessage_ als **NOTIFY**

- 1.2 @ 21.12.2018 13:10
  - Standard-Konstanten verwenden

- 1.1 @ 17.09.2018 17:13
  - Versionshistorie dazu
  - define's der Variablentypen
  - Schaltfläche mit Link zu README.md im Konfigurationsdialog

- 1.0 @ 18.05.2018 15:31
  - Initiale Version
