# Klassik Neo Forum

Eine schlanke Forensoftware im Stil klassischer vBulletin-Foren, im hellen Gibeon-Design (passend zu Gibeon OS: Aurora-Hintergrund, Akzent Indigo, Schrift Inter).
Geschrieben in reinem PHP 8 mit MySQL/MariaDB, ohne Framework und ohne Composer: hochladen, Installer aufrufen, fertig.

## Funktionen

**Forum**
- Kategorien, Foren und beliebig tiefe Unterforen, sichtbar für alle, nur Mitglieder oder nur das Team
- Themen und Antworten mit BBCode (fett, kursiv, Zitat, Code, Links, Bilder) und Werkzeugleiste
- Zitieren, Bearbeiten, angepinnte und geschlossene Themen, Seitenblätterung
- „Neue Beiträge“, Suche, Mitgliederliste, Profile, „Wer ist online?“
- Profilbilder (Avatare) für alle Mitglieder
- Private Nachrichten zwischen Mitgliedern (nur die beiden Beteiligten können sie lesen)
- Neuerungen-Bot: trägt die Neuerungen von Gibeon OS automatisch ins Forum „Ankündigungen“ ein

**Registrierung & Konten**
- Registrierung mit Sicherheitsfrage gegen Bots, optional E-Mail-Bestätigung und/oder Freischaltung durch das Team
- Anmeldung mit Benutzername oder E-Mail, Passwort-Hashing, CSRF-Schutz, Sperre nach zu vielen Fehlversuchen
- Konto-Einstellungen mit Passwortänderung und eigenem Benutzertitel (ab einstellbarer Beitragszahl)
- Schnittstelle für Spiele (`index.php?p=api`): registrieren, einloggen und auf einem Spielserver mitspielen, beschrieben in `app/controllers/api.php`

**Moderation & Ränge**
- Moderatoren pro Forum, Unterforen erben sie
- Rechte getrennt für Super-Moderatoren und Moderatoren (bearbeiten, löschen, verschieben, schließen/anpinnen, freischalten, sperren, IPs sehen, alle Foren)
- Ränge automatisch nach Beitragszahl (mit Sternen) oder manuell vergebene Team-Ränge
- Foren mit Vorab-Prüfung neuer Beiträge

**Admin-Kontrollzentrum (ACP)**
- Dashboard, Freischaltungen (Registrierungen und Beiträge)
- Kategorien & Foren anlegen, bearbeiten, sortieren, löschen
- Benutzerverwaltung mit Suche, Filtern und Sammelaktionen (freischalten, sperren)
- Moderatoren, Rechte und Ränge
- Einstellungen: Forenname, Registrierung, E-Mail-Bestätigung, Freischaltung, Namenslänge

## Voraussetzungen
- PHP 8.1 oder neuer mit `pdo_mysql` und `mbstring`
- MySQL 8 oder MariaDB 10.4+
- Apache (die mitgelieferten `.htaccess`-Dateien schützen `app/` und `install/`) oder ein anderer Webserver, bei dem du diese Ordner sperrst

## Installation
1. Leere Datenbank mit Benutzer anlegen (Zeichensatz `utf8mb4`).
2. Alle Dateien auf den Webspace laden.
3. `install.php` im Browser öffnen, Datenbankdaten und Admin-Konto eintragen.
4. **`install.php` danach löschen.**

Der Installer schreibt `config.php`. Falls er das nicht darf, zeigt er den Inhalt zum manuellen Anlegen an.

## Lokal ausprobieren
```bash
php -S localhost:8080
# dann http://localhost:8080/install.php öffnen
```

## Aufbau
```
index.php              Front-Controller (index.php?p=…)
install.php            Einmaliger Installer
app/bootstrap.php      Konfiguration, Session, Datenbank
app/auth.php           Anmeldung, Rechte, Ränge
app/bbcode.php         Sichere BBCode-Umwandlung
app/controllers/       forum.php, account.php, acp.php, api.php
app/views/             Vorlagen (Forum und ACP)
assets/css/style.css   Grundgestaltung mit CSS-Variablen
assets/js/app.js       Theme-Schalter, Editor, kleine Helfer
install/schema.sql     Datenbankschema und Grunddaten
```
