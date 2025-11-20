# Checks5 Module - Installations-Anleitung

## 📦 Automatische Installation (Empfohlen)

1. **Modul auf Server kopieren:**
   ```bash
   # Gesamten checks5-Ordner nach /custom/ kopieren
   cp -r checks5 /pfad/zu/dolibarr/htdocs/custom/
   ```

2. **Berechtigungen setzen:**
   ```bash
   cd /pfad/zu/dolibarr/htdocs/custom/checks5
   chmod -R 755 .
   chown -R www-data:www-data .  # oder passender Webserver-User
   ```

3. **In Dolibarr aktivieren:**
   - Dolibarr öffnen → Home → Setup → Modules
   - Nach "Checks5" suchen
   - Auf "Activate" klicken
   - **Das Modul erstellt automatisch alle Tabellen!**

4. **Verzeichnisse werden automatisch erstellt:**
   - `DOL_DATA_ROOT/checks5/`
   - `DOL_DATA_ROOT/checks5/protocols/`

---

## 🔧 Manuelle Installation (Falls automatisch fehlschlägt)

### Schritt 1: Modul kopieren (wie oben)

### Schritt 2: SQL-Tabellen manuell erstellen

**Option A: Über phpMyAdmin/MySQL Workbench:**
1. Datei öffnen: `custom/checks5/sql/MANUAL_INSTALL.sql`
2. In phpMyAdmin → SQL-Tab → Inhalt einfügen → Ausführen

**Option B: Über MySQL CLI:**
```bash
mysql -u dolibarr_user -p dolibarr_database < /pfad/zu/dolibarr/htdocs/custom/checks5/sql/MANUAL_INSTALL.sql
```

**Option C: Über Dolibarr Database Extension (VS Code):**
```sql
-- In VS Code mit Database Extension verbinden
-- Dann MANUAL_INSTALL.sql öffnen und ausführen
```

### Schritt 3: Tabellen prüfen

```sql
-- Alle Checks5-Tabellen anzeigen
SHOW TABLES LIKE 'llx_checks5%';

-- Sollte 9 Tabellen zeigen:
-- llx_checks5_category
-- llx_checks5_checkpoint
-- llx_checks5_checkpoint_answer
-- llx_checks5_template
-- llx_checks5_template_checkpoint
-- llx_checks5_template_project
-- llx_checks5_protocol
-- llx_checks5_protocol_answer
-- llx_checks5_protocol_files
```

### Schritt 4: Verzeichnisse manuell erstellen (falls nötig)

```bash
# Ins Dolibarr Data-Verzeichnis wechseln
cd /var/www/dolibarr/documents  # oder wo DOL_DATA_ROOT ist

# Verzeichnisse erstellen
mkdir -p checks5/protocols

# Berechtigungen setzen
chmod 755 checks5
chmod 755 checks5/protocols
chown -R www-data:www-data checks5
```

### Schritt 5: Modul in Dolibarr aktivieren
- Home → Setup → Modules → Checks5 → Activate

---

## 🐛 Troubleshooting

### Problem: "Table doesn't exist" Fehler

**Lösung:**
1. Prüfe welche Tabellen fehlen:
   ```sql
   SHOW TABLES LIKE 'llx_checks5%';
   ```

2. Führe `MANUAL_INSTALL.sql` aus (siehe oben)

### Problem: Modul aktiviert aber keine Menüs sichtbar

**Ursache:** Berechtigungen fehlen

**Lösung:**
1. Als Admin einloggen
2. Home → Setup → Users/Groups → Deinen User auswählen
3. Tab "Permissions" → Checks5 → Alle Rechte aktivieren

### Problem: Dateien können nicht hochgeladen werden

**Ursache:** Verzeichnisse fehlen oder falsche Berechtigungen

**Lösung:**
```bash
# Ins Dolibarr Data-Verzeichnis
cd /pfad/zu/documents

# Verzeichnisse erstellen falls nicht vorhanden
mkdir -p checks5/protocols

# Berechtigungen setzen
chmod -R 755 checks5
chown -R www-data:www-data checks5

# In PHP Upload-Limit prüfen
php -i | grep upload_max_filesize
# Sollte mindestens 2M sein
```

### Problem: Modul lässt sich nicht aktivieren

**Ursache:** Dolibarr-Version zu alt oder Projekt-Modul fehlt

**Lösung:**
1. Prüfe Dolibarr-Version (mind. 16.0 erforderlich):
   ```
   Home → About
   ```

2. Prüfe ob Projekt-Modul aktiv ist:
   ```
   Home → Setup → Modules → Projects/Tasks
   ```

---

## ✅ Installation erfolgreich testen

1. **Menüs prüfen:**
   - Projekt-Menü → Checks5
   - Sollte Untermenüs zeigen: Categories, Checkpoints, Templates, Protocols

2. **Kategorie erstellen:**
   - Checks5 → Categories → New
   - Label eingeben → Save
   - Sollte ohne Fehler speichern

3. **Datenbank-Check:**
   ```sql
   -- Zähle Datensätze in allen Tabellen
   SELECT 'categories' as type, COUNT(*) as count FROM llx_checks5_category
   UNION ALL
   SELECT 'checkpoints', COUNT(*) FROM llx_checks5_checkpoint
   UNION ALL
   SELECT 'templates', COUNT(*) FROM llx_checks5_template
   UNION ALL
   SELECT 'protocols', COUNT(*) FROM llx_checks5_protocol;
   ```

---

## 🔄 Neuinstallation (Tabellen löschen und neu anlegen)

**ACHTUNG: Löscht ALLE Daten!**

```sql
-- Foreign Keys temporär deaktivieren
SET FOREIGN_KEY_CHECKS = 0;

-- Alle Tabellen löschen
DROP TABLE IF EXISTS llx_checks5_protocol_files;
DROP TABLE IF EXISTS llx_checks5_protocol_answer;
DROP TABLE IF EXISTS llx_checks5_protocol;
DROP TABLE IF EXISTS llx_checks5_template_project;
DROP TABLE IF EXISTS llx_checks5_template_checkpoint;
DROP TABLE IF EXISTS llx_checks5_template;
DROP TABLE IF EXISTS llx_checks5_checkpoint_answer;
DROP TABLE IF EXISTS llx_checks5_checkpoint;
DROP TABLE IF EXISTS llx_checks5_category;

-- Foreign Keys wieder aktivieren
SET FOREIGN_KEY_CHECKS = 1;

-- Dann MANUAL_INSTALL.sql ausführen
```

---

## 📞 Support

Bei Problemen:
1. Prüfe `dolibarr.log` im `documents/` Verzeichnis
2. Aktiviere Debug-Mode in Dolibarr: `conf.php` → `$dolibarr_main_prod = 0;`
3. Kontakt: kim@wittkowski-it.de
