# Checks5 Module für Dolibarr

Ein umfassendes Qualitätskontroll-Modul für Dolibarr ERP-System mit **Projekt-Verknüpfung**.

## 🔄 Unterschied zu Checks3

**Checks5** ist eine Variante des Checks3-Moduls mit einem wichtigen Unterschied:

- **Checks3**: Verknüpfung mit **Produkten** (`llx_product`)
- **Checks5**: Verknüpfung mit **Projekten** (`llx_projet`)

Alle anderen Funktionen (Kategorien, Checkpoints, Templates, Protokolle, PDF-Export) bleiben identisch.

## Features

- **Kategorien-Management**: Organisieren Sie Ihre Prüfpunkte in Kategorien
- **Checkpoint-Verwaltung**: Erstellen Sie verschiedene Prüfpunkte mit unterschiedlichen Antworttypen
- **Template-System**: Erstellen Sie wiederverwendbare Prüfvorlagen für Projekte
- **Protokoll-Erstellung**: Führen Sie Qualitätskontrollen für Projekte durch
- **PDF-Export**: Professionelle PDF-Berichte mit Projekt-Informationen
- **Bearbeitungsschutz**: Validierte Protokolle sind schreibgeschützt
- **Projektzuordnung**: Verknüpfung mit Dolibarr-Projekten

## Installation

### 1. Modul hochladen
- Laden Sie das Modul in das Verzeichnis `/htdocs/custom/` Ihrer Dolibarr-Installation
- Der Pfad sollte sein: `/htdocs/custom/checks5/`

### 2. Datenbankrechte prüfen
- Stellen Sie sicher, dass der Dolibarr-Datenbankbenutzer CREATE/ALTER-Rechte hat

### 3. Modul aktivieren
- Gehen Sie zu: **Startseite → Setup → Module/Anwendungen**
- Suchen Sie nach "Checks5" oder "Quality Control"
- Klicken Sie auf "Aktivieren"

### 4. Datenbank-Setup
Das Modul erstellt automatisch die benötigten Tabellen:
- `llx_checks5_category`
- `llx_checks5_checkpoint`
- `llx_checks5_checkpoint_answer`
- `llx_checks5_template`
- `llx_checks5_template_checkpoint`
- `llx_checks5_template_project`
- `llx_checks5_protocol`
- `llx_checks5_protocol_answer`
- `llx_checks5_protocol_files`

### 5. Berechtigungen konfigurieren
- Gehen Sie zu: **Startseite → Setup → Benutzer & Gruppen**
- Vergeben Sie die entsprechenden Rechte für das "Checks5"-Modul

## Verwendung

### 1. Grundkonfiguration
1. **Kategorien erstellen**: Organisieren Sie Ihre Prüfpunkte
2. **Checkpoints definieren**: Erstellen Sie spezifische Prüfschritte
3. **Templates erstellen**: Kombinieren Sie Checkpoints zu Vorlagen
4. **Template mit Projekt verknüpfen**: Ordnen Sie Templates Projekten zu

### 2. Qualitätskontrolle durchführen
1. **Protokoll erstellen**: Wählen Sie Template und Projekt
2. **Prüfung durchführen**: Beantworten Sie alle Checkpoints
3. **Protokoll validieren**: Sperren für weitere Bearbeitung
4. **PDF exportieren**: Erstellen Sie professionelle Berichte

## Systemanforderungen

- **Dolibarr**: Version 16.0 oder höher (getestet mit 21.0.0)
- **PHP**: Version 7.4 oder höher
- **MySQL**: Version 5.7 oder höher
- **Browser**: Chrome, Firefox, Safari, Edge

## Unterstützte Antworttypen

- **Boolean** (Ja/Nein)
- **Text** (Freitext)
- **Multiple Choice** (Auswahlliste)
- **Number** (Zahlenwert)
- **Date** (Datum)
- **File Upload** (Dateianhang)

## Technische Details

- **Modulnummer**: 8000026
- **Familie**: Projects
- **Abhängigkeiten**: modProjet (Projekt-Modul)
- **Version**: 1.0.0

## Support und Entwicklung

- **Autor**: Kim Wittkowski
- **Email**: kim@wittkowski-it.de
- **Website**: https://wittkowski-it.de

## Lizenz

GNU General Public License v3.0 or later
