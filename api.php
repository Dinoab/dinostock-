<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');

// Enable error reporting for debugging
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', 'api_error.log');
error_reporting(E_ALL);

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once 'config.php';

$entity = trim($_GET['entity'] ?? '');
$method = $_SERVER['REQUEST_METHOD'];

// Helper to convert JS camelCase to SQL snake_case for items
function toSnakeCase($data) {
    $map = [
        'qtyPurchased' => 'qty_purchased',
        'qtySold' => 'qty_sold',
        'reorderLevel' => 'reorder_level'
    ];
    $clean = [];
    foreach ($data as $k => $v) {
        $key = $map[$k] ?? $k;
        $clean[$key] = $v;
    }
    return $clean;
}

if ($method === 'GET') {
    switch ($entity) {
        case 'items':
            $stmt = $pdo->query("SELECT id, type, category, subcategory, name, qty_purchased as qtyPurchased, qty_sold as qtySold, reorder_level as reorderLevel FROM inventory_items");
            echo json_encode($stmt->fetchAll());
            break;
        case 'suppliers':
            $stmt = $pdo->query("SELECT * FROM suppliers");
            echo json_encode($stmt->fetchAll());
            break;
        case 'customers':
            $stmt = $pdo->query("SELECT * FROM customers");
            echo json_encode($stmt->fetchAll());
            break;
        case 'purchases':
            $stmt = $pdo->query("SELECT id, date, supplier_id as supplierId, supplier_name as supplierName, bill_num as billNum, state, city, total_amount as totalAmount, total_paid as totalPaid, shipping_status as shippingStatus FROM purchases");
            echo json_encode($stmt->fetchAll());
            break;
        case 'sales':
            $stmt = $pdo->query("SELECT id, date, customer_id as customerId, customer_name as customerName, invoice_num as invoiceNum, state, city, total_amount as totalAmount, total_received as totalReceived, shipping_status as shippingStatus FROM sales");
            echo json_encode($stmt->fetchAll());
            break;
        case 'receipts':
            $stmt = $pdo->query("SELECT id, date, customer_id as customerId, customer_name as customerName, state, city, so_id as soId, invoice_num as invoiceNum, payment_mode as paymentMode, amount_received as amountReceived FROM receipts");
            echo json_encode($stmt->fetchAll());
            break;
        case 'payments':
            $stmt = $pdo->query("SELECT id, date, supplier_id as supplierId, supplier_name as supplierName, state, city, po_id as poId, bill_num as billNum, payment_mode as paymentMode, amount_paid as amountPaid FROM payments");
            echo json_encode($stmt->fetchAll());
            break;
        case 'users':
            $stmt = $pdo->query("SELECT id, name, email, role, status, last_login as lastLogin FROM users");
            echo json_encode($stmt->fetchAll());
            break;
        case 'categories':
            $stmt = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC");
            echo json_encode($stmt->fetchAll());
            break;
        case 'subcategories':
            $stmt = $pdo->query("SELECT id, name FROM subcategories ORDER BY name ASC");
            echo json_encode($stmt->fetchAll());
            break;
        default:
            echo json_encode(['error' => 'Invalid Entity']);
    }
} elseif ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) die(json_encode(['error' => 'No Data Provided']));

    try {
        $pdo->beginTransaction();

        switch ($entity) {
            case 'items':
                // UPSERT (Insert or Update)
                $stmt = $pdo->prepare("INSERT INTO inventory_items (id, type, category, subcategory, name, qty_purchased, qty_sold, reorder_level) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?) 
                    ON DUPLICATE KEY UPDATE 
                    type=VALUES(type), category=VALUES(category), subcategory=VALUES(subcategory), name=VALUES(name), 
                    qty_purchased=VALUES(qty_purchased), qty_sold=VALUES(qty_sold), reorder_level=VALUES(reorder_level)");
                $stmt->execute([
                    $input['id'], $input['type'], $input['category'], $input['subcategory'], $input['name'], 
                    $input['qtyPurchased'], $input['qtySold'], $input['reorderLevel']
                ]);
                break;

            case 'suppliers':
                $stmt = $pdo->prepare("INSERT INTO suppliers (id, name, contact, email, state, city, address, purchases, payments) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?) 
                    ON DUPLICATE KEY UPDATE 
                    name=VALUES(name), contact=VALUES(contact), email=VALUES(email), state=VALUES(state), 
                    city=VALUES(city), address=VALUES(address), purchases=VALUES(purchases), payments=VALUES(payments)");
                $stmt->execute([
                    $input['id'], $input['name'], $input['contact'], $input['email'], $input['state'], 
                    $input['city'], $input['address'], $input['purchases'], $input['payments']
                ]);
                break;

            case 'customers':
                $stmt = $pdo->prepare("INSERT INTO customers (id, name, contact, email, state, city, address, purchases, payments) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?) 
                    ON DUPLICATE KEY UPDATE 
                    name=VALUES(name), contact=VALUES(contact), email=VALUES(email), state=VALUES(state), 
                    city=VALUES(city), address=VALUES(address), purchases=VALUES(purchases), payments=VALUES(payments)");
                $stmt->execute([
                    $input['id'], $input['name'], $input['contact'], $input['email'], $input['state'], 
                    $input['city'], $input['address'], $input['purchases'], $input['payments']
                ]);
                break;

            case 'purchases':
                $stmt = $pdo->prepare("INSERT INTO purchases (id, date, supplier_id, supplier_name, bill_num, state, city, total_amount, total_paid, shipping_status) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?) 
                    ON DUPLICATE KEY UPDATE 
                    date=VALUES(date), supplier_id=VALUES(supplier_id), supplier_name=VALUES(supplier_name), bill_num=VALUES(bill_num), 
                    state=VALUES(state), city=VALUES(city), total_amount=VALUES(total_amount), total_paid=VALUES(total_paid), shipping_status=VALUES(shipping_status)");
                $stmt->execute([
                    $input['id'], $input['date'], $input['supplierId'], $input['supplierName'], $input['billNum'], 
                    $input['state'], $input['city'], $input['totalAmount'], $input['totalPaid'], $input['shippingStatus']
                ]);
                break;

            case 'sales':
                $stmt = $pdo->prepare("INSERT INTO sales (id, date, customer_id, customer_name, invoice_num, state, city, total_amount, total_received, shipping_status) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?) 
                    ON DUPLICATE KEY UPDATE 
                    date=VALUES(date), customer_id=VALUES(customer_id), customer_name=VALUES(customer_name), invoice_num=VALUES(invoice_num), 
                    state=VALUES(state), city=VALUES(city), total_amount=VALUES(total_amount), total_received=VALUES(total_received), shipping_status=VALUES(shipping_status)");
                $stmt->execute([
                    $input['id'], $input['date'], $input['customerId'], $input['customerName'], $input['invoiceNum'], 
                    $input['state'], $input['city'], $input['totalAmount'], $input['totalReceived'], $input['shippingStatus']
                ]);
                break;

            case 'receipts':
                $stmt = $pdo->prepare("INSERT INTO receipts (id, date, customer_id, customer_name, so_id, invoice_num, payment_mode, amount_received) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?) 
                    ON DUPLICATE KEY UPDATE 
                    date=VALUES(date), customer_id=VALUES(customer_id), customer_name=VALUES(customer_name), so_id=VALUES(so_id), 
                    invoice_num=VALUES(invoice_num), payment_mode=VALUES(payment_mode), amount_received=VALUES(amount_received)");
                $stmt->execute([
                    $input['id'], $input['date'], $input['customerId'], $input['customerName'], $input['soId'], 
                    $input['invoiceNum'], $input['paymentMode'], $input['amountReceived']
                ]);
                break;

            case 'payments':
                $stmt = $pdo->prepare("INSERT INTO payments (id, date, supplier_id, supplier_name, po_id, bill_num, payment_mode, amount_paid) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?) 
                    ON DUPLICATE KEY UPDATE 
                    date=VALUES(date), supplier_id=VALUES(supplier_id), supplier_name=VALUES(supplier_name), po_id=VALUES(po_id), 
                    bill_num=VALUES(bill_num), payment_mode=VALUES(payment_mode), amount_paid=VALUES(amount_paid)");
                $stmt->execute([
                    $input['id'], $input['date'], $input['supplierId'], $input['supplierName'], $input['poId'], 
                    $input['billNum'], $input['paymentMode'], $input['amountPaid']
                ]);
                break;

            case 'users':
                $login = $input['lastLogin'] ?? null;
                $stmt = $pdo->prepare("INSERT INTO users (id, name, email, role, status, last_login) 
                    VALUES (?, ?, ?, ?, ?, ?) 
                    ON DUPLICATE KEY UPDATE 
                    name=VALUES(name), email=VALUES(email), role=VALUES(role), status=VALUES(status), last_login=VALUES(last_login)");
                $stmt->execute([
                    $input['id'], $input['name'], $input['email'], $input['role'], $input['status'], $login
                ]);
                break;

            case 'categories':
                // Check if exists
                if (!empty($input['id'])) {
                    $stmt = $pdo->prepare("SELECT name FROM categories WHERE id = ?");
                    $stmt->execute([$input['id']]);
                    $old = $stmt->fetchColumn();
                    $stmt = $pdo->prepare("UPDATE categories SET name = ? WHERE id = ?");
                    $stmt->execute([$input['name'], $input['id']]);
                    if ($old && $old !== $input['name']) {
                         $stmt = $pdo->prepare("UPDATE inventory_items SET category = ? WHERE category = ?");
                         $stmt->execute([$input['name'], $old]);
                    }
                } else {
                    $stmt = $pdo->prepare("INSERT INTO categories (name) VALUES (?)");
                    $stmt->execute([$input['name']]);
                }
                break;

            case 'subcategories':
                if (!empty($input['id'])) {
                    $stmt = $pdo->prepare("SELECT name FROM subcategories WHERE id = ?");
                    $stmt->execute([$input['id']]);
                    $old = $stmt->fetchColumn();
                    $stmt = $pdo->prepare("UPDATE subcategories SET name = ? WHERE id = ?");
                    $stmt->execute([$input['name'], $input['id']]);
                    if ($old && $old !== $input['name']) {
                         $stmt = $pdo->prepare("UPDATE inventory_items SET subcategory = ? WHERE subcategory = ?");
                         $stmt->execute([$input['name'], $old]);
                    }
                } else {
                    $stmt = $pdo->prepare("INSERT INTO subcategories (name) VALUES (?)");
                    $stmt->execute([$input['name']]);
                }
                break;

            default:
                throw new Exception("Invalid Entity for Save");
        }
        
        $pdo->commit();
        echo json_encode(['status' => 'success']);

    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['error' => $e->getMessage()]);
    }
} elseif ($method === 'DELETE') {
    $id = $_GET['id'] ?? '';
    if (!$id) die(json_encode(['error' => 'No ID Provided for Delete']));

    try {
        $pdo->beginTransaction();

        $tableMap = [
            'items' => 'inventory_items',
            'suppliers' => 'suppliers',
            'customers' => 'customers',
            'purchases' => 'purchases',
            'sales' => 'sales',
            'receipts' => 'receipts',
            'payments' => 'payments',
            'users' => 'users',
            'categories' => 'categories',
            'subcategories' => 'subcategories'
        ];

        if (!isset($tableMap[$entity])) {
            throw new Exception("Invalid Entity for Delete");
        }

        $table = $tableMap[$entity];
        $stmt = $pdo->prepare("DELETE FROM $table WHERE id = ?");
        $stmt->execute([$id]);
        
        $pdo->commit();
        echo json_encode(['status' => 'deleted']);
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['error' => $e->getMessage()]);
    }
}
?>