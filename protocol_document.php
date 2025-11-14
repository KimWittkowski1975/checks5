<?php
/* Copyright (C) 2025 Kim Wittkowski <kim@wittkowski-it.de>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

// Load Dolibarr environment
require '../../main.inc.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/functions2.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/files.lib.php';
require_once './class/protocol.class.php';
require_once './class/pdf_protocol.class.php';

// Load translation files required by page
$langs->loadLangs(array("checks5@checks5"));

// Get parameters
$id = GETPOST('id', 'int');
$ref = GETPOST('ref', 'alpha');
$action = GETPOST('action', 'aZ09');

// Initialize technical object
$object = new Checks5Protocol($db);

// Load object
if ($id > 0 || !empty($ref)) {
    $result = $object->fetch($id, $ref);
    if ($result < 0) {
        dol_print_error($db, $object->error);
        exit;
    }
}

// Security check
if (!$user->rights->checks5->read) accessforbidden();

/*
 * Actions
 */

if ($action == 'builddoc') {
    $outputlangs = $langs;
    $newlang = '';

    if ($conf->global->MAIN_MULTILANGS && empty($newlang) && GETPOST('lang_id', 'aZ09')) $newlang = GETPOST('lang_id', 'aZ09');
    if ($conf->global->MAIN_MULTILANGS && empty($newlang)) $newlang = $object->thirdparty->default_lang;
    if (!empty($newlang)) {
        $outputlangs = new Translate("", $conf);
        $outputlangs->setDefaultLang($newlang);
    }

    // Generate PDF
    $model = 'protocol';
    $result = $object->generateDocument($model, $outputlangs);
    if ($result <= 0) {
        setEventMessages($object->error, $object->errors, 'errors');
        $action = '';
    } else {
        if (empty($object->errors)) {
            $protocolref = dol_sanitizeFileName($object->ref);
            $file = $conf->checks5->dir_output.'/protocols/'.$protocolref.'/'.$protocolref.'.pdf';
            if (file_exists($file)) {
                header('Location: '.DOL_URL_ROOT.'/document.php?modulepart=checks5&file=protocols/'.$protocolref.'/'.$protocolref.'.pdf');
                exit;
            }
        } else {
            setEventMessages('', $object->errors, 'errors');
        }
    }
}

/*
 * View
 */

// Redirect to protocol card
header('Location: protocol_card.php?id='.$object->id);
exit;
