# IPSymconLuftdaten

[![IPS-Version](https://img.shields.io/badge/Symcon_Version-8.0+-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
![Code](https://img.shields.io/badge/Code-PHP-blue.svg)
[![License](https://img.shields.io/badge/License-CC%20BY--NC--SA%204.0-green.svg)](https://creativecommons.org/licenses/by-nc-sa/4.0/)

## Dokumentation

**Inhaltsverzeichnis**

1. [Funktionsumfang](#1-funktionsumfang)
2. [Voraussetzungen](#2-voraussetzungen)
3. [Installation](#3-installation)
4. [Funktionsreferenz](#4-funktionsreferenz)
5. [Konfiguration](#5-konfiguration)
6. [Anhang](#6-anhang)
7. [Versions-Historie](#7-versions-historie)

## 1. Funktionsumfang

Das Projekt _Luftdaten.info_ wurde von _OK Lab Stuttgart_ initiiert, um flächendeckend die Belastung mit Feinstaub zu messen. Um das erreichen zu können, wurden eine einfache Meßstation entwickelt, die man ohne spezielle Kenntnisse bauen und in Betrieb nehmen kann. Neben dem zentralen Sensor für Feinstaub (PM2.5 und PM10) gibt weiter optionale Sensoren für Temperatur, Luftfeuchtigkeit und Luftdruck. Die Station kommuniziert über WLAN.

Die Messdaten werden von der Station zyklisch an _Luftdaten.info_ und _Madavi.de_ übergeben und stehen dort zum Abruf bereit.
Eine lokale Sensor-Station kann man grundsätzlich auf zwei Arten einbinden
 - pull per http-get: das funktioniert nicht besonders gut, da das Modul nur während der Messungen aufwacht und zu anderen Zeit nicht erreichbar ist.
 - push per http-post: die Station kann die Daten nicht nur an die o.g. API's übergeben sondern auch zusätzlich an eine lokale API.<br>
   Diese Variante ist hier per WebHook realisiert.

Hinweis: aus _Luftdaten.info_ wird _Sensor.community_ - wenn sich etwas relevantes ändert wird das Modul laufend adaptiert, wenn der Prozess abgeschlossen ist, wird die Dokumentation angepasst.

## 2. Voraussetzungen

 - Symcon ab Version 8.0<br>
   Version 4.4 mit Branch _ips_4.4_ (nur noch Fehlerkorrekturen)
 - eine eigene Sensor-Station gemäß Anleitung von https://luftdaten.info oder ein ausgewählter Sensor von http://deutschland.maps.luftdaten.info.

## 3. Installation

### a. Laden des Moduls

Die Konsole von IP-Symcon öffnen. Im Objektbaum unter Kerninstanzen die Instanz __*Modules*__ durch einen doppelten Mausklick öffnen.

In der _Modules_ Instanz rechts oben auf den Button __*Hinzufügen*__ drücken.

In dem sich öffnenden Fenster folgende URL hinzufügen:

`https://github.com/demel42/IPSymconLuftdaten.git`

und mit _OK_ bestätigen.

Anschließend erscheint ein Eintrag für das Modul in der Liste der Instanz _Modules_

### b. Einrichtung in IPS

In IP-Symcon nun _Instanz hinzufügen_ (_CTRL+1_) auswählen unter der Kategorie, unter der man die Instanz hinzufügen will, und Hersteller _Luftdaten.info_ auswählen.
Es werden zwei Module angeboten:
 - lokale Sensor-Station<br>
 das ist für den Abruf der Daten einer lokal installierte Sensor-Station mit allen Sensoren.
 - öffentliche Webseite<br>
das dient dem Abruf von Sensordaten von http://deutschland.maps.luftdaten.info. Es muss für jeden Sensor eine eigene Instanz angelegt werden.

#### Konfiguration für ein eigenen Luftdaten-Sensor

In dem Konfigurationsdialog müssen die Sensoren des Moduls angegeben werden, von denen die Daten übernommen werden sollen. Die Angabe entspricht der Konfigurationswebseite des Sensor-Moduls.

Es wird hierfür ein WebHook _/hook/Luftdaten_ eingerichtet. Wird die Bezeichnung des WebHook geändert, wird der bisherige Eintrag entfernt.

Der WebHook nimmt nur Daten per POST an (sonst HTTP 405) und nur, solange die Instanz aktiv ist (sonst HTTP 503); fehlerhafte Daten werden mit HTTP 400 beantwortet, zu große (über 16 KB) mit HTTP 413.

Der WebHook sollte mit Benutzer und Passwort abgesichert werden (Basic Auth, falsche Angaben → HTTP 401), da er sonst für jeden erreichbar ist (z. B. über die Connect-Adresse); fehlt die Absicherung, weist das Formular oben, direkt unter der Titelzeile, darauf hin.

Auf der Konfigurationsseite des Sensor-Moduls muss die Datenübertragung noch parametriert werden

| Eigenschaft          | Beschreibung |
| :------------------- | :----------- |
| An eigene API senden | aktivieren |
| Server	           | IP-Adresse des IPS-Servers |
| Pfad	               | _/hook/Luftdaten_ |
| Port	               | _3777_ |
| Benutzer             | wie in der Instanz angegeben |
| Passwort             | wie in der Instanz angegeben |

Es wird nur eine lokale Sensor-Station unterstützt.

#### Konfiguration für Sensoren von http://deutschland.maps.luftdaten.info

In dem Konfigurationsdialog muss die ID des Sensors (nur Ziffern) eingegeben werden sowie der Typ des Sensors. Hinweis: in den öffentlichen Daten wird für jeden Sensor eine eigenen ID vergeben, also eine typische Messstation (Feinstaub + Temperatur) sind zwei Sensoren auf der Karten und müssen im IPS getrennt angelegt werden.
Zur Unterstützung der Konfiguration gibt es die Schaltfläche _Prüfe Konfiguration_, die sowohl prüft, ob die Sensor-ID vorhanden ist, als auch den gefundenen Sensortyp ausgibt (die PMS-Varianten PMS1003 … PMS7003 gelten als Sensor _PMS_).

## 4. Funktionsreferenz

### LuftdatenPublic

`IPS_RequestAction(int $InstanzID, 'UpdateData', '')`

ruft die Daten von dem jeweiligen Sensor ab. Wird automatisch zyklisch durch die Instanz durchgeführt im Abstand wie in der Konfiguration angegeben.

`IPS_RequestAction(int $InstanzID, 'VerifyConfiguration', '')`

prüft die Konfiguration gegen einen abgerufenen Datensatz (wie die Schaltfläche _Prüfe Konfiguration_).

### LuftdatenLocal

keine; die Daten werden von der Sensor-Station per WebHook übergeben.

## 5. Konfiguration

### Eigenschaften (LuftdatenPublic)

| Eigenschaft             | Typ     | Standardwert    | Beschreibung |
| :---------------------- | :------ | :-------------- | :----------- |
| Instanz deaktivieren    | boolean | false           | Instanz temporär deaktivieren |
|                         |         |                 | |
| Aktualisiere Daten ...  | integer | 60              | Aktualisierungsintervall, Angabe in Sekunden |
|                         |         |                 | |
| Sensor-ID               | string  |                 | Sensor-ID (nur Ziffern) |
| Sensor                  | boolean |                 | aktivieren des Typs mit der o.g. Sensor-ID verknüpften Sensors |
|                         |         |                 | |
| Darstellungen statt Variablenprofilen verwenden | boolean | _[1]_ | ab Symcon 9.0 _[1]_ |

Anmerkung: die Ermittlung der Messwerte wird in der jeweiligen Messstation eingetragen; der Standardwert sind 150s. Um also alle Messungen mitzubekommen muss man ein kürzeres Intervall wählen (daher 60s).

### Eigenschaften (LuftdatenLocal)

| Eigenschaft             | Typ     | Standardwert    | Beschreibung |
| :---------------------- | :------ | :-------------- | :----------- |
| Webhook                 | string  | /hook/Luftdaten | Bezeichnung des Webhook, anzupassen wenn mehr als eine Instanz im Einsatz ist |
| Benutzer                | string  |                 | optionaler Benutzer für den Zugriff auf den WebHook (dringend empfohlen) |
| Passwort                | string  |                 | Passwort des WebHook-Benutzers |
|                         |         |                 | |
| installierte Sensoren   | boolean |                 | aktivieren der Typen der verbauten Sensoren |
|                         |         |                 | |
| Darstellungen statt Variablenprofilen verwenden | boolean | _[1]_ | ab Symcon 9.0 _[1]_ |

Im Panel _Protokollierung und Debug_ kann das WebHook-Passwort im Debug für eine begrenzte Zeit unmaskiert angezeigt werden (_Geheimnisse im Debug anzeigen_); standardmäßig wird es durch `***` ersetzt.

_[1]_: Darstellungen statt Variablenprofilen<br>
Variablen erhalten statt der Variablenprofile eine Darstellung (_Wertanzeige_; Temperatur auch bei negativen Werten ohne rote Schrift), ebenso die Variablen mit Standardprofilen (`~UnixTimestamp` als _Datum/Uhrzeit_).
Bei Darstellungen legt das Modul keine Variablenprofile an; vorhandene bleiben erhalten und lassen sich im Experten-Bereich mit „Nicht mehr benutzte Variablenprofile löschen“ entfernen (nur Profile, die keine Variable mehr verwendet; Verwendung z. B. in Skripten wird nicht geprüft).
Voreinstellung: bei einer neu angelegten Instanz Darstellungen, bei bestehenden Instanzen weiterhin Variablenprofile. Eine eigene Darstellung bzw. ein eigenes Profil an einer Variable hat Vorrang.

### Schaltflächen (LuftdatenPublic)

| Bezeichnung         | Beschreibung |
| :------------------ | :----------- |
| Prüfe Konfiguration | ruft einen Datensatz ab und prüft die Konfiguration dagegen |
| Aktualisiere Daten  | führt eine sofortige Aktualisierung durch |
| Experten-Bereich    | Variablenprofile erneut einrichten bzw. nicht mehr benutzte löschen, Modul-Informationen, Ressourcenverbrauch |

### Schaltflächen (LuftdatenLocal)

| Bezeichnung         | Beschreibung |
| :------------------ | :----------- |
| Experten-Bereich    | Variablenprofile erneut einrichten bzw. nicht mehr benutzte löschen, Modul-Informationen, Ressourcenverbrauch |

### Variablenprofile

Es werden folgende Variablenprofile angelegt (nur ohne Darstellungen, s. _[1]_):
* Integer<br>
Luftdaten.Wifi

* Float<br>
Luftdaten.Humidity,
Luftdaten.Noise,
Luftdaten.PM,
Luftdaten.Pressure,
Luftdaten.Temperatur

## 6. Anhang

GUIDs

- Modul: `{F3ACD08B-992B-4B5B-8B84-5128AED488C0}`
- Instanzen:
  - LuftdatenPublic: `{60899603-A710-4B6C-A0C4-5F373251BE46}`
  - LuftdatenLocal: `{7BE33479-C99A-4706-8315-ECD3FBDFBA2C}`

## 7. Versions-Historie

Siehe [CHANGELOG.md](CHANGELOG.md).
