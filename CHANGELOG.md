# Versions-Historie

- 3.1.3 @ 26.12.2026 14:28
  - Neu: Hinweis im Formular, wenn der WebHook nicht registriert oder einer anderen Instanz zugeordnet ist
  - Änderung: Konfigurator: Schaltflächen _Modul-Informationen_ und _Ressourcenverbrauch_ im neuen Panel „Protokollierung und Debug“ statt im Experten-Bereich; Liste der Geräte 5 bis 20 Zeilen hoch
  - interne Änderungen
    - `curl_close()` entfernt (ohne Wirkung seit PHP 8.0)
    - Übersetzungsdateien: eindeutige Gliederungs-Marker (gültiges JSON)
    - nicht mehr benutzte Übersetzung entfernt
  - update submodule CommonStubs
    - Zuordnung des WebHooks prüfbar, Listen im Formular (Referenzen, Ressourcenverbrauch) 5 bis 20 Zeilen hoch

- 3.1.2 @ 22.12.2026 11:15
  - Fix: Splitter – ein Aufruf der OAuth-Rückmeldung ohne oder mit ungültigem Code verwirft eine bestehende Anmeldung nicht mehr

- 3.1.1 @ 21.12.2026 10:55
  - Änderung: Konfigurationsformular
    - Client-Secret und Passwort verdeckt, mit Schaltfläche _einblenden_/_ausblenden_ lesbar
    - Felder für Zugangsdaten etwas breiter
    - Spracheinstellung und VG-Auswahl (bei Benutzer/Passwort) müssen ausgewählt werden; bisher leere Einträge wurden als ungültiger Wert angezeigt, jetzt mit „Bitte auswählen“ und Meldung in der Konfigurationsprüfung
    - fehlender Verbindungstyp wird in der Konfigurationsprüfung gemeldet
    - „Modul-Informationen“ und „Ressourcenverbrauch“ jetzt im Panel „Protokollierung und Debug“
  - update submodule CommonStubs
    - Formular: verdecktes Feld mit _einblenden_/_ausblenden_
    - Formular: Modul-Informationen und Ressourcenverbrauch im Panel „Protokollierung und Debug“
    - Formular: Beschriftung „Geheimnisse wieder ausblenden“

- 3.1 @ 20.12.2026 13:52
  - Neu: Entwickler-Schlüssel wieder mit Anmeldung über Benutzername und Passwort wie bis v2.15 (Miele lässt sie wieder zu), ohne Symcon Connect; die mit v2.16 eingeführte Anmeldung im Browser bleibt als eigener Verbindungstyp erhalten
    - Verbindungstyp „Entwickler-Schlüssel (Benutzer/Passwort)“ hat wieder den bisherigen Wert, ein Update direkt von v2.15 oder älter braucht keine Umstellung
    - Instanzen, die mit v2.16 bis v3.0 im Browser angemeldet wurden, werden beim Update auf „Entwickler-Schlüssel (Anmeldung im Browser)“ umgestellt
    - wer von v2.16 bis v3.0 auf Benutzer/Passwort wechseln möchte: Verbindungstyp umstellen und Benutzer, Passwort und VG-Auswahl eintragen
  - Änderung: „IP-Symcon Connect“ heißt jetzt „Symcon Connect“

- 3.0 @ 20.12.2026 13:33
  - Änderung: Umstellung auf die Basisklasse `IPSModuleStrict`
    - die Statusvariablen sind schreibgeschützt, `SetValue()` aus eigenen Skripten ist nicht mehr möglich
    - WebHook und OAuth werden direkt bei Symcon registriert; die bisherigen Einträge in der WebHook- bzw. OAuth-Control werden automatisch entfernt
    - die übergeordnete Instanz wird beim Anlegen über die Konsole vorgeschlagen
    - Event-API: der SSE-Client wird nicht mehr vom Modul verbunden; ist er bei eingeschalteter Event-API nicht verbunden, weist das Konfigurationsformular darauf hin
  - Fix: Fehlerbehandlung bei HTTP-Code 403 (forbidden)
  - Änderung: Mindestversion Symcon 8.2
  - interne Änderungen
  - update submodule CommonStubs
    - Unterstützung von `IPSModuleStrict`
    - Hilfsfunktionen für den Datenfluss (HEX-Kodierung bei `IPSModuleStrict`)

- 2.16 @ 18.12.2026 15:01
  - Fix: Zugang mit Entwicklerschlüssel: Miele unterstützt die Anmeldung mit Benutzername/Passwort nicht mehr; die Anmeldung erfolgt nun über den Browser (Schaltfläche „Miele@Home Anmeldung“, benötigt IP-Symcon Connect), Token über den neuen Anmeldeserver von Miele; Rückmeldung über den WebHook _/hook/MieleAtHomeSplitter_ (Property `hook`, per Script änderbar). Nach dem Update ist eine erneute Anmeldung erforderlich
  - Änderung: Felder Benutzer, Passwort und VG-Auswahl entfernt
  - Änderung: Konfigurationsformular: Panel „Protokollierung und Debug“ (Splitter: Daten von API-Aufrufen sammeln, Geheimnisse unmaskiert im Debug; Gerät: Meldung bei inaktivem Gateway), Modul-Informationen und Ressourcenverbrauch im Experten-Bereich, Version in der Kopfzeile
  - Änderung: Splitter ohne Schaltfläche für Variablenprofile (legt keine an)
  - Änderung: Mindestversion Symcon 8.0
  - Änderung: Voreinstellung „Darstellungen statt Variablenprofilen“ jetzt über `Migrate()`: bestehende Instanzen behalten beim Update verlässlich die Variablenprofile, neue Instanzen erhalten Darstellungen
  - update submodule CommonStubs
    - Formular: Panel „Protokollierung und Debug“, Modul-Informationen als Dialog und auch im Debug
    - Darstellungen: AdjustAction() stellt die Darstellung passend zur Aktion um, negative Werte in roter Schrift (nicht bei dBm), Wertanzeige mit Abstufung der Einheit, als Dauer bzw. als Datenrate
    - Prüfung von Werten gegen die Profil-Definition auch ohne angelegtes Variablenprofil
    - bestehende Instanzen behalten beim Update die Variablenprofile (über `Migrate()`)

- 2.15 @ 15.12.2026 15:34
  - Neu (Geräte-Modul): Darstellungen statt Variablenprofilen (Einstellung „Darstellungen statt Variablenprofilen verwenden“, ab Symcon 9.0; Voreinstellung bei neu angelegten Instanzen: Darstellungen); dann werden keine Variablenprofile angelegt und das Profil der Instanz (Programme) nicht gepflegt
  - Neu: bei Darstellungen im Experten-Bereich „Nicht mehr benutzte Variablenprofile löschen“ (mit Rückfrage) statt „Variablenprofile erneut einrichten“
  - Änderung: Splitter und Konfigurator legen keine Variablenprofile mehr an
  - interne Änderungen
    - Variablenprofile als Definition (`ModuleVarProfile()`, `ModuleVarProfileNames()`); Programme des Geräts im Attribut, Prüfung von Status und Programm ohne angelegtes Profil
  - update submodule CommonStubs
    - Darstellungen statt Variablenprofilen (`CommonMaintainVariable()`, Zuordnung der Standardprofile, Farben als Hintergrund u. a.)
    - Schaltfläche „Variablenprofile erneut einrichten“ bzw. „nicht mehr benutzte löschen“ (`DeleteVarProfiles()`)
    - `ApiCallCollect()`: wechselnde Zahlen im Fehlertext von curl vereinheitlicht

- 2.14.1 @ 07.12.2026 11:20
  - Fix: keine Zugangsdaten mehr in Log-Meldungen und im Debug bei Fehlern der Miele-API
  - interne Änderungen
    - GitHub-Action (Style-Check) entfernt

- 2.14 @ 03.12.2026 11:58
  - Fix: SSE-IO wurde auch ohne gültigen Token aktiviert (fehlerhafte Prüfung)
  - Fix: Status "nicht angemeldet" wurde bei fehlender Anmeldung über IP-Symcon Connect nicht gesetzt
  - Fix: geht der SSE-IO auf Fehler (meist abgelaufener Token), reagiert der Splitter nun sofort (Token erneuern bzw. IO neu aufsetzen); bisher erst, wenn der IO wieder aktiv war
  - Fix: nach fehlgeschlagener Token-Erneuerung wurde ggfs. in sehr kurzen Abständen wiederholt; nun erneuter Versuch nach 5 Minuten
  - Fix: beim Systemstart wurden Timer bzw. OAuth-Registrierung auch bei deaktivierter oder fehlerhaft konfigurierter Instanz gestartet
  - Fix: Status "nicht angemeldet", wenn bei der Anmeldung über IP-Symcon Connect kein Token geliefert wurde
  - Fix: schlug die Abfrage der verfügbaren Aktionen fehl, waren die Aktionen bis zum nächsten Abruf gesperrt
  - Fix: fehlerhafte/unvollständige Ereignisse und API-Antworten werden abgefangen
  - Fix: README: Mindestversion IP-Symcon 6.2 (wie library.json), fehlende Funktionen und Einstellungen ergänzt
  - Neu: Splitter: Anzeige der Modul-Aktivitäten (Token-Erneuerung, jeder Statuswechsel des IO und die Reaktion darauf)
  - Änderung: die Sprache der Ereignisse (Event-API) richtet sich nach der Spracheinstellung des Splitters (bisher fest Deutsch)
  - Änderung: Zugangsdaten und Token werden in der Debug-Ausgabe maskiert; im Panel "Information" können sie befristet sichtbar gemacht werden
  - Änderung: Client-Secret wird im Konfigurationsformular verdeckt eingegeben
  - Änderung: beim Löschen der Splitter-Instanz wird die OAuth-Registrierung entfernt
  - Änderung: Versions-Historie aus dem README in CHANGELOG.md verschoben
  - interne Änderungen
  - update submodule CommonStubs
    - MaskSecrets() und unmaskierte Debug-Ausgabe, CleanupOAuth()/UnregisterOAuth(), Fix GetArrayElem()

- 2.13 @ 19.05.2026 09:59
  - Fix: Variablenprofil "MieleAtHome.Status" ergänzt

- 2.12 @ 11.05.2026 15:02
  - Fix: Änderung von deprecated php code
  - update submodule CommonStubs

- 2.11.1 @ 02.04.2026 11:22
  - Anpassung: Bezeichnung der Programmphasen ergänzt und überarbeitet

- 2.11 @ 27.03.2026 14:34
  - Fix: Anpassung für IPS 9: Reihenfolge der Anlage von Parents hat sich geändert
  - update submodule CommonStubs

- 2.10.1 @ 20.03.2026 07:35
  - Änderung: Variablen "angenommener Wasserverbrauch" und "angenommener Energieverbrauch" gelöscht, da die Bedeutung der API-Werte unklar ist.
  - update submodule CommonStubs

- 2.10 @ 24.02.2026 11:19
  - Verbesserung: Option, um den SSE-Client zu deaktivieren; in dem Fall sollte das Intervall der aktiven Abrufe entsprechend verkürzt werden.
  - Erweiterung: Implementierung von Gerätetyp 17(Kaffeemaschine) und 18(Dunstabzugshaube)
  - Erweiterung: Implementierung des Abrufs der Füllstände/Zähler
  - update submodule CommonStubs

- 2.9 @ 18.11.2025 08:58
  - Fix: verbessertes Semaphore-Handling
  - Verbesserung: wenn der Splitter deaktiviert ist, löste die IO-Instanz (SSE-Client) bisher ein Token-Refresh aus; das wird nun unterbunden
  - Verbesserung: Ignorieren des HTTP-Error 500 mit der Message "GENERIC_TECHNICAL_ERROR"
  - Verbesserung: weitere zu ignorierende Ausprägung von HTTP-Error 400
  - update submodule CommonStubs

- 2.8 @ 28.07.2025 10:25
  - Fix: Variablenprofil "MieleAtHome.WorkProgress" korrigiert

- 2.7.2 @ 17.07.2025 11:03
  - Fix: Debug-Meldung bzgl. Token-Gültigkeit verbessert

- 2.7.1 @ 17.06.2025 11:56
  - Fix: selten auftretender Fehler (Undefined array key "mobileStart") korrigiert

- 2.7 @ 16.04.2025 19:49
  - Neu: Funktion "Programm starten" implementiert, es wird ein Instanz-spzifische Variablenprofil "MieleAtHome.Programs_<InstanzID>" angelegt und gefüllt (sobald das Gerät die Möglichkeit aktiviert)
  - Verbesserung zu 2.6.2: die Verzögerung zwischen den Versuchen kann ebenfalls konfiguriert werden

- 2.6.2 @ 23.03.2025 07:25
  - Verbesserung zu 2.6.1: der Timeout des Abrufs und die Anzahl der Versuche kann nun eingestellt werden.
    Achtung: Hinweis zu diesen Einstellungen im README.md beachten

- 2.6.1 @ 09.03.2025 10:58
  - Verbesserung: da es häufiger zu Timeouts auf Seite des Mieleservers kommt, wird nun ein aufgrund Nichterreichbarkeit des Servers fehlgeschlagener HTTP-Aufruf bis zu 2 mal wiederholt.
    In dem Zug wurde der Timeout der HTTP-Aufrufe auf 15s gesetzt, da, wenn es eine Antwort gibt, die normalerweise weniger als 5s dauert.

- 2.6 @ 16.02.2025 18:31
  - Verbesserung: mehr Debug in dem Abruf eines Token und mehrfache Versuche
  - Verbesserung: HTTP-Timeout von 30 auf 60 Sekunden erhöht

- 2.5 @ 03.01.2025 14:17
  - Fix: potentielles Problem im Konfigurator
  - Verbesserung: Erkennung der Inaktivität des Parent (SSE-IO) verbessert
  - interne Änderung
  - update submodule CommonStubs

- 2.4.2 @ 24.02.2024 13:16
  - Fix: weiteres Sempahore-Problem

- 2.4.1 @ 24.02.2024 08:56
  - Fix: Problem (mit einem Semaphore) bei der Anmeldung mit dem Entwicklerschlüssel
  - update submodule CommonStubs

- 2.4 @ 09.02.2024 11:00
  - Neu: Unterstützung von Induktionskochfeldern

- 2.3 @ 07.02.2024 17:26
  - Fix: auch bei der Anmeldung via IP-Symcon wird eine Angabe der Sprache benötigt
  - Fix: Absicherung von Zugriffen auf andere Instanzen in Konfiguratoren

- 2.2 @ 29.01.2024 10:37
  - Änderung: Medien-Objekte haben zur eindeutigen Identifizierung jetzt ebenfalls ein Ident
  - Neu: Schalter, um Daten zu API-Aufrufen zu sammeln
    Die API-Aufruf-Daten stehen nun in einem Medienobjekt zur Verfügung
  - update submodule CommonStubs

- 2.1 @ 10.12.2023 10:43
  - Neu: ab IPS-Version 7 ist im Konfigurator die Angabe einer Import-Kategorie integriert, daher entfällt die bisher vorhandene separate Einstellmöglichkeit

- 2.0.5 @ 22.11.2023 11:43
  - Fix: Variable "PowerSupply" bei Kühlschränken löschen

- 2.0.4 @ 20.11.2023 17:29
  - Neu: Unterstützung des Betriebsmodus (Normal, Sabbat, Party, Urlaub) von Kühl- und Gefrierschränken
    Achtung! Die API ist an dieser Stelle fehlerhaft und möglicherweise nicht voll funktionsfähig

- 2.0.3 @ 20.11.2023 10:53
  - Fix: README korrigiert
  - Verbesserung: wenn Superfrost/Schnellkühlen aktiv ist, darf die Zieltemperatur nicht geändert werden

- 2.0.2 @ 16.11.2023 18:29
  - Fix: Reihenfolgeproblem bei der Verarbeitung von Action-Events
  - Fix: Berechnung der Endzeit angepasst

- 2.0.1 @ 10.11.2023 11:37
  - Fix: Zugang via Entwicklerschlüssel geht wieder (zu Version 2.0)

- 2.0 @ 07.11.2023 10:50
  - Neu: Benutzung der Event-Schnittstelle von Miele (Server-Sent Events)
	Hierüber werden alle Änderungsmeldung der Geräte zeitnah empfangen ohne zyklischen Datenabruf!
    Ein aktiver Abruf ist nur noch unter bestimmten Umständen sinnvoll und kann daher auf ein langes Intervall gesetzt werden; dieses wird nun in Minuten angegeben.
    Diese Änderung erfordert, das die Miele@Home-I/O-Instanz nun als Splitter-Instanz geführt wird; das erfolgt beim Modul-Update automatisch.
  - update submodule CommonStubs

- 1.34 @ 15.10.2023 13:51
  - Neu: Ermittlung von Speicherbedarf und Laufzeit (aktuell und für 31 Tage) und Anzeige im Panel "Information"
  - Fix: die Statistik der ApiCalls wird nicht mehr nach uri sondern nur noch host+cmd differenziert
  - update submodule CommonStubs

- 1.33 @ 11.07.2023 11:42
  - Fix: Setzen von Kühl-/Tiefkühl-Temperatur
  - Neu: Unterstützung der Miele-API-Version 1.0.7 (05.07.2023)
    - Kerntemperatur (bei Öfen)
	- bislang nicht unterstützt (mangels Testmöglichkeit):
	  - Abzugshaube: Einschaltdauer sowie Farbe des Umgebungslichts

- 1.32 @ 05.07.2023 17:02
  - Vorbereitung auf IPS 7 / PHP 8.2
  - Neu: Schalter, um die Meldung eines inaktiven Gateway zu steuern
  - update submodule CommonStubs
    - Absicherung bei Zugriff auf Objekte und Inhalte

- 1.31 @ 27.04.2023 18:08
  - Neu: Auswertung von "Hinweis" (signalInfo)

- 1.30.2 @ 11.01.2023 14:35
  - Fix: Handling des Datencache abgesichert
  - update submodule CommonStubs

- 1.30.1 @ 21.12.2022 09:43
  - Verbesserung: Text zum Datencache verbessert und unter dem Konfigurator positioniert
  - update submodule CommonStubs

- 1.30 @ 18.12.2022 09:45
  - Neu: Typ 19(Kühlschrank) und 20 (Gefrierschrank) hinzugefügt
  - Neu: Möglichkeit, die Temperatur zu setzen für Kühl- und Gefrierschränke
  - Neu: Führen einer Statistik der API-Calls im IO-Modul, Anzeige als Popup im Experten-Bereich
  - Neu: Verwendung der Option 'discoveryInterval' im Konfigurator (ab 6.3) zur Reduzierung der API-Calls: nur noch ein Discovery/Tag
  - Neu: Daten-Cache für Daten im Konfigurator zur Reduzierung der API-Aufrufe, wird automatisch 1/Tag oder manuell aktualisiert
  - Fix: Variablenprofil "MieleAtHome.Status" korrigiert
  - update submodule CommonStubs

- 1.29.5 @ 12.10.2022 14:44
  - Korrektur zu 1.29.4

- 1.29.4 @ 12.10.2022 11:35
  - Ergänzung zu 1.29.3

- 1.29.3 @ 12.10.2022 10:08
  - Konfigurator betrachtet nun nur noch Geräte, die entweder noch nicht angelegt wurden oder mit dem gleichen I/O verbunden sind
  - update submodule CommonStubs

- 1.29.2 @ 07.10.2022 13:59
  - update submodule CommonStubs
    Fix: Update-Prüfung wieder funktionsfähig

- 1.29.1 @ 16.08.2022 10:10
  - update submodule CommonStubs
    Fix: in den Konfiguratoren war es nicht möglich, eine Instanz direkt unter dem Wurzelverzeichnis "IP-Symcon" zu erzeugen

- 1.29 @ 07.07.2022 11:50
  - Verbesserung: IPS-Status wird nur noch gesetzt, wenn er sich ändert
  - update submodule CommonStubs
    Fix: keine korrekte Registrierung für OAuth

- 1.28.3 @ 22.06.2022 10:33
  - Fix: Angabe der Kompatibilität auf 6.2 korrigiert

- 1.28.2 @ 29.05.2022 15:07
  - Fix: RegisterOAuth() war doppelt vorhanden

- 1.28.1 @ 28.05.2022 11:37
  - update submodule CommonStubs
    Fix: Ausgabe des nächsten Timer-Zeitpunkts

- 1.28 @ 28.05.2022 10:04
  - Konfigurator: nur bei unbekannten Geräten wird der der API.Call "ident" (Name, Seriennummer, ...) noch durchgeführt
    führt insgesamt zu ca. 50% weniger API-Calls
  - update submodule CommonStubs
  - einige Funktionen (GetFormElements, GetFormActions) waren fehlerhafterweise "protected" und nicht "private"
  - interne Funktionen sind nun entweder private oder nur noch via IPS_RequestAction() erreichbar

- 1.27.2 @ 17.05.2022 15:38
  - update submodule CommonStubs
    Fix: Absicherung gegen fehlende Objekte

- 1.27.1 @ 12.05.2022 18:54
  - update submodule CommonStubs
  - SetLocation() -> GetConfiguratorLocation()
  - weitere Absicherung ungültiger ID's

- 1.27 @ 01.05.2022 18:03
  - Anpassungen an IPS 6.2 (Prüfung auf ungültige ID's)
  - IPS-Version ist nun minimal 6.0
  - Anzeige der Referenzen der Instanz incl. Statusvariablen und Instanz-Timer
  - Implememtierung einer Update-Logik
  - diverse interne Änderungen

- 1.26 @ 14.07.2021 18:12
  - PHP_CS_FIXER_IGNORE_ENV=1 in github/workflows/style.yml eingefügt
  - API-Version 1.0.4 (ecoFeedback)
  - Typ 25(Wärmeschublade) und 45(Dampfgarer mit Mikrowelle) hinzugefügt

- 1.25 @ 20.09.2020 21:14
  - URL's haben kein '/' mehr am Ende

- 1.24 @ 05.09.2020 11:12
  - LICENSE.md hinzugefügt
  - Nutzung von HasActiveParent(): Anzeige im Konfigurationsformular sowie entsprechende Absicherung von SendDataToParent()
  - interne Funktionen sind nun "private"
  - lokale Funktionen aus common.php in locale.php verlagert
  - define's durch statische Klassen-Variablen ersetzt

- 1.23 @ 08.04.2020 16:45
  - define's durch statische Klassen-Variablen ersetzt
  - Fix in MielelAtHomeDevice: 'Geräte-Typ-ID' wird nun als NumberSpinner angeboten

- 1.22 @ 06.03.2020 20:14
  - Wechsel des Verbindungstyp wird nun automatisch erkannt
  - Verwendung des OAuth-AccessToken korrigiert
  - OAuth allgemein weiter abgesichert

- 1.21 @ 10.02.2020 10:03
  - Umsetzung der letzten Änderungen der Miele-API:
    - PowerOn/PowerOff
	- Auswertung des neuen API-GET-Aufrufs "actions" um setzen zu können, welchen Aktionen zu diesem Zeitpunkt möglich sind

- 1.20 @ 06.01.2020 11:17
  - Nutzung von RegisterReference() für im Modul genutze Objekte (Scripte, Kategorien etc)

- 1.19 @ 01.01.2020 18:52
  - Anpassungen an IPS 5.3
    - Formular-Elemente: 'label' in 'caption' geändert
  - Schreibfehler korrigiert

- 1.18 @ 13.10.2019 13:18
  - Anpassungen an IPS 5.2
    - IPS_SetVariableProfileValues(), IPS_SetVariableProfileDigits() nur bei INTEGER, FLOAT
    - Dokumentation-URL in module.json
  - Umstellung auf strict_types=1
  - Umstellung von StyleCI auf php-cs-fixer

- 1.17 @ 09.08.2019 14:32
  - Schreibfehler korrigiert

- 1.16 @ 02.08.2019 08:41
  - Übernahme von Programmbezeichnung
  - Korrektur von Drehzahl

- 1.15 @ 30.07.2019 18:46
  - Anlage ohne gesetzte Import-Kategorie erfolgt in der Kategorie IP-Symcon/IP-Symcon

- 1.14 @ 29.07.2019 12:17
  - Absturz beim Aufruf des Konfigurators bei nicht eingerichteter IO-Instanz

- 1.13 @ 25.07.2019 09:22
  - Kompatibilität zu 5.2 (CC_GetUrl())
  - Absicherung bei fehlerhafter _ImportCategoryID_

- 1.12 @ 12.07.2019 14:47
  - OAuth hinzugefügt (Dank an Fonzo)
    Wichtiger Hinweis für ein Update: in der IO-Instanz den Verbindungstyp auf _Developer Key_ setzen!
  - Konfigurator als Konfigurationsformular
  - Modul-Prefixe auf _MieleAtHome_ vereinheitlicht

- 1.11 @ 23.04.2019 17:59
  - weitere Text für Phase bei Backofen/Dampfgarer
  - Tabellenausrichtung in README.md
  - Konfigurator um Sicherheitsabfrage erweitert

- 1.10 @ 29.03.2019 16:19
  - SetValue() abgesichert

- 1.9 @ 21.03.2019 17:04
  - Schalter, um eine Instanz (temporär) zu deaktivieren
  - Konfigurations-Element IntervalBox -> NumberSpinner
  - Dampfgarer/Backofen-Kombination hinzugefügt, diverse WARNING auf NOTIFY verringert

- 1.8 @ 23.01.2019 18:18
  - curl_errno() abfragen
  - Trockner: Trockenstufe 7 ('Glätten') hinzugefügt (fehlt in der API-Doku), Übersetzung angepasst

- 1.7 @ 12.01.2019 12:56
  - geänderte Login-Methode implementiert
    Achtung: die _VG-Auswahl_ muss im IO-Modul neu gesetzt werden

- 1.6 @ 10.01.2019 22:40
  - Länderauswahl ergänzt um Östereich

- 1.5 @ 30.12.2018 16:57
  - die Aktionen (HTTP-PUT-Aufrufe) stehen nun als Variablen mit Standard-Aktionen zur Verfügung
  - der _Status_ ist nun kein String mehr sondern ein Integer mit entsprechendem Variablenprofil

- 1.4 @ 28.12.2018 15:33
  - Anpassung an aktuelle API-Dokumentation
  - Ergänzung um die neuen HTTP-PUT-Aufrufe

- 1.3 @ 22.12.2018 12:25
  - Fehler in der http-Kommunikation nun nicht mehr mit _echo_ (also als **ERROR**) sondern mit _LogMessage_ als **NOTIFY** ausgegeben
  - Fix in einer DebugMessage

- 1.2 @ 21.12.2018 13:10
  - Standard-Konstanten verwenden

- 1.1 @ 27.11.2018 17:03
  - optional die Statuscodes selbst übersetzen

- 1.0 @ 04.11.2018 10:49
  - Initiale Version
