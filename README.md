# IPSymconMieleAtHome

[![IPS-Version](https://img.shields.io/badge/Symcon_Version-8.2+-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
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

## 1. Funktionsumfang

Unter dem Begriff _Miele@Home_ wird von Miele die Vernetzung von entsprechend ausgestatteten Haushaltsgeräten angeboten. Zur Vernetzung dienen verschiedene Protokolle (WLAN, Z-Wave, ...) die dann, ggfs. über einen Gateway, mit der Cloud von Miele kommunizieren,
Über diese Cloud kann der Benutzer mit der entsprechenden App von Miele den Status der Geräte kontrollieren und in gewissem Umfang steuern.

Unter dem Begriff _Miele@Home-third-party-API_ bietet Miele einen Zugriff auf diesen Daten an. Neben dem Abruf von Daten ist auch eine gewisse Steuerung möglich.

Mit diesem Modul können diese Daten, passend zu den Gerätetypen, in IP-Symcon visualisiert werden und die vorhandenen Steuerungsmöglichkeiten genutzt werden.

## 2. Voraussetzungen

 - Symcon ab Version 8.2
 - Miele@Home-Account
 - entweder Symcon Connect oder Zugangsdaten zu Miele@Home-third-party-API

Hinweis: Die Statusvariablen werden ausschließlich vom Modul beschrieben; ein `SetValue()` aus eigenen Skripten auf diese Variablen ist nicht möglich (ab Version 3.0).

## 3. Installation

### a. Laden des Moduls

Die Webconsole von IP-Symcon mit _http://\<IP-Symcon IP\>:3777/console/_ öffnen.

Anschließend oben rechts auf das Symbol für den Modulstore (IP-Symcon > 5.1) klicken

![Store](docs/de/img/store_icon.png?raw=true "open store")

Im Suchfeld nun _Miele_ eingeben, das Modul auswählen und auf _Installieren_ drücken.

#### Alternatives Installieren über Modules Instanz (IP-Symcon < 5.1)

Die Webconsole von IP-Symcon mit _http://\<IP-Symcon IP\>:3777/console/_ aufrufen.

Anschließend den Objektbaum _öffnen_.

![Objektbaum](docs/de/img/objektbaum.png?raw=true "Objektbaum")

Die Instanz _Modules_ unterhalb von Kerninstanzen im Objektbaum von IP-Symcon mit einem Doppelklick öffnen und das  _Plus_ Zeichen drücken.

![Modules](docs/de/img/Modules.png?raw=true "Modules")

![Plus](docs/de/img/plus.png?raw=true "Plus")

![ModulURL](docs/de/img/add_module.png?raw=true "Add Module")

Im Feld die folgende URL eintragen und mit _OK_ bestätigen:

```
https://github.com/demel42/IPSymconMieleAtHome.git
```

Anschließend erscheint ein Eintrag für das Modul in der Liste der Instanz _Modules_.

Es wird im Standard der Zweig (Branch) _master_ geladen, dieser enthält aktuelle Änderungen und Anpassungen.
Nur der Zweig _master_ wird aktuell gehalten.

![Master](docs/de/img/master.png?raw=true "master")

Sollte eine ältere Version von IP-Symcon abs 5.0 eingesetzt werden, ist auf das Zahnrad rechts in der Liste zu klicken.
Es öffnet sich ein weiteres Fenster,

![SelectBranch](docs/de/img/select_branch.png?raw=true "select branch")

hier kann man auf einen anderen Zweig wechseln, für ältere Versionen sind entsprechende Zweige auszuwählen.

### b. Miele-Cloud

Es wird ein Account bei _Miele@Home_ benötigt, das macht man am einfachsten über die App oder legt direkt bei Miele ein Benutzerkonto an.

Um Zugriff auf die Miele@Home Daten zu bekommen, gibt es drei Möglichkeiten.

#### Zugriff mit Miele@Home Benutzerdaten über Symcon Connect

Hierzu wird ein aktives Symcon Connect benötigt und den normalen Miele@Home Benutzernamen und Passwort.

#### Zugriff als Entwickler mit eigenem Entwicklerschlüssel

Für den Zugriff der auf die _Miele@Home-third-party-API_ benötigt man zusätzliche Zugriffschlüssel (Client-ID und Client-Secret); diese bekommt man über _https://developer.miele.com_.
Mit dem Entwicklerschlüssel gibt es zwei Arten der Anmeldung:
- _Benutzer/Passwort_: Benutzername und Passwort des Miele@Home-Kontos werden in der Instanz eingetragen; kein Symcon Connect nötig.
- _Anmeldung im Browser_: die Anmeldung erfolgt bei Miele im Browser, Miele meldet das Ergebnis an einen WebHook der Instanz zurück; hierfür wird ein aktives Symcon Connect benötigt.

### c. Einrichtung I/O-Moduls

In IP-Symcon nun unterhalb von _I/O Instanzen_ die Funktion _Instanz hinzufügen_ (_CTRL+1_) auswählen, als Hersteller _Miele_ und als Gerät _Miele@Home I/O_ auswählen.

Im Konfigurationsformular nun den gewünschten Zugang wählen: als Nutzer über Symcon Connect oder als Entwickler mit eigenem Entwicklerschlüssel (Benutzer/Passwort bzw. Anmeldung im Browser).

#### Zugriff mit Miele@Home Benutzerdaten über Symcon Connect

Hierzu auf _**Registrieren**_ drücken. Es öffnet sich ein Browserfenster mit der Anmeldeseite von Miele.

![OAUTH1](docs/de/img/oauth_1.png?raw=true "oauth 1")

Auf der Anmeldeseite von Miele wird der Miele Benutzername (E-Mail) und das Passwort eingetragen. Das passende Land ist auszuwählen.

nachdem die Authentifizierung von IP-Symcon bei Miele@Home erfolgreich war erscheint folgende Meldung.

![OAUTH2](docs/de/img/oauth_2.png?raw=true "oauth 2")

Weiterhin muss man die Erlaubnis zum Zugriff auf die Miele-Geräte erteilen.

![ZUGRIFF_ERTEILEN](docs/de/img/zugriff_erteilen.png?raw=true "zugriff erteilen")

Das Browser Fenster kann nun geschlossen werden und wieder zu IP-Symcon zurückgekeht werden.

#### Zugriff als Entwickler mit eigenem Entwicklerschlüssel (Benutzer/Passwort)

Benutzer (E-Mail) und Passwort des Miele@Home-Kontos, die VG-Auswahl (Land) sowie Client-ID und Client-Secret eintragen und speichern. Die Instanz meldet sich dann selbst bei Miele an und erneuert den Zugang bei Bedarf; mit _Zugang prüfen_ lässt sich der Zugriff testen.

#### Zugriff als Entwickler mit eigenem Entwicklerschlüssel (Anmeldung im Browser)

Client-ID und Client-Secret eintragen und speichern. Dann im Aktionsbereich _**Miele@Home Anmeldung**_ drücken; es öffnet sich ein Browserfenster mit der Anmeldeseite von Miele. Dort das Land wählen, mit dem Miele@Home-Konto anmelden und die Geräte auswählen, auf die zugegriffen werden darf (ohne Auswahl bleibt die Geräteliste leer). Nach der Meldung _Anmeldung war erfolgreich_ kann das Browserfenster geschlossen werden; anschließend den Zugriff mit _Zugang prüfen_ testen.

Die Rückmeldung von Miele geht an den WebHook _\<Connect-URL\>/hook/MieleAtHomeSplitter/oauth_ (Property `hook`, nicht im Formular; bei Bedarf, z. B. bei mehreren Splitter-Instanzen, per Script mit `IPS_SetProperty()` und `IPS_ApplyChanges()` änderbar); der Refresh-Token ist ca. ein Jahr gültig, danach ist eine erneute Anmeldung erforderlich. Ist der WebHook nicht registriert oder einer anderen Instanz zugeordnet, weist ein Hinweis oben im Formular darauf hin.

Hinweis: Miele hatte die Anmeldung mit Benutzername und Passwort zeitweise gesperrt; seit Dezember 2026 ist sie wieder möglich. Fällt eine der beiden Arten aus, kann in der Instanz auf die andere umgestellt werden.

### d. Einrichtung des Konfigurator-Moduls

In IP-Symcon nun unterhalb von _Konfigurator Instanzen_ die Funktion _Instanz hinzufügen_ (_CTRL+1_) auswählen, als Hersteller _Miele_ und als Gerät _Miele@Home Konfigurator_ auswählen.
In der Liste nun das zu erstellende Gerät auswählen, das man erstellen will. Der Konfigurator legt dann eine Geräte Instanz an.

### e. Einrichtung des Geräte-Moduls

Eine manuelle Einrichtung eines Gerätemoduls ist nicht erforderlich, das erfolgt über den Konfigurator.
In dem Geräte-Modul ist ggfs nur das Abfrage-Intervall anzupassen, die anderen Felder, insbesondere die _Seriennummer_ (diese ist die Identifikation des Gerätes) und die _Geräte-Typ-ID_ (diese steuert, welche Variablen angelegt werden) müssen unverändert bleiben.

Wichtig: da keine vollständige Dokumentation vorliegt, welche Geräte es gibt bzw. welche Geräte sinnvollerweise welche Variablen füllen, ist die Liste der unterstützten Geräte unvollständig und muss dann im Bedarfsfall erweitert werden.

## 4. Funktionsreferenz

siehe https://www.miele.com/developer/swagger-ui/put_additional_info.html

`boolean MieleAtHome_Start(integer $InstanzID)`<br>

`boolean MieleAtHome_Stop(integer $InstanzID)`<br>

`boolean MieleAtHome_Pause(integer $InstanzID)`<br>

`boolean MieleAtHome_StartSuperfreezing(integer $InstanzID)`<br>

`boolean MieleAtHome_StopSuperfreezing(integer $InstanzID)`<br>

`boolean MieleAtHome_StartSupercooling(integer $InstanzID)`<br>

`boolean MieleAtHome_StopSupercooling(integer $InstanzID)`<br>

`boolean MieleAtHome_LightEnable(integer $InstanzID)`<br>

`boolean MieleAtHome_LightDisable(integer $InstanzID)`<br>

`boolean MieleAtHome_PowerOn(integer $InstanzID)`<br>
Anmerkung: es ist unklar, bei welchen Gerätetypen es funktioniert, das Geräte aus dem ausgeschalteten Zustand einzuschalten.

`boolean MieleAtHome_PowerOff(integer $InstanzID)`<br>

`boolean MieleAtHome_SetStarttime(integer $InstanzID, int $hour, int $minute)`<br>
*hour* und *minute* sind relative Angabe zu dem jetzigen Zeitpunkt

`boolean MieleAtHome_StartProgram(integer $InstanzID, int $programId)`<br>
*programId* ist die interne Kennung eines Geräteprogramms; die Auswahl der Variable *Programm starten* (Variablenprofil *MieleAtHome.Programs_<InstanzID>* bzw. Darstellung) wird gefüllt, sobald das Gerät die Funktion aktiviert.
Auf dem Gerät muss *mobiler Start* aktiviert sein und es muss eingeschaltet worden sein - nach dem Einschalten ein paar Sekunden warten.

`boolean MieleAtHome_SetTargetTemperature(integer $InstanzID, int $zone, int $temp)`<br>
setzt die Soll-Temperatur der Zone *zone* (z. B. Kühl- bzw. Gefrierteil) auf *temp* °C; Minimum und Maximum werden vom Gerät vorgegeben und geprüft.

`boolean MieleAtHome_SetOperationMode(integer $InstanzID, int $mode)`<br>
setzt die Betriebsart *mode*, sofern das Gerät diese aktuell anbietet (Werte siehe Variablenprofil der Variable *Betriebsart*).

## 5. Konfiguration

### a. I/O-Modul

#### Variablen

| Eigenschaft                    | Typ     | Standardwert | Beschreibung |
| :----------------------------- | :------ | :----------- | :----------- |
| Instanz deaktivieren           | boolean | false        | Instanz temporär deaktivieren |
|                                |         |              | |
| Verbindungstyp                 | integer | 0            | Auswahl der Art der Verbindung: **Symcon Connect** (1), **Entwicklerschlüssel – Benutzer/Passwort** (2), **Entwicklerschlüssel – Anmeldung im Browser** (3) |
|                                |         |              | |
| - nur bei _Entwicklerschlüssel_ - |      |              | |
| Client-ID                      | string  |              | Miele@Home API-Zugangsdaten: Client-ID |
| Client-Secret                  | string  |              | Miele@Home API-Zugangsdaten: Client-Secret (verdeckt, mit _einblenden_ lesbar) |
| - nur bei _Benutzer/Passwort_ - |        |              | |
| Benutzer                       | string  |              | Miele@Home-Konto: E-Mail |
| Passwort                       | string  |              | Miele@Home-Konto: Passwort (verdeckt, mit _einblenden_ lesbar) |
| VG-Auswahl                     | string  |              | Land des Miele@Home-Kontos; muss ausgewählt werden |
| Sprache                        | string  |              | Sprache von Text-Ausgaben der API und der Ereignisse (Event-API); muss ausgewählt werden |
|                                |         |              | |
| Event-API benutzen             | boolean | true         | Ereignisse von Miele über eine SSE-Client-Instanz empfangen _[2]_ |
|                                |         |              | |
|                                |         |              | Behandlung von Kommunikationsfehlern _[1]_ |
| Timeout eines Abrufs           | integer | 15           | - Timeout eines HTTP-Aufrufs in Sekunden |
| Anzahl der Versuche            | integer | 3            | - Anzahl der Versuche nach Kommunikationsfehler |
| Verzögerung zwischen Versuchen | float   | 1            | - Verzögerung zwischen den Versuchen in Sekunden |
|                                |         |              | |
| Protokollierung und Debug      |         |              | Panel: |
| - Daten von API-Aufrufen sammeln | boolean | true       | API-Aufrufe in einem Medienobjekt protokollieren; Schaltflächen zur API-Aufruf-Statistik |
| - Geheimnisse im Debug anzeigen |        |              | befristet Zugangsdaten/Token im Debug unmaskiert anzeigen (Fehlersuche) |

_[1]_: als Kommunikationsfehler werden die Abrufe definiert, bei der es keine qualifizierte Reaktion der Gegenseite gibt (also einen HTTP-Code).<br>
Achtung: die maximale Wartezeit in Sekunden berechnet sich wie folgt: ((*Timeout* + *Verzögerung*) * *Anzahl*) + 1 => solange ist der Thread der Instanz maximal blockiert!
Ein Hinweis: diese Angabe betreffen nur die Kommunikation durch das Splitter-Modul. Der als IO verwendete SSE-Client ist Bestandteil von Symcon und kann nicht geändert werden.

_[2]_: beim Anlegen des Splitters schlägt die Konsole den SSE-Client vor bzw. legt ihn an. Wird die Event-API erst später eingeschaltet, weist das Konfigurationsformular darauf hin, dass noch kein SSE-Client verbunden ist; die Verbindung wird dann in der Konsole über „Übergeordnete Instanz ändern“ hergestellt. Beim Ausschalten wird die Verbindung zum SSE-Client getrennt. 
Der Splitter versucht, eventuelle problematische Situationen in der IO-Instanz zu "reparieren": geht der SSE-Client auf Fehler, wird ein abgelaufener (bzw. bald ablaufender) Token sofort erneuert; ist der Token noch gültig, bekommt der IO zunächst 5 Minuten Zeit, sich selbst neu zu verbinden, danach wird er mit neuem Token neu aufgesetzt (bei weiterem Fehler mit wachsendem Abstand bis zu 60 Minuten).

#### Schaltflächen

| Bezeichnung           | Beschreibung |
| :-------------------- | :----------- |
| Miele@Home Anmeldung  | Anmeldung bei Miele (bei _Developer_ nur mit aktivem Symcon Connect) |
| Zugang prüfen         | Prüft, ob die Angaben korrekt sind |
| Experten-Bereich      | Token löschen |
| Modul-Aktivitäten     | die letzten Ereignisse (Token-Erneuerung, jeder Statuswechsel des SSE-IO und die Reaktion darauf) |

### b. Konfigurator-Modul

| Eigenschaft | Beschreibung |
| :---------- | :----------- |
| Kategorie   | opt. Angabe einer Kategorie, unterhalb der die Instanzen angelegt werden |
| Gerät       | Auswahlliste der Geräte des angegebenen Miele-Kontos |

Im Panel _Protokollierung und Debug_ stehen die Schaltflächen _Modul-Informationen_ und _Ressourcenverbrauch_.

### c. Geräte-Modul

| Eigenschaft             | Typ     | Standardwert | Beschreibung |
| :---------------------- | :-----  | :----------- | :----------- |
| Modul ist deaktiviert   | boolean | false        | Modul temporär deaktivieren |
|                         |         |              | |
| Geräete-Typ-ID          | integer |              | wird im Konfigurator gesetzt und darf nicht geändert werden, bestimmte die auszugebenden Felder |
| Geräte-Typ              | string  |              | wird im Konfigurator gesetzt |
| Seriennummer            | string  |              | wird im Konfigurator gesetzt und darf nicht geändert werden |
| Modell                  | string  |              | wird im Konfigurator gesetzt |
| Update-Intervall        | integer | 60           | Intervall der Datenabfrage in Minuten |
|                         |         |              | |
| Code in Text übersetzen |         |              | Übersetzte Statustexte aus der API ignoreiren und selbst umsetzen |
|  ... Status             | boolean | false        | |
|  ... Programm           | boolean | false        | |
|  ... Phase              | boolean | false        | |
|  ... Trockenstufe       | boolean | false        | |
|  ... Entlüftungsstufe   | boolean | false        | |
|                         |         |              | |
| Darstellungen statt Variablenprofilen verwenden | boolean | (s. Text) | ab Symcon 9.0 |
|                         |         |              | |
| Protokollierung und Debug |       |              | Panel: _Meldung erzeugen, wenn das Gateway inaktiv ist_ |

Zu _Darstellungen statt Variablenprofilen verwenden_: Variablen mit Werte-Zuordnungen erhalten eine Darstellung (mit Aktion _Aufzählung_, sonst _Wertanzeige_), Variablen ohne Zuordnungen _Wertanzeige_ mit Einheit, die Solltemperatur von Kühl-/Gefrierschrank _Werteingabe_; die Auswahl der Programme wird zur Laufzeit nachgeführt; ebenso die Variablen mit Standardprofilen (`~UnixTimestamp`/`~UnixTimestampTime` als _Datum/Uhrzeit_). Farben als Hintergrundfarbe wie im Profil. Bei Darstellungen legt das Modul keine Variablenprofile an und pflegt das Profil der Instanz (`MieleAtHome.Programs_<InstanzID>`) nicht; vorhandene Profile bleiben erhalten und lassen sich im Experten-Bereich mit „Nicht mehr benutzte Variablenprofile löschen“ entfernen (nur Profile, die keine Variable mehr verwendet; Verwendung z. B. in Skripten wird nicht geprüft). Voreinstellung: bei einer neu angelegten Instanz Darstellungen, bei bestehenden Instanzen weiterhin Variablenprofile. Unter Symcon < 9.0 ist die Einstellung nicht sichtbar.

| Bezeichnung         | Beschreibung |
| :------------------ | :----------- |
| Daten aktualisieren | Abfrage der aktuellen Daten |
| Experten-Bereich    | Variablenprofile erneut einrichten bzw. nicht mehr benutzte löschen |


Bisher unterstützte Gerätetypen

| Geräete-Typ-ID | Geräte-Typ |
| :------------- | :--------- |
| 1              | Waschmaschine |
| 2              | Wäschetrockner |
| 7              | Geschirrspüler |
| 12             | Backofen |
| 13             | Backofen mit Mikrowelle |
| 17             | Kaffeemaschine |
| 18             | Dunstabzugshaube |
| 19             | Kühlschrank |
| 20             | Gefrierschrank |
| 21             | Kühl/Gefrier-Kombination |
| 25             | Wärmeschublade |
| 27             | Induktions-Kochfeld |
| 31             | Dampfgarer mit Backofen-Funktion |
| 45             | Dampfgarer mit Mikrowelle |

### Variablenprofile

(nur ohne Darstellungen, s. _Darstellungen statt Variablenprofilen verwenden_)

* Boolean<br>
MieleAtHome.Door,
MieleAtHome.YesNo

* Integer<br>
MieleAtHome.Action,
MieleAtHome.BatteryLevel,
MieleAtHome.Duration,
MieleAtHome.Light,
MieleAtHome.OperationMode,
MieleAtHome.PlateStep
MieleAtHome.Programs_<InstanzID>,
MieleAtHome.PowerSupply,
MieleAtHome.SpinningSpeed,
MieleAtHome.Status,
MieleAtHome.Supercooling,
MieleAtHome.Superfreezing,
MieleAtHome.Temperature,
MieleAtHome.WorkProgress

* Float<br>
MieleAtHome.Energy,
MieleAtHome.Water

## 6. Anhang

GUIDs

- Modul: `{122A97CE-7642-4D77-B656-242B3E08AEA9}`
- Instanzen:
  - MielelAtHomeSplitter: `{996743FB-1712-47A3-9174-858A08A13523}`
  - MielelAtHomeConfig: `{1381CC46-77BF-4EA7-B954-85A0FDD28997}`
  - MielelAtHomeDevice: `{C2672DE6-E854-40C0-86E0-DE1B6B4C3CAB}`
- Nachrichten:
	- `{AE164AF6-A49F-41BD-94F3-B4829AAA0B55}`: an MieleAtHomeSplitter
	- `{D39AEB86-E611-4752-81C7-DBF7E41E79E1}`: an MieleAtHomeConfig, MieleAtHomeDevice
	- `{40C8346D-9284-1D83-67C7-F9B46EF28C05}`: an MieleAtHomeDevice

Verweise:
- https://www.miele.com/developer/index.html
