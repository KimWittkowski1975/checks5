<?php
require '../main.inc.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
require_once DOL_DOCUMENT_ROOT.'/projet/class/project.class.php';
require_once DOL_DOCUMENT_ROOT.'/custom/checks5/class/template.class.php';

$langs->load("admin");
$langs->load("products");

$templateId = GETPOST('templateId', 'int');
$template = new Checks5Template($db);
$template->fetch($templateId);

$allProducts = []; // Fetch all available products
$sql = "SELECT rowid, label FROM llx_product";
$resql = $db->query($sql);
if ($resql) {
    while ($obj = $db->fetch_object($resql)) {
        $allProducts[] = $obj;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $selectedProducts = GETPOST('products', 'array');
    foreach ($selectedProducts as $productId) {
        $template->addProduct($templateId, $productId);
    }
    header("Location: template_card.php?id=" . $templateId);
    exit;
}

llxHeader('', $langs->trans("Assign Products"));

print '<form method="POST">';
print '<h3>' . $langs->trans("Assign Products to Template") . '</h3>';
print '<select name="products[]" multiple>';
foreach ($allProducts as $product) {
    print '<option value="' . $product->rowid . '">' . $product->label . '</option>';
}
print '</select>';
print '<br><input type="submit" value="' . $langs->trans("Save") . '">';
print '</form>';

llxFooter();
?>
