# 📊 Aufwandsschätzung: ODT-Export für Checks5 Protokolle

**Erstellt:** 14.11.2025  
**Modul:** Checks5 v1.0.0  
**Feature:** Flexible ODT-Export-Funktionalität mit dynamischen Kategorien

---

## 🎯 **ANFORDERUNG**

Protokolle sollen nicht nur als PDF, sondern auch als **flexible ODT-Dokumente** nach Dolibarr-Vorlage ausgegeben werden können.

**Besonderheit:** Das System muss mit **dynamisch erweiterbaren Kategorien und Checkpoints** umgehen können.

---

## ⏱️ **GESAMTAUFWAND: 12-16 Stunden**

**Ursprüngliche Schätzung (statisch):** 6-8 Stunden  
**Revidierte Schätzung (dynamisch):** **12-16 Stunden**  
**Differenz:** +6-8 Stunden für Flexibilität

---

## 📋 **DETAILLIERTE AUFGABENLISTE**

### **1. ODT Document Generator Class** (3-4 Std.)

**Datei:** `/usr/share/dolibarr/htdocs/custom/checks5/core/modules/checks5/doc/doc_generic_protocol_odt.modules.php`

**Aufgaben:**
- ✅ Basis-Klasse von Dolibarr's ODT-Framework erben (`ModelePDFProtocol`)
- ✅ Substitution-Engine implementieren (ähnlich wie bei PDF)
- ✅ **Dynamische Kategorie-Verarbeitung**
- ✅ Projekt-Daten laden und in Template-Variablen umwandeln
- ✅ Template-Daten laden und in Template-Variablen umwandeln
- ✅ Checkpoint-Antworten formatieren
- ✅ Bilder/Anhänge in ODT einbetten

**Komplexität:** Hoch  
**Referenz:** `/usr/share/dolibarr/htdocs/custom/dropshipping/core/modules/supplier_order/doc/doc_dropshipping_supplier_order_odt.modules.php`

**Code-Beispiel (Kern-Funktionalität):**
```php
/**
 * Generate dynamic checkpoint sections grouped by category
 * WICHTIG: Kategorien sind dynamisch - können jederzeit hinzugefügt werden
 */
private function generateCheckpointSections($protocol, &$odfHandler) 
{
    // 1. Lade alle Kategorien für dieses Protokoll
    $categories = $protocol->getCategories();
    
    // 2. Für jede Kategorie: Erstelle dynamischen Block
    foreach ($categories as $category) {
        $checkpoints = $protocol->getCheckpointsByCategory($category->id);
        
        // 3. Template-Segment klonen
        $segment = $odfHandler->setSegment('category_block');
        
        foreach ($checkpoints as $checkpoint) {
            $segment->setVars([
                'category_name' => $category->label,
                'checkpoint_label' => $checkpoint->label,
                'checkpoint_answer' => $this->formatAnswer($checkpoint),
                'checkpoint_note' => $checkpoint->note,
                'checkpoint_image' => $this->embedImage($checkpoint),
            ]);
            $segment->merge();
        }
        
        $odfHandler->mergeSegment($segment);
    }
}
```

---

### **2. ODT-Template Struktur für Flexibilität** (2 Std.)

**Datei:** `/usr/share/dolibarr/htdocs/custom/checks5/doctemplates/protocols/template_protocol.odt`

**Aufgaben:**
- ✅ Basis-Template in LibreOffice erstellen
- ✅ Master-Segment-Ansatz für dynamische Kategorien
- ✅ Firmen-Logo platzieren
- ✅ Projekt-Informationen einbinden
- ✅ Protokoll-Informationen
- ✅ Template-Informationen
- ✅ Dynamische Checkpoint-Tabelle mit Schleifen
- ✅ Signatur-Bereich

**Template-Struktur (content.xml):**
```xml
<!-- KATEGORIE-BLOCK (wird dynamisch wiederholt) -->
[!-- BEGIN category_block --]
<text:h text:style-name="Heading_20_2">{category_name}</text:h>

<table:table table:name="CheckpointsTable">
    <table:table-row>
        <table:table-cell>[!-- BEGIN checkpoint_row --]
            <text:p>{checkpoint_label}</text:p>
        </table:table-cell>
        <table:table-cell>
            <text:p>{checkpoint_answer}</text:p>
        </table:table-cell>
        <table:table-cell>
            <text:p>{checkpoint_note}</text:p>
        </table:table-cell>
        [!-- END checkpoint_row --]
    </table:table-row>
</table:table>
[!-- END category_block --]
```

**Komplexität:** Mittel

---

### **3. Verschiedene Antworttypen formatieren** (1,5 Std.)

**Problem:** Checkpoints haben unterschiedliche `answer_type`:
- Boolean (Ja/Nein)
- Text (Freitext)
- Multiple Choice
- Number
- Date
- File Upload

**Lösung:**
```php
private function formatAnswer($checkpoint) 
{
    switch ($checkpoint->answer_type) {
        case 'boolean':
            return $checkpoint->answer ? '✓ Ja' : '✗ Nein';
        
        case 'text':
            return nl2br($checkpoint->answer);
        
        case 'multiple_choice':
            $options = json_decode($checkpoint->options);
            return $options[$checkpoint->answer] ?? '';
        
        case 'number':
            return number_format($checkpoint->answer, 2);
        
        case 'date':
            return dol_print_date($checkpoint->answer, 'day');
        
        case 'file':
            return $this->embedFile($checkpoint->answer);
        
        default:
            return $checkpoint->answer;
    }
}
```

**Komplexität:** Mittel

---

### **4. Bild-Einbettung für Checkpoints** (1,5 Std.)

**Problem:** Checkpoints können Bilder als Anhänge haben.

**Lösung:**
```php
private function embedImage($checkpoint) 
{
    if (!$checkpoint->has_image) {
        return '';
    }
    
    $imagePath = $this->getCheckpointImagePath($checkpoint->id);
    
    if (!file_exists($imagePath)) {
        return '';
    }
    
    // Resize für ODT (max 400px width)
    $resizedImage = $this->resizeImage($imagePath, 400);
    
    // Einbetten in ODT
    return $odfHandler->embedImage($resizedImage);
}
```

**Komplexität:** Mittel-Hoch

---

### **5. Template-Vorschau-System** (2 Std.)

**Neue Datei:** `template_preview.php`

**Funktion:** User können Protokoll-Vorschau mit verschiedenen Templates ansehen.

```php
public function generatePreview($template_id, $sample_data = true) 
{
    if ($sample_data) {
        $sampleProtocol = $this->createSampleProtocol();
    }
    
    $odt = $this->generateODT($sampleProtocol, $template_id);
    $pdf = $this->convertODTtoPDF($odt);
    
    return $pdf;
}
```

**Komplexität:** Mittel

---

### **6. Multi-Template-Management** (1,5 Std.)

**Neue SQL-Tabelle:**
```sql
CREATE TABLE llx_checks5_odt_templates (
    rowid INTEGER AUTO_INCREMENT PRIMARY KEY,
    template_name VARCHAR(255) NOT NULL,
    template_file VARCHAR(255) NOT NULL,
    description TEXT,
    is_default TINYINT DEFAULT 0,
    for_project_type VARCHAR(50),
    active TINYINT DEFAULT 1,
    entity INTEGER DEFAULT 1
) ENGINE=innodb;
```

**UI-Integration in protocol_card.php:**
```php
$available_templates = $odt_manager->getAvailableTemplates($project->type);

print '<select name="odt_template">';
foreach ($available_templates as $template) {
    print '<option value="'.$template->id.'">';
    print $template->template_name;
    print '</option>';
}
print '</select>';
```

**Komplexität:** Niedrig-Mittel

---

### **7. Modul-Konfiguration** (1 Std.)

**Dateien zu ändern:**
- `core/modules/modChecks5.class.php` - ODT-Model registrieren
- `langs/de_DE/checks5.lang` - ODT-Strings
- `langs/en_US/checks5.lang` - ODT-Strings

**SQL-Registrierung:**
```sql
INSERT INTO llx_document_model (nom, entity, type, libelle, description)
VALUES (
    'checks5_protocol_odt',
    1,
    'checks5_protocol',
    'Checks5 Protocol ODT',
    'CHECKS5_ADDON_PDF_ODT_PATH'
);

INSERT INTO llx_const (name, value, type, entity, visible)
VALUES (
    'CHECKS5_ADDON_PDF_ODT_PATH',
    '/usr/share/dolibarr/htdocs/custom/checks5/doctemplates/protocols',
    'chaine',
    1,
    0
);
```

**Komplexität:** Niedrig

---

### **8. UI-Integration** (1,5 Std.)

**Dateien zu ändern:**
- `protocol_card.php` - ODT-Export-Button
- `protocol_document.php` - ODT-Generierung triggern

**Änderungen:**
```php
// protocol_card.php
if ($user->rights->checks5->write) {
    print '<a class="butAction" href="protocol_document.php?id='.$object->id.'&model=template_protocol&action=builddoc&modulepart=checks5_protocol">';
    print $langs->trans('GenerateODT');
    print '</a>';
}
```

**Komplexität:** Niedrig

---

### **9. Testing & Debugging** (3 Std.)

**Test-Szenarien:**
- ✅ Einfaches Protokoll (2 Kategorien, 5 Checkpoints)
- ✅ Komplexes Protokoll (10 Kategorien, 50 Checkpoints)
- ✅ Protokoll mit allen Antworttypen
- ✅ Protokoll mit Bildern/Anhängen
- ✅ Lange Texte (Umbruch-Verhalten)
- ✅ Mehrere Templates parallel
- ✅ **Neue Kategorie hinzufügen → ODT generieren**
- ✅ **Checkpoint-Reihenfolge ändern → ODT prüfen**

**Komplexität:** Mittel-Hoch

---

### **10. Dokumentation** (1 Std.)

**Zu erstellen:**
- README-Update mit ODT-Anleitung
- Template-Dokumentation (verfügbare Variablen)
- Changelog-Update (v1.1.0)
- Admin-Dokumentation (Template-Installation)

**Komplexität:** Niedrig

---

## 📊 **AUFWANDS-ÜBERSICHT**

| # | Aufgabe | Aufwand | Komplexität |
|---|---------|---------|-------------|
| 1 | ODT Generator Class | 3-4h | Hoch |
| 2 | Template-Struktur | 2h | Mittel |
| 3 | Antworttyp-Formatierung | 1,5h | Mittel |
| 4 | Bild-Einbettung | 1,5h | Mittel-Hoch |
| 5 | Template-Vorschau | 2h | Mittel |
| 6 | Multi-Template-Management | 1,5h | Niedrig-Mittel |
| 7 | Modul-Konfiguration | 1h | Niedrig |
| 8 | UI-Integration | 1,5h | Niedrig |
| 9 | Testing & Debugging | 3h | Mittel-Hoch |
| 10 | Dokumentation | 1h | Niedrig |
| **TOTAL** | **12-16h** | **Mittel-Hoch** |

---

## 📋 **VERFÜGBARE TEMPLATE-VARIABLEN**

### **Projekt-Daten:**
```
{project_ref}
{project_title}
{project_description}
{project_date_start}
{project_date_end}
{project_budget_amount}
{project_public_note}
{project_private_note}
```

### **Protokoll-Daten:**
```
{protocol_ref}
{protocol_date_creation}
{protocol_status}
{protocol_result}  (Pass/Fail)
{protocol_note_public}
{protocol_note_private}
{protocol_signature_name}
{protocol_signature_date}
{protocol_serial_number}
```

### **Template-Daten:**
```
{template_ref}
{template_label}
{template_version}
{template_description}
```

### **Firmen-Daten:**
```
{company_name}
{company_address}
{company_zip}
{company_town}
{company_country}
{company_phone}
{company_email}
{company_logo}
```

### **Benutzer-Daten:**
```
{user_name}
{user_firstname}
{user_lastname}
{user_email}
{user_signature}
```

### **Dynamische Checkpoint-Schleife:**
```
[!-- BEGIN category_block --]
    {category_name}
    {category_description}
    {category_position}
    
    [!-- BEGIN checkpoint_row --]
        {checkpoint_label}
        {checkpoint_description}
        {checkpoint_answer}
        {checkpoint_note}
        {checkpoint_image}
        {checkpoint_mandatory}
        {checkpoint_position}
    [!-- END checkpoint_row --]
[!-- END category_block --]
```

---

## 🎯 **ARCHITEKTUR-OPTIONEN**

### **Option A: Segment-basiertes ODT** ⭐ **EMPFOHLEN**

**Vorteile:**
- ✅ Flexibel - passt sich automatisch an neue Kategorien an
- ✅ Wartbar - nur ein Template für alle Fälle
- ✅ Dolibarr-Standard - nutzt ODTProcessor-Klasse
- ✅ Zukunftssicher - unbegrenzt erweiterbar

**Nachteile:**
- ⚠️ Komplexer in der Entwicklung
- ⚠️ Template-Syntax gewöhnungsbedürftig

**Aufwand:** 12-14 Stunden

---

### **Option B: Template-Generator**

**Idee:** Generiere für jede Kategorie-Kombination ein eigenes Template-Segment.

**Vorteile:**
- ✅ Einfachere Template-Struktur
- ✅ Bessere Performance

**Nachteile:**
- ⚠️ Templates müssen bei neuen Kategorien regeneriert werden
- ⚠️ Höherer Speicherbedarf

**Aufwand:** 14-16 Stunden

---

### **Option C: Hybrid-Ansatz**

**Phase 1:** Statisches Basis-Template für Standard-Kategorien (6-8h)  
**Phase 2:** Dynamische Erweiterung für Custom-Kategorien (+6h)

**Vorteil:** Schneller MVP, später erweiterbar

**Total:** 12-14 Stunden (gestaffelt)

---

## 💰 **KOSTEN-NUTZEN-ANALYSE**

### **Vorteile von ODT:**
- ✅ **Bearbeitbar** - Kunden können Dokumente nachbearbeiten
- ✅ **Flexibel** - Templates einfach in LibreOffice anpassbar
- ✅ **Standard-Format** - .odt ist OpenDocument-Standard
- ✅ **Keine PDF-Library** - Nutzt Dolibarr's eingebaute ODT-Engine
- ✅ **Automatische Konvertierung** - Kann zu PDF, DOCX, etc. exportiert werden
- ✅ **Mehrsprachig** - Templates pro Sprache möglich
- ✅ **Dynamisch** - Passt sich an neue Kategorien/Checkpoints an

### **Nachteile:**
- ⚠️ **Weniger professionell** - ODT wirkt weniger "fertig" als PDF
- ⚠️ **Größere Dateien** - ODT-Dateien sind größer als PDFs
- ⚠️ **Template-Komplexität** - ODT-Syntax ist gewöhnungsbedürftig
- ⚠️ **Browser-Kompatibilität** - Benötigt LibreOffice oder kompatiblen Viewer

---

## 🚀 **IMPLEMENTIERUNGS-PLAN**

### **Empfohlenes Vorgehen:**

**Phase 1: Basis-Implementierung** (Woche 1 - 6h)
- ODT-Generator-Klasse erstellen
- Einfaches statisches Template
- Basis-Integration in protocol_card.php
- Testing mit fixem Protokoll

**Phase 2: Dynamische Kategorien** (Woche 2 - 4h)
- Segment-Engine für Kategorien
- Antworttyp-Formatierung
- Testing mit verschiedenen Kategorien

**Phase 3: Erweiterte Features** (Woche 3 - 3h)
- Bild-Einbettung
- Multi-Template-Support
- Template-Vorschau

**Phase 4: Finalisierung** (Woche 4 - 3h)
- Umfassendes Testing
- Dokumentation
- Template-Bibliothek (3 Vorlagen)

**Total:** 16 Stunden über 4 Wochen verteilt

---

## 📚 **TEMPLATE-BIBLIOTHEK**

**Zu erstellende Templates:**

1. **template_protocol_standard.odt** (Standard)
   - Generisch, funktional
   - Für alle Projekt-Typen geeignet

2. **template_protocol_professional.odt** (Professionell)
   - ISO-Audit-konform
   - Mit Firmen-Branding
   - Für offizielle Berichte

3. **template_protocol_simple.odt** (Einfach)
   - Minimalistisch
   - Schneller Überblick
   - Für interne Checks

**Zusätzlicher Aufwand:** +2h pro Template (6h total)

---

## ⚠️ **KRITISCHE FAKTOREN**

### **Was die Dynamik ausmacht:**

1. **Unbegrenzte Kategorien**
   - System muss mit 1-100+ Kategorien umgehen
   - Template darf nicht "kaputt gehen"

2. **Verschiedene Checkpoint-Typen**
   - Boolean, Text, Number, Date, File
   - Jeder Typ braucht eigene Formatierung

3. **Bilder in Checkpoints**
   - Dynamische Größenanpassung
   - Einbettung in ODT-Struktur

4. **Multi-Template-Support**
   - Verschiedene Templates für verschiedene Zwecke
   - User-Auswahl beim Export

5. **Zukunftssicherheit**
   - Neue Kategorien ohne Code-Änderung
   - Neue Checkpoint-Typen erweiterbar

---

## 📌 **FAZIT**

### **Ursprüngliche Schätzung:** 6-8 Stunden (statisch)
### **Revidierte Schätzung:** **12-16 Stunden** (dynamisch + flexibel)

**Differenz:** +6-8 Stunden

### **Diese zusätzliche Zeit ist nötig für:**
1. Dynamische Kategorie-Behandlung (3-4h)
2. Flexible Checkpoint-Strukturen (1,5h)
3. Verschiedene Antworttypen (1,5h)
4. Bild-Einbettung (1,5h)
5. Multi-Template-Support (1,5h)
6. Erweiterte Testing-Szenarien (+1h)

### **ROI (Return on Investment):**
**Hoch** - Diese Investition macht das System **zukunftssicher**.

Egal wie viele Kategorien/Checkpoints später hinzukommen:
- ✅ Das ODT-System passt sich automatisch an
- ✅ Keine Code-Änderungen nötig
- ✅ Templates bleiben wartbar
- ✅ User können selbst neue Kategorien anlegen

---

## 📞 **NÄCHSTE SCHRITTE**

**Bei Implementierungs-Start:**
1. Entscheidung: Option A (Segment-basiert) vs. Option C (Hybrid)
2. Git-Branch erstellen: `feature/odt-export`
3. Phase 1 starten (6 Stunden für MVP)
4. Nach MVP: User-Feedback einholen
5. Phasen 2-4 basierend auf Feedback anpassen

---

**Erstellt von:** AI Development Assistant  
**Für:** Checks5 Module v1.0.0  
**Datum:** 14.11.2025  
**Status:** Planung - Ready for Implementation
