# Checks5 Module - Changelog

## Version 1.0.9 (20.11.2025)

### 🐛 Bugfix - Combined Report Generation
- **KRITISCHER FIX**: Behebung des Problems beim Zusammenfügen von Protokollen zu einem Abschlussprotokoll
- **Problem 1**: Form-Tag wurde zu früh geschlossen - das Hidden Field `protocol-order-field` war außerhalb des Formulars und wurde nicht übermittelt
- **Problem 2**: Action-Parameter-Fehler - Button sendet `massaction=generate_report`, Code prüfte nur auf `action=generate_report`
- **Lösung**: 
  - Form-Tag verschoben, sodass alle relevanten Felder eingeschlossen sind
  - Action-Handler akzeptiert jetzt beide Parameter: `$action` und `$massaction`
- **Ergebnis**: Protokolle können jetzt wieder ausgewählt und zu einem kombinierten PDF-Bericht zusammengefügt werden

---

## Version 1.0.8 (20.11.2025)

### 🔧 Installation & Deployment Fix
- **Komplette SQL-Installation**: Neue `llx_checks5.sql` erstellt mit ALLEN Tabellen
- **Verbesserte Installation**: Automatische Fallback-Logik wenn `_load_tables()` fehlschlägt
- **Manuelle Installation**: `MANUAL_INSTALL.sql` für manuelle Tabellen-Erstellung
- **Robustheit**: Modul kann jetzt auf neuen Servern problemlos installiert werden
- **Tabellen-Check**: Verwendet `CREATE TABLE IF NOT EXISTS` für sichere Installation

### 📋 Vollständige Tabellen-Liste:
1. `llx_checks5_category` - Kategorien für Checkpoints
2. `llx_checks5_checkpoint` - Checkpoint-Definitionen
3. `llx_checks5_checkpoint_answer` - Vordefinierte Antwortoptionen
4. `llx_checks5_template` - Vorlagen für Checks
5. `llx_checks5_template_checkpoint` - Verknüpfung Template-Checkpoint
6. `llx_checks5_template_project` - Verknüpfung Template-Projekt
7. `llx_checks5_protocol` - Durchgeführte Protokolle
8. `llx_checks5_protocol_answer` - Protokoll-Antworten
9. `llx_checks5_protocol_files` - Hochgeladene Dateien

---

## Version 1.0.7 (15.11.2025)

### ✨ Neue Features
- **Protokoll-Anzahl Badge**: Tab "Protokolle" in der Projektansicht zeigt jetzt die Anzahl der Protokolle als Badge an
  - Beispiel: "Protokolle (5)" wenn 5 Protokolle vorhanden sind
  - Wird automatisch aktualisiert beim Öffnen der Projektseite
  - Verwendet Dolibarr-Standard Badge-Styling

### 🔧 Technische Änderungen
- Neue Methode `countProtocolsForProject()` in `Checks5Protocol` Klasse
- Erweiterte Tab-Deklaration in `modChecks5.class.php` mit Badge-Funktion
- Verwendet Dolibarr's `complete_head_from_modules()` Standard-Mechanismus

---

## Version 1.0.6 (aktuelle Entwicklung)

### 🚀 File-Upload Backend Implementation

#### Datei-Upload komplett implementiert:
- **Backend-Logik** für Datei-Verarbeitung hinzugefügt
- **Speicherort**: `DOL_DATA_ROOT/checks5/protocols/{protocol_ref}/`
- **Datenbank-Integration**: Tabelle `llx_checks5_protocol_files`
- **Validierung**: Max. 2MB, Dateinamen-Sanitierung, eindeutige Namen
- **Anzeige**: Download-Links und Dateiinfo (Größe, Datum)
- **Löschen**: Delete-Funktion für hochgeladene Dateien
- **Sicherheit**: Nur Draft-Protokolle können Dateien hochladen/löschen

#### Technische Details:
- Form mit `enctype="multipart/form-data"`
- Verwendung von `dol_move_uploaded_file()` und `dol_sanitizeFileName()`
- Eindeutige Dateinamen durch Timestamp-Prefix
- Automatisches Verzeichnis-Anlegen bei Bedarf
- Datei-Validierung: Größe, Typ, Fehlerbehandlung
- **Umfassendes Logging** für Debugging (Upload-Prozess, Fehler, DB-Operationen)
- **Detaillierte Fehlermeldungen** für alle PHP Upload-Errors

### 🔧 Admin-Bereich: Erweiterte Lösch-Funktionalität

#### Admin kann ALLE Protokolle löschen:
- **Unterschied zu User-Seite**: Admin kann auch finalisierte Protokolle löschen
- **User-Seite** (`protocol_card.php`): Nur Draft-Protokolle (Status = 0)
- **Admin-Seite** (`protocol_admin.php`): ALLE Status (Draft, Validated, Locked)

#### Erweiterte Lösch-Logik:
1. **Hochgeladene Dateien**: Löscht physische Dateien + DB-Einträge
2. **Checkpoint-Antworten**: Löscht alle Antworten des Protokolls
3. **Protokoll**: Löscht das Protokoll selbst
4. **Verzeichnis-Cleanup**: Entfernt leere Protokoll-Ordner

#### Sicherheit:
- ✅ Nur für Admins verfügbar (`$user->admin`)
- ✅ Transaktions-Sicherheit mit Rollback
- ✅ Warnung bei Löschen finalisierter Protokolle
- ✅ Detaillierte Erfolgsmeldungen

### 📁 Automatische Verzeichnis-Erstellung

#### Verzeichnisse werden bei Modul-Aktivierung automatisch angelegt:
- **`/var/lib/dolibarr/documents/checks5/`** - Haupt-Verzeichnis
- **`/var/lib/dolibarr/documents/checks5/protocols/`** - Upload-Container
- **Berechtigungen**: Automatisch 0755 (rwxr-xr-x)
- **Owner**: www-data:www-data (Webserver)

#### Vorteile:
- ✅ Keine manuelle Konfiguration bei Installation nötig
- ✅ Funktioniert bei Neuinstallationen automatisch
- ✅ Verwendet Dolibarr-Standard-Funktionen (`dol_mkdir()`)
- ✅ Kompatibel mit Multi-Company (Entity-Trennung)

#### Dokumentation:
- **README_FILE_STRUCTURE.md** erstellt
- Vollständige Dokumentation der Verzeichnisstruktur
- Troubleshooting-Guide
- Backup/Restore Hinweise

### 📊 Combined Report: Datei-Integration

#### Projekt-Protokoll-Übersicht erweitert:
- **Neue Spalte "Attached Files"** zeigt alle hochgeladenen Dateien
- **Badge mit Datei-Anzahl** für schnellen Überblick
- **Checkboxen für Dateien**: Auswahl welche Dateien in Combined Report
- **Nur Bilder und PDFs** auswählbar (andere Formate nur Info)
- **Download-Links** für jede Datei
- **Dateigrößen-Anzeige** formatiert

#### Datei-Typen im Report:
- **Bilder** (jpg, png, gif, bmp): Werden direkt eingebettet
  - Automatische Skalierung (max 170mm breit, 200mm hoch)
  - Seitenumbruch bei Bedarf
  - Hohe Auflösung (300 DPI)
- **PDFs**: Vollständig eingebettet als ANNEX
  - ✅ TCPDI-Integration (TCPDF + PDF Import)
  - ✅ Alle Seiten werden importiert
  - ✅ Originales PDF-Layout bleibt erhalten
  - ✅ Professionelle Annex-Struktur am Ende des Reports
  - Format: "Annex 1: filename.pdf (Protocol: PROT0001)"
- **Andere Formate**: Nur Anzeige, kein Embedding

#### Report-Struktur:
1. **Protokoll-Seiten**: Jedes Protokoll mit Checkpoints und Antworten
2. **Attached Files (pro Protokoll)**: Eingebettete Bilder
3. **Summary**: Übersicht aller Protokolle
4. **ANNEX**: Alle PDF-Dateien als separate Sektion
   - Liste der angehängten PDFs
   - Jedes PDF vollständig importiert
   - Footer: "Annex X: filename.pdf - Page Y/Z"

#### Report-Features:
- ✅ Abschnitt "Attached Files" für Bilder (nach jedem Protokoll)
- ✅ Bilder in Originalgröße (skaliert)
- ✅ **NEU: ANNEX-Bereich für PDFs am Ende**
- ✅ **NEU: Vollständiger PDF-Import (alle Seiten)**
- ✅ Mehrere Dateien pro Protokoll möglich
- ✅ Flexible Auswahl welche Dateien inkludiert werden
- ✅ Exception-Handling für fehlerhafte PDFs

---

## Version 1.0.5 (14.11.2025)

### ✨ Neue Checkpoint-Features

#### 1. **Mehrfachauswahl (Multi-Select)**
- Neues Feld `allow_multiple_selection` in Checkpoint-Konfiguration
- Wenn aktiviert: Benutzer können mehrere Optionen gleichzeitig auswählen
- Darstellung als Checkbox-Liste statt Dropdown
- Speicherung als komma-separierte Werte
- Im View-Modus werden alle ausgewählten Werte als Badges angezeigt

#### 2. **Datei-Upload pro Checkpoint**
- Neues Feld `allow_file_upload` ermöglicht Datei-Uploads
- Unterstützt Bilder, PDFs und Office-Dokumente
- Max. 2MB pro Datei
- Dateien werden pro Checkpoint gespeichert

#### 3. **Stopper-Funktion**
- Neues Feld `is_stopper` markiert kritische Checkpoints
- Visuell hervorgehoben mit ⚠️ Symbol und farbiger Zeile
- Stopper-Checkpoints erfordern besondere Aufmerksamkeit
- Badge-Anzeige: "⚠️ STOPPER"

#### 4. **Großes Textfeld (Textarea)**
- Neuer Feldtyp `field_type = 'textarea'`
- Ermöglicht umfangreiche Texteingaben (8 Zeilen x 60 Spalten)
- Ideal für detaillierte Kommentare, Beschreibungen oder Anmerkungen
- Im View-Modus mit Zeilenumbrüchen dargestellt

### 🔧 Technische Änderungen

#### Datenbank
- Neue Felder in `llx_checks5_checkpoint`:
  - `allow_multiple_selection` (tinyint) - Mehrfachauswahl erlauben
  - `allow_file_upload` (tinyint) - Datei-Upload erlauben
  - `is_stopper` (tinyint) - Als Stopper markieren
  - `field_type` (varchar 50) - Feldtyp (standard, textarea, multi_select, file_upload)

#### Geänderte Dateien
- **sql/llx_checks5_checkpoint.sql**: Schema um neue Felder erweitert
- **sql/llx_checks5_checkpoint_update_1.0.5.sql**: Update-Script für existierende Installationen
- **class/checkpoint.class.php**: 
  - Neue Properties hinzugefügt
  - `fields` Array erweitert
  - `create()` Methode angepasst
  - `fetchAll()` und `fetchAllByTemplate()` erweitert
- **checkpoint_card.php**:
  - CREATE-Formular um neue Felder erweitert
  - EDIT-Formular um neue Felder erweitert
  - VIEW-Ansicht zeigt neue Felder mit Badges
- **protocol_card.php**:
  - SQL-Query lädt neue Felder
  - Rendering-Logik für alle neuen Feldtypen
  - Stopper-Checkpoints werden farblich hervorgehoben
  - Multi-Select wird als Checkbox-Liste dargestellt
  - Textarea mit 8 Zeilen Höhe
  - File-Upload-Feld implementiert
  - Save-Logic behandelt Multi-Select-Arrays korrekt
- **langs/en_US/checks2.lang**: Neue Übersetzungen hinzugefügt

### 📋 Verwendung

#### Checkpoint mit Mehrfachauswahl erstellen:
1. Checkpoint erstellen mit Type = "Select"
2. Optionen eintragen (komma-separiert)
3. "Allow Multiple Selection" auf "Yes" setzen
4. Speichern

#### Checkpoint mit Datei-Upload:
1. Checkpoint erstellen
2. "Allow File Upload" auf "Yes" setzen
3. Bei Protokoll-Ausfüllung erscheint File-Upload-Feld

#### Stopper-Checkpoint:
1. Checkpoint erstellen
2. "Mark as Stopper" auf "Yes" setzen
3. Checkpoint wird mit ⚠️ Symbol und farbiger Zeile dargestellt

#### Großes Textfeld:
1. Checkpoint erstellen
2. "Field Type" auf "Large Text Area" setzen
3. Beim Ausfüllen erscheint 8-zeiliges Textarea

### ⚠️ Hinweise
- **File-Upload**: Aktuell nur Frontend-Integration, Backend-Speicherung folgt in v1.0.6
- **Datenbank-Update**: Für existierende Installationen SQL-Update-Script ausführen
- **Kompatibilität**: Abwärtskompatibel mit v1.0.4

---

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

