# 🚀 Checks5 Module - Installation auf neuem Server

## ⚡ Schnell-Installation

### Option 1: Automatische Installation (Empfohlen)

1. **Modul hochladen:**
   - Gesamten `checks5/` Ordner nach `/htdocs/custom/` kopieren

2. **In Dolibarr aktivieren:**
   - Home → Setup → Modules
   - "Checks5" suchen
   - **Aktivieren** klicken
   - ✅ Tabellen werden automatisch erstellt!

### Option 2: Manuelle Tabellen-Installation

**Falls automatische Installation fehlschlägt:**

1. **Modul hochladen** (wie oben)

2. **SQL ausführen:**
   - Öffne `custom/checks5/sql/MANUAL_INSTALL.sql`
   - In phpMyAdmin → SQL-Tab → Inhalt einfügen → Ausführen
   
   **ODER via MySQL CLI:**
   ```bash
   mysql -u USERNAME -p DATENBANKNAME < custom/checks5/sql/MANUAL_INSTALL.sql
   ```

3. **Modul aktivieren** in Dolibarr

---

## 📋 Was wird installiert?

**9 Datenbank-Tabellen:**
- `llx_checks5_category` - Kategorien
- `llx_checks5_checkpoint` - Checkpoints
- `llx_checks5_checkpoint_answer` - Antwortoptionen
- `llx_checks5_template` - Vorlagen
- `llx_checks5_template_checkpoint` - Template↔Checkpoint
- `llx_checks5_template_project` - Template↔Projekt
- `llx_checks5_protocol` - Protokolle
- `llx_checks5_protocol_answer` - Protokoll-Antworten
- `llx_checks5_protocol_files` - Hochgeladene Dateien

**2 Verzeichnisse:**
- `documents/checks5/`
- `documents/checks5/protocols/`

---

## ✅ Installation prüfen

```sql
-- Alle Checks5-Tabellen anzeigen
SHOW TABLES LIKE 'llx_checks5%';
-- Sollte 9 Tabellen zeigen
```

---

## 📚 Ausführliche Dokumentation

Siehe: `INSTALLATION.md` für detaillierte Anleitung und Troubleshooting

---

## 🆕 Version 1.0.8

- ✅ **Komplette SQL-Installation** für einfaches Deployment
- ✅ **Automatische Fallback-Logik** bei Installation
- ✅ **Manuelle Installation** als Alternative
- ✅ **Robuste Tabellen-Erstellung** mit `IF NOT EXISTS`

---

**Kontakt:** kim@wittkowski-it.de
