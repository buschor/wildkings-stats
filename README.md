# wildkings-stats
Wild Kings Poker Statistics

PHP (ab 7.4, mit `mysqli` und `mbstring`) und MySQL/MariaDB. Kein Build, keine externen Abhängigkeiten.

## Installation / Update

1. **Datenbank sichern.**
2. `sql/migration.sql` einmalig ausführen, z.B. in phpMyAdmin.
3. `inc/config.inc.php.templ` nach `inc/config.inc.php` kopieren und ausfüllen
   (eine bestehende `config.inc.php` bleibt gültig).
4. Dateien hochladen und alte Dateien auf dem Server löschen, insbesondere `phpinfo.php`,
   `style.css`, `graph.png` sowie in `inc/`: `class_*.php`, `upd_*.php`, `graph.php`, `*.js`.
5. HTTPS aktivieren und HTTP darauf umleiten.

Passwörter werden beim ersten Login automatisch vom Klartext in einen Hash umgewandelt.

## Aufbau

| Pfad | Inhalt |
|---|---|
| `index.php` | Login |
| `main.php` | Alle Seiten (`?site=…`) |
| `graph.php` | Statistik-Grafik als SVG-Datei |
| `inc/` | Basis, Login, Abfragen (`stats.php`), SVG (`chart.php`), Seiten (`pages/`) |
| `assets/` | CSS, JavaScript, Emblem |
| `sql/` | Datenbank-Migration |

## Lokal ausprobieren

Mit Docker, inklusive Beispieldaten. Die Umgebung verwendet `dev/config.inc.php`; eine eigene
`inc/config.inc.php` muss vorhanden sein, bleibt aber unberührt. Den Ordner `dev/` nicht auf den Server hochladen.

    docker compose -f dev/compose.yml up -d --build

Danach http://localhost:8080 öffnen: `admin` / `Geheim1` (Administrator) oder `Ace20` / `pass20` (Mitspieler).
Beenden und Testdaten löschen: `docker compose -f dev/compose.yml down -v`
