# Checks5 Module - Changelog

## Version 1.0.4 (14.11.2025)

### ✨ Neue Features
- **Admin-Protokollverwaltung**: Neue Admin-Seite zum Verwalten aller Protokolle
- **Erweiterte Löschrechte**: Administratoren können ALLE Protokolle löschen (auch validierte/gesperrte)
- **Protokoll-Statistiken**: Übersicht über Draft/Validated/Locked Protokolle
- **Warnsymbole**: Visuelle Warnung beim Löschen von validierten/gesperrten Protokollen

### 🔧 Technische Änderungen
- **admin/protocol_admin.php**: Neue Admin-Seite mit erweitertem Löschrecht
- **lib/checks5.lib.php**: Admin-Tab "Protocols" hinzugefügt
- **Sicherheit**: Nur Admins haben Zugriff auf die erweiterten Löschfunktionen

### 📋 Verwendung
1. Als Admin einloggen
2. Module Setup → Checks5 → Tab "Protocols"
3. Alle Protokolle werden angezeigt mit Filterfunktionen
4. Löschen-Button ist für ALLE Protokolle verfügbar (mit Bestätigung)
5. Warnsymbol ⚠️ bei validierten/gesperrten Protokollen

### 🐛 Bugfixes
- **Delete-Funktion**: Funktioniert jetzt korrekt (springt nicht mehr in Edit-Modus)
- **Bestätigungsdialog**: Wird korrekt vor dem Löschen angezeigt
- **Cascade-Delete**: Protokoll-Antworten werden vor dem Protokoll gelöscht

---

## Version 1.0.3 (14.11.2025)

### ✨ Neue Features
- **Projekt-Tab "Protokolle"**: In jedem Projekt gibt es jetzt einen eigenen Tab, der alle Protokolle zum Projekt zeigt
- **Abschlussbericht-Generator**: Mehrere Protokolle können zu einem kombinierten PDF-Bericht zusammengefasst werden
- **Drag & Drop Sortierung**: Ausgewählte Protokolle können per Drag & Drop in die gewünschte Reihenfolge gebracht werden
- **Kombinierter PDF-Report**: Alle ausgewählten Protokolle werden in einem Dokument mit:
  - Titelseite mit Projekt-Informationen
  - Inhaltsverzeichnis
  - Alle Protokolle in der gewählten Reihenfolge
  - Zusammenfassung am Ende

### 🔧 Technische Änderungen
- **modChecks5.class.php**: `$this->tabs` Array für Projekt-Tab-Integration hinzugefügt
- **project_protocols.php**: jQuery UI Sortable für Drag & Drop Sortierung
- **protocol_combined_report.php**: Neue Datei für kombinierte PDF-Generierung mit TCPDF
- **Übersetzungen**: Neue Sprachkeys für Combined Report Features

### 📋 Verwendung
1. In einem Projekt den Tab "Protokolle" öffnen
2. Mehrere Protokolle per Checkbox auswählen
3. Per Drag & Drop die gewünschte Reihenfolge festlegen
4. "Abschlussbericht erstellen" klicken
5. PDF wird mit allen Protokollen in der sortierten Reihenfolge generiert

---

## Version 1.0.2 (14.11.2025)

### ✨ Features
- **Templates sind jetzt standalone**: Templates können ohne Produkt/Projekt-Verknüpfung erstellt werden
- **Freie Template-Auswahl bei Protokollen**: Bei der Protokoll-Erstellung werden ALLE aktiven Templates angezeigt
- **Optionale Projekt-Referenz**: Protokolle können optional einem Projekt zugeordnet werden (nur zur Organisation)

### 🔄 Änderungen
- **template_card.php**: Produkt/Projekt-Feld aus CREATE, EDIT und CLONE Formularen entfernt
- **template_card.php**: `fk_project` wird nicht mehr gesetzt bei Template-Erstellung/-Bearbeitung
- **protocol_card.php**: Manuelle Template-Auswahl statt Auto-Selektion basierend auf Projekt
- **protocol_card.php**: Projekt-Feld ist jetzt optional (nur zur organisatorischen Zuordnung)

### 💡 Hintergrund
Die ursprüngliche Logik verlangte, dass jedes Template einem Projekt zugeordnet sein musste. Das schränkte die Flexibilität ein, da Templates nicht wiederverwendet werden konnten. Jetzt sind Templates eigenständige Entitäten, die überall verwendet werden können.

### 🗃️ Datenbank-Hinweis
Das Feld `llx_checks5_template.fk_project` existiert weiterhin in der Datenbank (für bereits existierende Templates), wird aber bei neuen Templates nicht mehr gesetzt.

---

## Version 1.0.1 (14.11.2025)

### 🐛 Bugfixes
- **template_list.php**: Korrektur falscher Tabellennamen (`llx_checks5_template_product` → `llx_checks5_template_project`)
- **template_list.php**: SQL JOINs korrigiert (`llx_product` → `llx_projet`)
- **protocol_list.php**: Class "Product" → "Project" korrigiert (Error 500 behoben)
- **protocol_list.php**: Produkt-Selektor durch Projekt-Selektor ersetzt
- **checkpoint_card.php**: Redirect nach Speichern hinzugefügt (leere Seite behoben)
- **checkpoint_card.php**: Besseres User-Feedback mit setEventMessages

### 🔧 Technische Änderungen
- Alle verbleibenden Product-Referenzen durch Project-Referenzen ersetzt
- SQL-Queries vollständig auf Projekt-Tabellen umgestellt
- Formulare nutzen jetzt `select_projects()` statt `select_produits()`
- Pre-commit Git-Hook validiert PHP-Syntax automatisch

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

