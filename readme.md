<p align="center">
  <img src="./src/assets/icon/favicon.svg" alt="Happy Scharade Logo" width="140">
</p>

# 🎭 Happy Scharade

Willkommen bei **Happy Scharade** – einer mobilen WebApp für das klassische Gesellschafts- und Theaterspiel Scharade, optimiert für schnelle Runden am Handy und gemeinsame Spielabende. <br>
🔗 [Zur Live-WebApp](https://scharade.happyscharade.ch)

---

## 📋 Inhaltsverzeichnis

- [🎯 Ziel der WebApp](#-ziel-der-webapp)
- [✨ Features](#-features)
- [🧰 Verwendete Tools](#-verwendete-tools)
- [🚀 Hosting & Lokaler Start](#-hosting--lokaler-start)
- [📄 Lizenz](#-lizenz)

---

## 🎯 Ziel der WebApp

**Happy Scharade** Spieler können direkt im Browser auf dem Smartphone oder Laptop eine Runde starten, aus 20 Themenkategorien wählen oder im Team gegeneinander antreten.

Gleichzeitig wächst die Datenbank mit der Community: Registrierte Nutzer können eigene Begriffe einreichen und ihre eigenen Einträge bleiben dabei verborgen für alle anderen.

---

## ✨ Features

### 🎮 Drei Spielmodi
- **Freies Spielen (Endlos)**: Entspanntes Raten
- **Zeitangriff (Countdown)**: Runden auf Zeit (30, 45, 60, 90 oder 120 Sekunden) inklusive Pause-Sichtschutz und optionalen Sound-Signalen.
- **Team Kampf (2 Teams · Stoppuhr)**: Zwei Teams mit Teamnamen tragen im Team Begriffe ein (gemeinsam auf einem Gerät oder per 6-stelligem Session-Code auf mehreren Handys) und lösen anschliessend die Wörter des gegnerischen Teams auf Zeit.
- **Pool**: Schreibe Begriffe auf, es werden nur diese angezeigt. 

### 📱 Bühne & Bedienung
- **Ablenkungsfreie Spielbühne**: Grosse, automatisch skalierende Typografie für lange deutsche Wörter und ergonomische Buttons in der unteren Daumenzone.
- **Fehltipp- & Spoiler-Schutz**: Kurze Sperrzeit beim Erscheinen neuer Begriffe, Inline-Bestätigung beim Überspringen und Verdecken des aktuellen Wortes bei Pause.
- **20 Kategorien & Schwierigkeitsfilter**: Von *Alltag & Haushalt* und *Tiere* bis *Anime & Manga* – inklusive gemeinsamer 1–3-Sterne-Schwierigkeitsbewertung.

### ✍️ Begriffe, Konten & Schweizer Rechtschreibung
- **Vertrauliche Begriffseinreichung**: Du siehst im Bereich *Begriffe eintragen* ausschliesslich deine eigenen Begriffe, während die Spiele auf den gesamten aktiven Pool zugreifen.
- **Lokale Schweizer Rechtschreibprüfung**: Neue Begriffe werden ohne externe API lokal gegen ein Schweizer Wörterbuch (`de-ch`) sowie die konsequente `ss`-Regel (kein `ß`) geprüft; Admins können Hinweise direkt im Profil prüfen.
- **Sichere Kontoverwaltung**: Registrierung mit AGB-Bestätigung, Wortfilter gegen Duplikate und unangemessene Begriffe, Feedback-Formular mit Bild-/Video-Upload sowie Kontolöschung wahlweise mit Löschen oder Anonymisieren eigener Begriffe.

---

## 🧰 Verwendete Tools

- **Frontend & Design**: React 19, TypeScript, Vite, Tailwind CSS, Motion, Lucide Icons & selbstgehostete Variable Fonts (*Lexend*, *Plus Jakarta Sans*, *JetBrains Mono*)
- **Live-Webhosting**: PHP 8 (PDO) + MariaDB + lokales Schweizer Wörterbuch (`de-ch`) ohne Abhängigkeit von externen KI- oder Sprach-APIs
- **Lokale Entwicklung & Tests**: Node.js, Express, SQLite (`better-sqlite3`), `nspell` & Vitest

---

## 🚀 Hosting & Lokaler Start

### Live auf eigenem Webhost (PHP + MariaDB)
1. **Paket exportieren**: In der lokalen Vorschau im Tab *Export (VSC / Cursor)* das fertige **Website-Upload-Paket (PHP + MariaDB)** herunterladen.
2. **MariaDB einrichten**: Die enthaltene Datei `database/schema_mariadb.sql` in phpMyAdmin importieren.
3. **Datenbank verbinden**: Deine `config.php` mit PDO-Verbindung (`$pdo`) im Hauptverzeichnis oder unter `api/config.php` ablegen (Vorlage: `api/config.example.php`). Aus Sicherheitsgründen gehört `config.php` nicht ins Repository.
4. **Dateien hochladen & Admin festlegen**: Den Inhalt des Pakets (`index.html`, `css/`, `js/`, `assets/`, `api/`, `.htaccess`) per SFTP hochladen, die Website öffnen und beim ersten Klick auf **Login** das Admin-Konto anlegen.


> Weiterführende technische Informationen zu Datenbankstruktur, Endpunkten und Architektur findest du in [TECHNICAL.md](./TECHNICAL.md).

---

## 📄 Lizenz

**Copyright © HappyLight** · Entwickelt für **Happy Scharade** ([scharade.happyscharade.ch](https://scharade.happyscharade.ch)).
