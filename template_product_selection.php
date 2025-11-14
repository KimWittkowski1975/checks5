<?php
/* Copyright (C) 2025 Kim Wittkowski <kim@wittkowski-it.de>
 * Copyright (C) 2025 SuperAdmin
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

/**
 *  \file       htdocs/custom/checks5/template_product_selection.php
 *  \ingroup    checks5
 *  \brief      Page to select products for template assignment
 */

// Load Dolibarr environment
require '../../main.inc.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/functions2.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/html.form.class.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/html.formother.class.php';
require_once './class/template.class.php';
require_once DOL_DOCUMENT_ROOT.'/projet/class/project.class.php';

if (isModEnabled('category')) {
    require_once DOL_DOCUMENT_ROOT.'/categories/class/categorie.class.php';
    require_once DOL_DOCUMENT_ROOT.'/core/class/html.formcategory.class.php';
}

// Load translation files required by the page
$langs->loadLangs(array('products', 'checks5@checks5'));

// Get parameters
$templateId = GETPOSTINT('templateId');
$action = GETPOST('action', 'aZ09');
$massaction = GETPOST('massaction', 'alpha');
$show_files = GETPOSTINT('show_files');
$confirm = GETPOST('confirm', 'alpha');
$toselect = GETPOST('toselect', 'array');

// Check if it's a filter operation (filter buttons were clicked)
$is_filter_action = GETPOST('button_search', 'alpha') || GETPOST('button_removefilter', 'alpha');

// If filter buttons were clicked and save button was not clicked, don't use save action
if ($is_filter_action && empty(GETPOST('button_save', 'alpha'))) {
    $action = ''; // This ensures the filter doesn't trigger a save
}

// Debug info to help troubleshoot
//dol_syslog("DEBUG: button_search=".GETPOST('button_search', 'alpha').' button_removefilter='.GETPOST('button_removefilter', 'alpha').' action='.$action);
$optioncss = GETPOST('optioncss', 'alpha');

// Search Criteria
$search_all = trim(GETPOST('search_all', 'alphanohtml'));
$search_ref = GETPOST("search_ref", 'alpha');
$search_label = GETPOST("search_label", 'alpha');
$search_type = GETPOST("search_type", "int");
$search_buy_type = GETPOST("search_buy_type", "int");

// Category filters
$searchCategoryProductOperator = 0;
if (GETPOSTISSET('formfilteraction')) {
    $searchCategoryProductOperator = GETPOSTINT('search_category_product_operator');
} elseif (getDolGlobalString('MAIN_SEARCH_CAT_OR_BY_DEFAULT')) {
    $searchCategoryProductOperator = getDolGlobalString('MAIN_SEARCH_CAT_OR_BY_DEFAULT');
}
$searchCategoryProductList = GETPOST('search_category_product_list', 'array');
$catid = GETPOSTINT('catid');
if (!empty($catid) && empty($searchCategoryProductList)) {
    $searchCategoryProductList = array($catid);
}

// Load variable for pagination
$limit = GETPOSTINT('limit') ? GETPOSTINT('limit') : $conf->liste_limit;
$sortfield = GETPOST('sortfield', 'aZ09comma');
$sortorder = GETPOST('sortorder', 'aZ09comma');
$page = GETPOSTISSET('pageplusone') ? (GETPOSTINT('pageplusone') - 1) : GETPOSTINT("page");
// Reset to page 0 when changing filters or removing filters
if (empty($page) || $page < 0 || GETPOST('button_search', 'alpha')) {
    $page = 0;
}
// When removing filters, reset to page 0 and clear all search parameters
if (GETPOST('button_removefilter', 'alpha')) {
    $page = 0;
    $search_all = '';
    $search_ref = '';
    $search_label = '';
    $search_type = '';
    $search_buy_type = '';
    $searchCategoryProductList = array();
}
$offset = $limit * $page;
$pageprev = $page - 1;
$pagenext = $page + 1;
if (!$sortfield) {
    $sortfield = "p.ref";
}
if (!$sortorder) {
    $sortorder = "ASC";
}

// Initialize objects
$template = new Checks5Template($db);
$form = new Form($db);
$formother = new FormOther($db);

// Security check
$socid = GETPOSTINT('socid');
if (isset($user->socid) && $user->socid > 0) {
    $action = '';
    $socid = $user->socid;
}

// Handle actions
if ($action == 'save') {
    // No need to redeclare global $user as it's already available from main.inc.php
    dol_syslog("template_product_selection.php: Action 'save' triggered with templateId = ".$templateId, LOG_DEBUG);
    
    // Validate templateId before proceeding
    if (empty($templateId) || $templateId <= 0) {
        dol_syslog("template_product_selection.php: Invalid templateId: ".$templateId, LOG_ERR);
        setEventMessages($langs->trans("ErrorInvalidTemplateId"), null, 'errors');
        $action = '';
    } else {
        $selectedProducts = GETPOST('products', 'array');
        dol_syslog("template_product_selection.php: Selected products count: ".(is_array($selectedProducts) ? count($selectedProducts) : 0), LOG_DEBUG);
        
        // Use database transaction to ensure data integrity
        $db->begin();
        $transaction_ok = true;
        
        // First remove all existing assignments for this template
        $sql = "DELETE FROM ".MAIN_DB_PREFIX."checks5_template_product WHERE fk_template = ".((int) $templateId);
        dol_syslog("template_product_selection.php: Executing SQL: ".$sql, LOG_DEBUG);
        
        if (!$db->query($sql)) {
            dol_syslog("template_product_selection.php: Error deleting existing assignments: ".$db->lasterror(), LOG_ERR);
            dol_print_error($db);
            setEventMessages($langs->trans("ErrorDeletingProductAssignments"), null, 'errors');
            $transaction_ok = false;
        } else {
            dol_syslog("template_product_selection.php: Successfully deleted existing assignments", LOG_DEBUG);
            
            // Then add the selected ones
            if (!empty($selectedProducts) && is_array($selectedProducts)) {
                $successCount = 0;
                $errorCount = 0;
                $errorDetails = array();
                $position = 1; // Start position counter
                
                foreach ($selectedProducts as $productId) {
                    dol_syslog("template_product_selection.php: Attempting to add product ID: ".$productId." at position ".$position, LOG_DEBUG);
                    
                    if ($template->addProduct($templateId, (int)$productId, $position)) {
                        $successCount++;
                        $position++; // Increment position for next product
                    } else {
                        $errorCount++;
                        $errorDetails[] = $productId . ": " . $template->error;
                        $transaction_ok = false; // Any error compromises the transaction
                    }
                }
                
                dol_syslog("template_product_selection.php: Added products - Success: ".$successCount.", Errors: ".$errorCount, LOG_DEBUG);
                
                if ($errorCount > 0) {
                    dol_syslog("template_product_selection.php: Errors occurred: ".implode(", ", $errorDetails), LOG_ERR);
                    setEventMessages($langs->trans("SomeProductAssignmentsNotUpdated", $errorCount), $errorDetails, 'warnings');
                }
                
                if ($successCount > 0) {
                    if ($transaction_ok) {
                        $db->commit();
                        setEventMessages($langs->trans("ProductAssignmentsUpdated", $successCount), null, 'mesgs');
                        header("Location: template_card.php?id=" . $templateId);
                        exit;
                    } else {
                        $db->rollback();
                        setEventMessages($langs->trans("ErrorUpdatingProductAssignments"), null, 'errors');
                    }
                } else {
                    $db->rollback();
                    dol_syslog("template_product_selection.php: No products were successfully added", LOG_ERR);
                    setEventMessages($langs->trans("NoProductsWereAdded"), null, 'errors');
                }
            } else {
                // No products were selected, but deletion was successful
                if ($transaction_ok) {
                    $db->commit();
                    dol_syslog("template_product_selection.php: No products selected, assignments cleared", LOG_DEBUG);
                    setEventMessages($langs->trans("ProductAssignmentsCleared"), null, 'mesgs');
                    header("Location: template_card.php?id=" . $templateId);
                    exit;
                } else {
                    $db->rollback();
                    setEventMessages($langs->trans("ErrorClearingProductAssignments"), null, 'errors');
                }
            }
        }
    }
}

// Fetch products linked to the template
$linkedProducts = $template->fetchProducts($templateId);

// Build and execute SQL
$sql = "SELECT p.rowid, p.ref, p.label, p.fk_project_type, p.tosell, p.tobuy";
$sql .= " FROM ".MAIN_DB_PREFIX."product as p";

// Add category join if needed
if (!empty($searchCategoryProductList)) {
    $sql .= " LEFT JOIN ".MAIN_DB_PREFIX."categorie_product as cp ON p.rowid = cp.fk_project";
}

$sql .= " WHERE p.entity IN (".getEntity('product').")";

// Add filters
if (!empty($search_all)) {
    $sql .= natural_search(array('p.ref', 'p.label'), $search_all);
}
if (!empty($search_ref)) {
    $sql .= natural_search("p.ref", $search_ref);
}
if (!empty($search_label)) {
    $sql .= natural_search("p.label", $search_label);
}
if (strlen($search_type) > 0 && $search_type != '-1') {
    $sql .= " AND p.tosell = ".((int) $search_type);
}
if (strlen($search_buy_type) > 0 && $search_buy_type != '-1') {
    $sql .= " AND p.tobuy = ".((int) $search_buy_type);
}

// Add category filter
if (!empty($searchCategoryProductList)) {
    $listofcategoryid = '';
    foreach ($searchCategoryProductList as $searchcategoryid) {
        if (intval($searchcategoryid) == -2) continue; // -2 is special value for "Non categorized"
        if ($listofcategoryid) $listofcategoryid .= ',';
        $listofcategoryid .= intval($searchcategoryid);
    }
    if ($listofcategoryid) {
        if ($searchCategoryProductOperator == 0) {
            $sql .= " AND cp.fk_categorie IN (".$db->sanitize($listofcategoryid).")";
        } else {
            $sql .= " AND cp.fk_categorie IN (".$db->sanitize($listofcategoryid).")";
            $sql .= " GROUP BY p.rowid HAVING COUNT(DISTINCT cp.fk_categorie) >= ".count($searchCategoryProductList);
        }
    }
}

// Count total records
$nbtotalofrecords = '';
if (!getDolGlobalInt('MAIN_DISABLE_FULL_SCANLIST')) {
    $sqlforcount = "SELECT COUNT(*) as nbtotalofrecords FROM ".MAIN_DB_PREFIX."product as p";
    
    // Add category join if needed for count
    if (!empty($searchCategoryProductList)) {
        $sqlforcount .= " LEFT JOIN ".MAIN_DB_PREFIX."categorie_product as cp ON p.rowid = cp.fk_project";
    }
    
    $sqlforcount .= " WHERE p.entity IN (".getEntity('product').")";
    
    // Add same filters to count query
    if (!empty($search_all)) {
        $sqlforcount .= natural_search(array('p.ref', 'p.label'), $search_all);
    }
    if (!empty($search_ref)) {
        $sqlforcount .= natural_search("p.ref", $search_ref);
    }
    if (!empty($search_label)) {
        $sqlforcount .= natural_search("p.label", $search_label);
    }
    if (strlen($search_type) > 0 && $search_type != '-1') {
        $sqlforcount .= " AND p.tosell = ".((int) $search_type);
    }
    if (strlen($search_buy_type) > 0 && $search_buy_type != '-1') {
        $sqlforcount .= " AND p.tobuy = ".((int) $search_buy_type);
    }
    
    // Add category filter for count
    if (!empty($searchCategoryProductList)) {
        $listofcategoryid = '';
        foreach ($searchCategoryProductList as $searchcategoryid) {
            if (intval($searchcategoryid) == -2) continue;
            if ($listofcategoryid) $listofcategoryid .= ',';
            $listofcategoryid .= intval($searchcategoryid);
        }
        if ($listofcategoryid) {
            if ($searchCategoryProductOperator == 0) {
                $sqlforcount .= " AND cp.fk_categorie IN (".$db->sanitize($listofcategoryid).")";
            } else {
                $sqlforcount .= " AND cp.fk_categorie IN (".$db->sanitize($listofcategoryid).")";
                $sqlforcount .= " GROUP BY p.rowid HAVING COUNT(DISTINCT cp.fk_categorie) >= ".count($searchCategoryProductList);
            }
        }
    }
    
    $resql_count = $db->query($sqlforcount);
    if ($resql_count) {
        $objforcount = $db->fetch_object($resql_count);
        $nbtotalofrecords = $objforcount->nbtotalofrecords;
    } else {
        dol_print_error($db);
    }
    if (($page * $limit) > $nbtotalofrecords) {
        $page = floor($nbtotalofrecords / $limit);
        $offset = $limit * $page;
    }
    $db->free($resql_count);
}

// Complete request and execute it
$sql .= $db->order($sortfield, $sortorder);
if ($limit) {
    $sql .= $db->plimit($limit + 1, $offset);
}

$resql = $db->query($sql);
if (!$resql) {
    dol_print_error($db);
    exit;
}

$num = $db->num_rows($resql);

// Output page
llxHeader('', $langs->trans("ProductSelection"));

$contextpage = 'productselection';
$param = '';
if (!empty($contextpage) && $contextpage != $_SERVER["PHP_SELF"]) $param .= '&contextpage='.urlencode($contextpage);
if ($limit > 0 && $limit != $conf->liste_limit) $param .= '&limit='.((int) $limit);
if ($optioncss != '')       $param .= '&optioncss='.urlencode($optioncss);
if ($search_all != '')      $param .= '&search_all='.urlencode($search_all);
if ($search_ref != '')      $param .= '&search_ref='.urlencode($search_ref);
if ($search_label != '')    $param .= '&search_label='.urlencode($search_label);
if ($search_type != '')     $param .= '&search_type='.urlencode($search_type);
if ($search_buy_type != '') $param .= '&search_buy_type='.urlencode($search_buy_type);
if ($templateId)            $param .= '&templateId='.urlencode($templateId);

// Add category parameters
if ($searchCategoryProductOperator != '') $param .= "&search_category_product_operator=".urlencode((string) ($searchCategoryProductOperator));
foreach ($searchCategoryProductList as $searchCategoryProduct) {
    $param .= "&search_category_product_list[]=".urlencode($searchCategoryProduct);
}

$newcardbutton = '';

print '<form method="POST" id="searchFormList" action="'.$_SERVER["PHP_SELF"].'">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="templateId" value="'.$templateId.'">';
print '<input type="hidden" name="formfilteraction" id="formfilteraction" value="list">';
print '<input type="hidden" name="sortfield" value="'.$sortfield.'">';
print '<input type="hidden" name="sortorder" value="'.$sortorder.'">';
print '<input type="hidden" name="page" value="'.$page.'">';
print '<input type="hidden" name="contextpage" value="'.$contextpage.'">';

// Add hidden fields for category search
if ($searchCategoryProductOperator != '') print '<input type="hidden" name="search_category_product_operator" value="'.$searchCategoryProductOperator.'">';
foreach ($searchCategoryProductList as $searchCategoryProduct) {
    print '<input type="hidden" name="search_category_product_list[]" value="'.dol_escape_htmltag($searchCategoryProduct).'">';
}

$arrayofmassactions = array();
$massactionbutton = $form->selectMassAction('', $arrayofmassactions);

print_barre_liste($langs->trans("ProductSelection"), $page, $_SERVER["PHP_SELF"], $param, $sortfield, $sortorder, $massactionbutton, $num, $nbtotalofrecords, 'product', 0, $newcardbutton, '', $limit, 0, 0, 1);

// Add instruction for the user
print '<div class="opacitymedium">'.$langs->trans('CheckTheProductsYouWantToAssignThenClickSave').'</div><br>';

// Add category breadcrumb if a category is selected
if (!empty($catid)) {
    print "<div id='ways'>";
    $c = new Categorie($db);
    $ways = $c->print_all_ways(' &gt; ', $_SERVER["PHP_SELF"].'?templateId='.$templateId);
    print " &gt; ".$ways[0]."<br>\n";
    print "</div><br>";
}

// Filter on categories
$moreforfilter = '';
if (isModEnabled('category') && $user->hasRight('categorie', 'read')) {
    $formcategory = new FormCategory($db);
    $moreforfilter .= $formcategory->getFilterBox(Categorie::TYPE_PRODUCT, $searchCategoryProductList, 'minwidth300', $searchCategoryProductOperator ? $searchCategoryProductOperator : 0);
}

if (!empty($moreforfilter)) {
    print '<div class="liste_titre liste_titre_bydiv centpercent">';
    print $moreforfilter;
    print '</div>';
}

// Add code to show the filters
$varpage = empty($contextpage) ? $_SERVER["PHP_SELF"] : $contextpage;
$arrayfields = array(); // Define arrayfields as empty array
$selectedfields = ''; // No field selection for this simple list

$moreforfilter = '';

print '<div class="div-table-responsive">';
print '<table class="tagtable nobottomiftotal liste'.($moreforfilter ? " listwithfilterbefore" : "").'">'."\n";

// Fields title search
print '<tr class="liste_titre_filter">';
print '<td class="liste_titre center maxwidthsearch">';
// Make the filter buttons work correctly - add clear styling and ensure visibility
print '<div style="display: flex; justify-content: center; gap: 5px;">'; 
print '<button type="submit" class="liste_titre buttonaction" name="button_search" value="1" style="padding: 6px 10px; margin: 3px; background-color: #e6e6e6; border: 1px solid #aaa; border-radius: 3px;"><img src="'.DOL_URL_ROOT.'/theme/common/search.png" alt="'.$langs->trans("Search").'" title="'.$langs->trans("Search").'" style="vertical-align: middle;"> <span>'.$langs->trans("Search").'</span></button>';
print '<button type="submit" class="liste_titre buttonaction" name="button_removefilter" value="1" style="padding: 6px 10px; margin: 3px; background-color: #f8f8f8; border: 1px solid #aaa; border-radius: 3px;"><img src="'.DOL_URL_ROOT.'/theme/common/searchclear.png" alt="'.$langs->trans("RemoveFilter").'" title="'.$langs->trans("RemoveFilter").'" style="vertical-align: middle;"> <span>'.$langs->trans("RemoveFilter").'</span></button>';
print '</div>';
print '</td>';
print '<td class="liste_titre"><input type="text" class="flat maxwidth75" name="search_ref" value="'.dol_escape_htmltag($search_ref).'"></td>';
print '<td class="liste_titre"><input type="text" class="flat maxwidth100" name="search_label" value="'.dol_escape_htmltag($search_label).'"></td>';
// Sales status filter
print '<td class="liste_titre center">';
$array = array('0' => $langs->trans('NotOnSell'), '1' => $langs->trans('OnSell'));
print $form->selectarray('search_type', $array, $search_type, 1, 0, 0, '', 0, 0, 0, '', 'maxwidth150', 1);
print '</td>';

// Purchase status filter
print '<td class="liste_titre center">';
$array = array('0' => $langs->trans('NotOnBuy'), '1' => $langs->trans('OnBuy'));
print $form->selectarray('search_buy_type', $array, $search_buy_type, 1, 0, 0, '', 0, 0, 0, '', 'maxwidth150', 1);
print '</td>';
print '</tr>'."\n";

// Fields title label
print '<tr class="liste_titre">';
print getTitleFieldOfList('', 0, $_SERVER["PHP_SELF"], '', '', '', '', $sortfield, $sortorder, 'center maxwidthsearch ');
print getTitleFieldOfList("Ref", 0, $_SERVER["PHP_SELF"], 'p.ref', '', $param, '', $sortfield, $sortorder);
print getTitleFieldOfList("Label", 0, $_SERVER["PHP_SELF"], 'p.label', '', $param, '', $sortfield, $sortorder);
print getTitleFieldOfList("SalesStatus", 0, $_SERVER["PHP_SELF"], 'p.tosell', '', $param, 'title="'.$langs->trans("OnSell").'/'.$langs->trans("NotOnSell").'"', $sortfield, $sortorder, 'center ');
print getTitleFieldOfList("PurchaseStatus", 0, $_SERVER["PHP_SELF"], 'p.tobuy', '', $param, 'title="'.$langs->trans("OnBuy").'/'.$langs->trans("NotOnBuy").'"', $sortfield, $sortorder, 'center ');
print '</tr>'."\n";

// Loop on record
$i = 0;
$totalarray = array();
while ($i < ($limit ? min($num, $limit) : $num)) {
    $obj = $db->fetch_object($resql);
    if (empty($obj)) break;
    
    $product_static = new Product($db);
    $product_static->id = $obj->rowid;
    $product_static->ref = $obj->ref;
    $product_static->label = $obj->label;
    $product_static->type = $obj->fk_project_type;
    // These are needed for compatibility with the Product class
    $product_static->tosell = $obj->tosell;
    $product_static->tobuy = $obj->tobuy;
    // The status properties are what getLibStatut actually uses internally
    $product_static->status = $obj->tosell;
    $product_static->status_buy = $obj->tobuy;
    
    print '<tr class="oddeven">';
    
    // Select checkbox
    print '<td class="center">';
    $checked = in_array($obj->rowid, $linkedProducts) ? 'checked' : '';
    print '<input type="checkbox" name="products[]" value="'.$obj->rowid.'" '.$checked.'>';
    print '</td>';
    
    // Ref
    print '<td class="nowraponall">';
    print $product_static->getNomUrl(1, '', 16);
    print '</td>';
    
    // Label
    print '<td class="tdoverflowmax150" title="'.dol_escape_htmltag($obj->label).'">';
    print dol_escape_htmltag($obj->label);
    print '</td>';
    
    // Sales Status
    print '<td class="center">';
    print $product_static->getLibStatut(2, 0); // 0 for sales status (tosell)
    print '</td>';
    
    // Purchase Status
    print '<td class="center">';
    print $product_static->getLibStatut(2, 1); // 1 for purchase status (tobuy)
    print '</td>';
    
    print '</tr>'."\n";
    $i++;
}

print '</table>'."\n";
print '</div>'."\n";

// Add clear separation between filters and save form
print '<div style="margin-top:20px; text-align:center" class="info">';
print '<p><strong>' . $langs->trans("CheckTheProductsYouWantToAssignThenClickSave") . '</strong></p>';
print '</div>';

print '<div class="tabsAction">';
// Action for save is set only when the Save button is clicked
print '<input type="submit" class="button buttonaction" name="button_save" value="'.$langs->trans("Save").'" style="padding: 8px 16px; font-weight: bold; margin-top: 10px;" onclick="document.getElementById(\'saveaction\').value=\'save\'">'; 
print '<input type="hidden" id="saveaction" name="action" value="">'; 
print '</div>';

print '</form>'."\n";

// End of page
llxFooter();
$db->close();
