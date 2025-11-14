# Checks5 Module - Changelog

## Version 1.0.0 (14.11.2025)

### Initiale Version
Basierend auf Checks3 Module (v1.2.1) mit Anpassung für Projekt-Verknüpfung.

### ✨ Features
- **Kategorien-Management**: Organisieren Sie Prüfpunkte in Kategorien
- **Checkpoint-Verwaltung**: Erstellen und verwalten Sie verschiedene Prüfpunkte
- **Template-System**: Erstellen Sie wiederverwendbare Prüfvorlagen
- **Protokoll-Erstellung**: Führen Sie Qualitätskontrollen durch
- **PDF-Export**: Professionelle PDF-Berichte
- **Bearbeitungsschutz**: Validierte Protokolle sind schreibgeschützt
- **Projektzuordnung**: Verknüpfung mit Dolibarr-Projekten (statt Produkten)

### 🔄 Hauptunterschied zu Checks3
- **Checks5** ist mit **Projekten** verknüpft (`llx_projet`)
- **Checks3** ist mit **Produkten** verknüpft (`llx_product`)

### 📦 Database Tables
- `llx_checks5_category` - Kategorien für Checkpoints
- `llx_checks5_checkpoint` - Prüfpunkte
- `llx_checks5_checkpoint_answer` - Antworttypen für Checkpoints
- `llx_checks5_template` - Prüfvorlagen
- `llx_checks5_template_checkpoint` - Verknüpfung Template → Checkpoint
- `llx_checks5_template_project` - Verknüpfung Template → Projekt
- `llx_checks5_protocol` - Prüfprotokolle
- `llx_checks5_protocol_answer` - Protokoll-Antworten
- `llx_checks5_protocol_files` - Dateianhänge

### 🔧 Technische Details
- **Modulnummer**: 8000026
- **Familie**: Projects (statt Products)
- **Abhängigkeiten**: modProjet (statt modProduct)
- **Menüs**: Unter "Projekte" (statt "Produkte")
- **PHP Version**: >= 7.4
- **Dolibarr Version**: >= 16.0

### 📝 Entwicklung
- Basiert auf Checks3 v1.2.1
- Alle Produkt-Referenzen durch Projekt-Referenzen ersetzt
- SQL Foreign Keys zeigen auf `llx_projet` statt `llx_product`
- UI angepasst für Projekt-Auswahl statt Produkt-Auswahl

### 👤 Autor
- **Name**: Kim Wittkowski
- **Email**: kim@wittkowski-it.de
- **Copyright**: © 2025

### 📄 Lizenz
GNU General Public License v3.0 or later
