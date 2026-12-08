HAPPY SCHARADE — UPLOAD-ANLEITUNG (PHP + MARIADB + SFTP)
============================================================

Dieses Paket ist fertig kompiliert, nutzt relative Pfade (Root & Unterordner),
spricht api/index.php direkt per ?route=/api/... an (funktioniert auch ohne mod_rewrite)
und legt CSS/JS sauber im Hauptordner neben index.html ab:
  • css/           — Kompilierte Tailwind-Stylesheets
  • js/            — React-App (ohne Dummy-Login & ohne Entwickler-Tabs)
  • assets/image/  — Theatervorhang-Hintergrundbild
  • assets/logo/   — Vektor-Logo (SVG)
  • assets/fonts/  — Lokale Google Variable Fonts (Plus Jakarta Sans, Lexend, JetBrains Mono)
  • assets/icon/   — Favicon & Touch-Icon (SVG)
  • api/           — PHP-API & lokales Schweizer Wörterbuch (de-ch-words.txt)

SCHRITT 1 — MariaDB-Datenbank importieren (falls noch nicht geschehen)
  • Öffne phpMyAdmin und wähle deine MariaDB-Datenbank aus.
  • Importiere database/schema_mariadb.sql für alle Tabellen, Kategorien & Startbegriffe.

SCHRITT 2 — config.php behalten / absichern
  • Deine bestehende config.php (mit $pdo = new PDO(...)) wird sowohl im Hauptordner
    (config.php) als auch unter api/config.php direkt erkannt.
  • Das Export-ZIP enthält bewusst KEINE config.php (nur api/config.example.php),
    damit dein SFTP-Upload bestehende Zugangsdaten nicht überschreibt.
  • Eine Vorlage für .vscode/sftp.json mit passenden ignore-Regeln liegt als
    .vscode/sftp.json.example bei.

SCHRITT 3 — Inhalte vollständig per SFTP hochladen
  • Lade den INHALT dieses Ordners (.htaccess, index.html, css/, js/, assets/, api/, uploads/)
    per sftp.json in dein Zielverzeichnis (z. B. public_html/ oder /scharade/).
  • Achte darauf, dass besonders assets/fonts/ (.woff2) und .htaccess vollständig übertragen werden.

SCHRITT 4 — Admin-Konto festlegen
  • Öffne deine Website im Browser und klicke auf „Login“.
  • Beim allerersten Besuch erscheint automatisch das Formular „Erst-Einrichtung: Admin-Konto festlegen“.
  • Sobald du dein Admin-Konto erstellt hast, sperrt sich die Erst-Einrichtung dauerhaft.
