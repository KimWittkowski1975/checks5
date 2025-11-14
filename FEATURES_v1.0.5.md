# Checks5 Module - Neue Features v1.0.5

## 📋 Übersicht der neuen Checkpoint-Funktionen

Mit Version 1.0.5 wurden vier wichtige Erweiterungen für Checkpoints implementiert:

---

## 1. ✅ Mehrfachauswahl (Multi-Select)

### Beschreibung
Ermöglicht die Auswahl mehrerer Optionen aus einer vordefinierten Liste.

### Konfiguration
1. Checkpoint mit Type = "Select" erstellen
2. Optionen eintragen (komma-separiert, z.B. "Option1,Option2,Option3")
3. **"Allow Multiple Selection"** auf **"Yes"** setzen
4. Checkpoint speichern

### Verwendung beim Ausfüllen
- Statt Dropdown erscheint eine Checkbox-Liste
- Mehrere Optionen können gleichzeitig ausgewählt werden
- Speicherung erfolgt komma-separiert
- Im View-Modus werden alle Auswahlen als Badges angezeigt

### Beispiel-Anwendung
- Qualitätsmängel: "Kratzer,Dellen,Verschmutzung,Verfärbung"
- Durchgeführte Tests: "Drucktest,Dichtheitsprüfung,Funktionstest,Sichtprüfung"
- Verwendete Materialien: "Stahl,Aluminium,Kunststoff,Gummi"

---

## 2. 📎 Datei-Upload pro Checkpoint

### Beschreibung
Ermöglicht das Hochladen von Dateien (Fotos, PDFs, Dokumente) direkt bei einem Checkpoint.

### Konfiguration
1. Checkpoint erstellen (beliebiger Type)
2. **"Allow File Upload"** auf **"Yes"** setzen
3. Checkpoint speichern

### Verwendung beim Ausfüllen
- File-Upload-Feld erscheint in der Antwort-Spalte
- Unterstützte Formate: Bilder, PDFs, Office-Dokumente
- Max. Dateigröße: 2MB pro Datei
- Dateien werden mit dem Protokoll verknüpft

### Beispiel-Anwendung
- Foto von Schäden hochladen
- Messprotokoll als PDF anhängen
- Unterschriebene Freigabe hochladen
- Technische Zeichnung beifügen

### Status
⚠️ **Hinweis**: Aktuell Frontend-Integration. Backend-Speicherung folgt in v1.0.6.

---

## 3. ⚠️ Stopper-Funktion

### Beschreibung
Markiert kritische Checkpoints, die besondere Aufmerksamkeit erfordern und den Workflow stoppen können.

### Konfiguration
1. Checkpoint erstellen
2. **"Mark as Stopper"** auf **"Yes"** setzen
3. Checkpoint speichern

### Darstellung
- **⚠️ Symbol** neben dem Label
- **Farblich hervorgehobene Zeile** (Warnung-Hintergrund)
- **Badge "⚠️ STOPPER"** deutlich sichtbar
- Beim Mouseover: Erklärung zur Stopper-Funktion

### Verwendung
- Bei Nichtbestehen: Workflow wird unterbrochen
- Erfordert Eskalation oder Korrekturmaßnahme
- Dokumentiert kritische Kontrollpunkte
- Verhindert Fortfahren bei Sicherheitsmängeln

### Beispiel-Anwendung
- Sicherheitsrelevante Prüfungen
- Gesetzlich vorgeschriebene Kontrollen
- Kritische Qualitätskriterien
- Freigabe durch Vorgesetzten erforderlich

---

## 4. 📝 Großes Textfeld (Textarea)

### Beschreibung
Bietet ein großes Eingabefeld für umfangreiche Textantworten.

### Konfiguration
1. Checkpoint erstellen
2. **"Field Type"** auf **"Large Text Area"** setzen
3. Checkpoint speichern

### Darstellung
- Mehrzeiliges Textarea-Feld (8 Zeilen × 60 Spalten)
- Deutlich größer als Standard-Textfeld
- Im View-Modus mit Zeilenumbrüchen dargestellt
- Scrollbar bei sehr langen Texten

### Verwendung
- Detaillierte Beschreibungen erfassen
- Ausführliche Kommentare hinterlegen
- Fehlerberichte dokumentieren
- Lösungsvorschläge ausformulieren

### Beispiel-Anwendung
- Beschreibung von Mängeln
- Dokumentation von Abweichungen
- Begründung für Entscheidungen
- Zusammenfassung von Beobachtungen

---

## 🔄 Kombination der Features

Die Features können auch kombiniert werden:

### Beispiel 1: Stopper mit Textarea
```
Checkpoint: "Sicherheitsprüfung bestanden?"
- Type: Boolean
- Is Stopper: Yes
- Field Type: Textarea (für Begründung bei "Nein")
```

### Beispiel 2: Multi-Select mit File-Upload
```
Checkpoint: "Festgestellte Mängel"
- Type: Select
- Allow Multiple Selection: Yes (mehrere Mängel auswählbar)
- Allow File Upload: Yes (Fotos der Mängel)
```

### Beispiel 3: Stopper mit Multi-Select
```
Checkpoint: "Erforderliche Zertifikate vorhanden?"
- Type: Select
- Options: "TÜV,CE,ISO9001,UL"
- Allow Multiple Selection: Yes
- Is Stopper: Yes (alle erforderlich)
```

---

## 📊 Technische Details

### Datenbank
Neue Felder in `llx_checks5_checkpoint`:
- `allow_multiple_selection` (tinyint, default: 0)
- `allow_file_upload` (tinyint, default: 0)
- `is_stopper` (tinyint, default: 0)
- `field_type` (varchar(50), default: 'standard')

### Migration
Für existierende Installationen:
```sql
source /usr/share/dolibarr/htdocs/custom/checks5/sql/llx_checks5_checkpoint_update_1.0.5.sql
```

### Kompatibilität
- ✅ Abwärtskompatibel mit v1.0.4
- ✅ Existierende Checkpoints behalten Standard-Werte
- ✅ Keine Datenänderung an bestehenden Protokollen

---

## 🎯 Best Practices

### Multi-Select
- Verwenden Sie eindeutige, kurze Option-Namen
- Max. 8-10 Optionen für beste Übersichtlichkeit
- Bei mehr Optionen: Scrollbare Liste (automatisch)

### File-Upload
- Begrenzen Sie Upload auf relevante Dateitypen
- Informieren Sie Benutzer über Dateigröße-Limit
- Verwenden Sie aussagekräftige Dateinamen

### Stopper
- Verwenden Sie Stopper sparsam (nur wirklich kritische Punkte)
- Dokumentieren Sie, warum ein Punkt ein Stopper ist
- Definieren Sie klare Eskalationsprozesse

### Textarea
- Verwenden Sie Textarea für erwartete Antworten >100 Zeichen
- Kombinieren Sie mit Checkbox für "Keine Bemerkungen"
- Geben Sie Hinweise, was dokumentiert werden soll

---

## 📱 UI-Screenshots

### Multi-Select beim Ausfüllen
```
[✓] Option 1
[✓] Option 2
[ ] Option 3
[✓] Option 4
```

### Stopper-Anzeige
```
┌─────────────────────────────────────────┐
│ ⚠️ STOPPER: Sicherheitsprüfung         │ ← Warnung-Hintergrund
│ Beschreibung: Kritischer Kontrollpunkt  │
│ Antwort: [Dropdown]                     │
└─────────────────────────────────────────┘
```

### Textarea im Formular
```
┌──────────────────────────────────────────────────────┐
│                                                      │
│                                                      │
│                                                      │
│  [Großes mehrzeiliges Eingabefeld]                  │
│                                                      │
│                                                      │
│                                                      │
└──────────────────────────────────────────────────────┘
```

---

## 🔮 Roadmap

### Geplant für v1.0.6
- ✅ Vollständige File-Upload-Backend-Integration
- ✅ Datei-Verwaltung mit Vorschau
- ✅ Automatische Bild-Komprimierung
- ✅ Datei-Löschung mit Berechtigung

### Geplant für v1.0.7
- ✅ Stopper-Workflow-Automation
- ✅ Email-Benachrichtigung bei Stopper
- ✅ Eskalations-Management
- ✅ Freigabe-Prozess für Stopper

---

## ❓ FAQ

**F: Kann ich bestehende Checkpoints nachträglich anpassen?**
A: Ja, einfach Checkpoint bearbeiten und neue Features aktivieren.

**F: Was passiert mit bereits ausgefüllten Protokollen?**
A: Diese bleiben unverändert und zeigen die damaligen Antworten.

**F: Kann ein Checkpoint mehrere Features gleichzeitig haben?**
A: Ja, z.B. Multi-Select + File-Upload + Stopper ist möglich.

**F: Funktioniert Multi-Select auch bei validierten Protokollen?**
A: Validierte Protokolle sind read-only, zeigen aber alle Auswahlen als Badges.

**F: Wie groß können Textarea-Antworten sein?**
A: Theoretisch unbegrenzt, empfohlen max. 2000 Zeichen für Performance.

---

## 📞 Support

Bei Fragen oder Problemen:
- Email: kim@wittkowski-it.de
- GitHub Issues: [Repository-Link]
- Dokumentation: /custom/checks5/changelog.md

---

**Version**: 1.0.5  
**Datum**: 14.11.2025  
**Autor**: Kim Wittkowski
