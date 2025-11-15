# Checks5 Module - File Structure

## Automatisch angelegte Verzeichnisse

Bei der **Aktivierung des Moduls** werden automatisch folgende Verzeichnisse angelegt:

```
/var/lib/dolibarr/documents/
└── checks5/
    └── protocols/
        ├── PROT0001/
        │   ├── [timestamp]_file1.pdf
        │   └── [timestamp]_image.jpg
        ├── PROT0002/
        │   └── [timestamp]_dokument.pdf
        └── ...
```

## Verzeichnis-Details

### `/var/lib/dolibarr/documents/checks5/`
- **Zweck**: Haupt-Verzeichnis für alle Checks5-Dateien
- **Erstellt**: Automatisch bei Modul-Aktivierung
- **Berechtigungen**: 0755 (rwxr-xr-x)
- **Owner**: www-data:www-data (Webserver)

### `/var/lib/dolibarr/documents/checks5/protocols/`
- **Zweck**: Container für alle Protokoll-Uploads
- **Erstellt**: Automatisch bei Modul-Aktivierung
- **Berechtigungen**: 0755 (rwxr-xr-x)
- **Owner**: www-data:www-data (Webserver)

### `/var/lib/dolibarr/documents/checks5/protocols/[PROTOCOL_REF]/`
- **Zweck**: Dateien pro Protokoll (z.B. PROT0001, PROT0002)
- **Erstellt**: Automatisch beim ersten Upload für dieses Protokoll
- **Inhalt**: Alle hochgeladenen Dateien für dieses Protokoll
- **Berechtigungen**: 0755 (rwxr-xr-x)

## Datei-Naming Convention

Hochgeladene Dateien werden mit folgendem Schema gespeichert:

```
[timestamp]_[sanitized_filename]
```

**Beispiel:**
- Original: `Prüfbericht 2025.pdf`
- Gespeichert: `1732468920_Prufbericht_2025.pdf`

**Vorteile:**
- ✅ Eindeutigkeit (kein Überschreiben)
- ✅ Chronologische Sortierung
- ✅ Keine Sonderzeichen-Probleme
- ✅ Original-Dateiname bleibt erkennbar

## Datenbank-Speicherung

Datei-Metadaten werden in der Tabelle `llx_checks5_protocol_files` gespeichert:

| Feld | Beschreibung |
|------|--------------|
| `fk_protocol` | Verknüpfung zum Protokoll |
| `fk_checkpoint` | Verknüpfung zum Checkpoint |
| `filename` | Original-Dateiname |
| `filesize` | Dateigröße in Bytes |
| `filepath` | Eindeutiger Dateiname (mit Timestamp) |
| `date_creation` | Upload-Zeitpunkt |
| `fk_user_creat` | User der hochgeladen hat |

## Installation/Update

### Bei Modul-Aktivierung:
1. Verzeichnisse werden automatisch angelegt
2. Berechtigungen werden gesetzt
3. Keine manuelle Konfiguration nötig

### Bei Neuinstallation:
Das Modul erstellt die Verzeichnisse bei jedem Aktivieren neu, falls sie nicht existieren.

### Bei Updates:
Bestehende Verzeichnisse und Dateien bleiben erhalten.

## Sicherheit

### Upload-Validierung:
- ✅ Max. 2MB pro Datei
- ✅ Dateinamen-Sanitierung (keine Sonderzeichen)
- ✅ Nur bei Draft-Protokollen möglich
- ✅ Entity-Trennung (Multi-Company-fähig)

### Berechtigungen:
- ✅ Verzeichnisse: 0755 (Owner: RWX, Group/Others: RX)
- ✅ Dateien: Wie vom Webserver erstellt
- ✅ Kein direkter Web-Zugriff (nur via document.php)

### Löschung:
- **User-Bereich**: Nur bei Draft-Protokollen
- **Admin-Bereich**: Alle Protokolle + zugehörige Dateien
- Physische Dateien + DB-Einträge werden synchron gelöscht

## Troubleshooting

### Verzeichnisse fehlen nach Installation:
```bash
# Manuell anlegen:
mkdir -p /var/lib/dolibarr/documents/checks5/protocols
chown -R www-data:www-data /var/lib/dolibarr/documents/checks5
chmod 0755 /var/lib/dolibarr/documents/checks5
chmod 0755 /var/lib/dolibarr/documents/checks5/protocols
```

### Berechtigungsfehler beim Upload:
```bash
# Webserver-User muss Schreibrechte haben:
chown -R www-data:www-data /var/lib/dolibarr/documents/checks5
```

### Uploads funktionieren nicht:
1. **PHP Upload-Limit prüfen**: `upload_max_filesize` in php.ini (min. 2MB)
2. **Post-Limit prüfen**: `post_max_size` in php.ini (min. 3MB)
3. **Verzeichnis-Berechtigungen prüfen**: siehe oben
4. **Dolibarr-Log prüfen**: `/var/log/dolibarr/dolibarr.log`

## Maintenance

### Speicherplatz-Überwachung:
```bash
# Größe aller Protocol-Uploads:
du -sh /var/lib/dolibarr/documents/checks5/protocols/

# Anzahl hochgeladener Dateien:
find /var/lib/dolibarr/documents/checks5/protocols/ -type f | wc -l
```

### Alte Dateien löschen:
Dateien werden nur gelöscht, wenn das zugehörige Protokoll gelöscht wird.
Manuelle Löschung nicht empfohlen (DB-Inkonsistenzen).

## Backup

**Wichtig**: Bei Backups folgende Verzeichnisse einschließen:
- `/var/lib/dolibarr/documents/checks5/`
- Datenbank-Tabellen: `llx_checks5_protocol_files`

**Restore**: Verzeichnisse + DB wiederherstellen für vollständige Funktionalität.
