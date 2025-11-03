<?php
header('Content-Type: application/json; charset=utf-8');
session_start();

$dsn = 'mysql:host=localhost;dbname=order_management;charset=utf8mb4';
$db_user = 'root';
$db_pass = '';
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    $pdo = new PDO($dsn, $db_user, $db_pass, $options);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'DB connection failed.']);
    exit;
}

$raw = file_get_contents('php://input');

$input = json_decode($raw, true);
if (!is_array($input)) {
    $input = $_POST;
}

$action = $input['action'] ?? '';

function respond($arr) {
    echo json_encode($arr);
    exit;
}

switch ($action) {
    case 'login':
        $username = trim($input['username'] ?? '');
        $password = $input['password'] ?? '';

        if ($username === '' || $password === '') {
            respond(['success'=>false,'message'=>'Fill username and password.']);
        }

        $stmt = $pdo->prepare("SELECT user_id, username, password, role, status, date_added FROM users WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if ($user['status'] === 'suspended') {
                respond(['success'=>false,'message'=>'Account suspended, please contact superadmin.']);
            }
            $_SESSION['user'] = [
                'user_id'=>$user['user_id'],
                'username'=>$user['username'],
                'role'=>$user['role'],
                'date_added'=>$user['date_added']
            ];
            respond(['success'=>true,'message'=>"Welcome back, {$user['username']}!"]);
        } else {
            respond(['success'=>false,'message'=>'Invalid username or password.']);
        }
        break;

    case 'logout':
        session_unset();
        session_destroy();
        respond(['success'=>true,'message'=>'Logged out.']);
        break;

    // --- Superadmin actions ---
    case 'register_admin':
        if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'superadmin') {
            respond(['success'=>false,'message'=>'Unauthorized.']);
        }
        $username = trim($input['username'] ?? '');
        $password = $input['password'] ?? '';

        if ($username === '' || $password === '') {
            respond(['success'=>false,'message'=>'All fields required.']);
        }
        if (strlen($password) < 8) {
            respond(['success'=>false,'message'=>'Password must be at least 8 characters.']);
        }
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            respond(['success'=>false,'message'=>'Username already exists.']);
        }
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'admin')");
        $ok = $stmt->execute([$username, $hash]);
        if ($ok) {
            $newId = $pdo->lastInsertId();
            $log = $pdo->prepare("INSERT INTO activity_logs (user_id, action, details) VALUES (?, 'create_admin', ?)");
            $log->execute([$_SESSION['user']['user_id'], "created admin_id:$newId username:$username"]);
        }
        respond(['success'=> (bool)$ok, 'message'=> $ok ? 'Admin registered.' : 'Failed to register.']);
        break;

    case 'toggle_suspend':
        if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'superadmin') {
            respond(['success'=>false,'message'=>'Unauthorized.']);
        }
        $target = (int)($input['user_id'] ?? 0);
        if ($target <= 0) respond(['success'=>false,'message'=>'Invalid user.']);
        if ($target === $_SESSION['user']['user_id']) respond(['success'=>false,'message'=>"Can't modify own account."]);

        $stmt = $pdo->prepare("SELECT status FROM users WHERE user_id = ? LIMIT 1");
        $stmt->execute([$target]);
        $row = $stmt->fetch();
        if (!$row) respond(['success'=>false,'message'=>'User not found.']);
        $new = $row['status'] === 'active' ? 'suspended' : 'active';
        $stmt = $pdo->prepare("UPDATE users SET status = ? WHERE user_id = ?");
        $ok = $stmt->execute([$new, $target]);
        if ($ok) {
            $log = $pdo->prepare("INSERT INTO activity_logs (user_id, action, details) VALUES (?, 'toggle_suspend', ?)");
            $log->execute([$_SESSION['user']['user_id'], "toggled user:$target to $new"]);
        }
        respond(['success'=>$ok,'message'=>$ok ? "User status changed to $new." : 'Failed.']);
        break;

    case 'list_admins':
        if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'superadmin') {
            respond(['success'=>false,'message'=>'Unauthorized.']);
        }
        $stmt = $pdo->prepare("SELECT user_id, username, role, status, date_added FROM users WHERE role = 'admin' ORDER BY date_added DESC");
        $stmt->execute();
        $data = $stmt->fetchAll();
        respond(['success'=>true,'data'=>$data]);
        break;

    // --- Products ---
    case 'create_category':
        if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'superadmin')
            respond(['success'=>false,'message'=>'Unauthorized.']);
        $name = trim($input['name'] ?? '');
        if ($name === '') respond(['success'=>false,'message'=>'Category name required.']);

        $stmt = $pdo->prepare("INSERT INTO categories (category_name) VALUES (?)");
        $ok = $stmt->execute([$name]);
        if ($ok) {
            $log = $pdo->prepare("INSERT INTO activity_logs (user_id, action, details) VALUES (?, 'create_category', ?)");
            $log->execute([$_SESSION['user']['user_id'], "category:$name"]);
        }
        respond(['success'=>(bool)$ok, 'message'=>$ok?'Category created.':'Failed to create.']);
        break;

    case 'list_categories':
        if (!isset($_SESSION['user'])) respond(['success'=>false,'message'=>'Unauthorized.']);
        $stmt = $pdo->query("SELECT category_id, category_name FROM categories ORDER BY category_name ASC");
        $rows = $stmt->fetchAll();
        respond(['success'=>true,'data'=>$rows]);
        break;

    case 'add_product':
        if (!isset($_SESSION['user'])) respond(['success'=>false,'message'=>'Unauthorized.']);
        if (!in_array($_SESSION['user']['role'], ['admin','superadmin'])) respond(['success'=>false,'message'=>'Insufficient role.']);

        $pname = trim($_POST['product_name'] ?? '');
        $price = trim($_POST['price'] ?? '');
        $category_id = intval($_POST['category_id'] ?? 0);
        $added_by = $_SESSION['user']['user_id'];

        if ($pname === '' || $price === '' || $category_id <= 0) {
            respond(['success'=>false,'message'=>'Product name, price, and category are required.']);
        }

        $imgPath = null;
        if (!empty($_FILES['image']['name'])) {
            $allowed = ['jpg','jpeg','png','gif'];
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed)) respond(['success'=>false,'message'=>'Invalid image type.']);
            $targetDir = __DIR__ . '/uploads/';
            if (!is_dir($targetDir)) mkdir($targetDir, 0755, true);
            $fileName = time() . '_' . preg_replace('/[^a-z0-9\._-]/i','', $_FILES['image']['name']);
            $target = $targetDir . $fileName;
            if (!move_uploaded_file($_FILES['image']['tmp_name'], $target)) respond(['success'=>false,'message'=>'Failed to upload image.']);
            $imgPath = 'uploads/' . $fileName;
        }

        $stmt = $pdo->prepare("INSERT INTO products (product_name, price, image, category_id, added_by) VALUES (?, ?, ?, ?, ?)");
        $ok = $stmt->execute([$pname, $price, $imgPath, $category_id, $added_by]);

        if ($ok) {
            $log = $pdo->prepare("INSERT INTO activity_logs (user_id, action, details) VALUES (?, 'add_product', ?)");
            $log->execute([$added_by, "product:$pname category_id:$category_id price:$price"]);
        }

        respond(['success'=>(bool)$ok, 'message'=>$ok?'Product added.':'Failed to add product.']);
        break;

    case 'edit_product':
        if (!isset($_SESSION['user'])) respond(['success'=>false,'message'=>'Unauthorized.']);
        if (!in_array($_SESSION['user']['role'], ['admin','superadmin'])) respond(['success'=>false,'message'=>'Insufficient role.']);

        $pid = intval($_POST['product_id'] ?? 0);
        $pname = trim($_POST['product_name'] ?? '');
        $price = trim($_POST['price'] ?? '');
        $category_id = intval($_POST['category_id'] ?? 0);

        if ($pid <= 0 || $pname === '' || $price === '' || $category_id <= 0) {
            respond(['success'=>false,'message'=>'All fields are required.']);
        }

        $imgPath = null;
        if (!empty($_FILES['image']['name'])) {
            $allowed = ['jpg','jpeg','png','gif'];
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed)) respond(['success'=>false,'message'=>'Invalid image type.']);
            $targetDir = __DIR__.'/uploads/';
            if (!is_dir($targetDir)) mkdir($targetDir, 0755, true);
            $fileName = time().'_'.preg_replace('/[^a-z0-9\._-]/i','', $_FILES['image']['name']);
            $target = $targetDir.$fileName;
            if (!move_uploaded_file($_FILES['image']['tmp_name'], $target)) respond(['success'=>false,'message'=>'Failed to upload image.']);
            $imgPath = 'uploads/'.$fileName;
        }

        if ($imgPath) {
            $stmt = $pdo->prepare("UPDATE products SET product_name=?, price=?, category_id=?, image=? WHERE product_id=?");
            $ok = $stmt->execute([$pname, $price, $category_id, $imgPath, $pid]);
        } else {
            $stmt = $pdo->prepare("UPDATE products SET product_name=?, price=?, category_id=? WHERE product_id=?");
            $ok = $stmt->execute([$pname, $price, $category_id, $pid]);
        }

        if ($ok) {
            $log = $pdo->prepare("INSERT INTO activity_logs (user_id, action, details) VALUES (?, 'edit_product', ?)");
            $log->execute([$_SESSION['user']['user_id'], "product_id:$pid name:$pname category_id:$category_id price:$price"]);
        }

        respond(['success'=>(bool)$ok, 'message'=>$ok?'Product updated.':'Failed to update.']);
        break;


    case 'delete_product':
        if (!isset($_SESSION['user'])) respond(['success'=>false,'message'=>'Unauthorized.']);
        if (!in_array($_SESSION['user']['role'], ['admin','superadmin'])) respond(['success'=>false,'message'=>'Insufficient role.']);
        $pid = intval($input['product_id'] ?? 0);
        if ($pid <= 0) respond(['success'=>false,'message'=>'Invalid product.']);
        $stmt = $pdo->prepare("DELETE FROM products WHERE product_id=?");
        $ok = $stmt->execute([$pid]);
        if ($ok) {
            $log = $pdo->prepare("INSERT INTO activity_logs (user_id, action, details) VALUES (?, 'delete_product', ?)");
            $log->execute([$_SESSION['user']['user_id'], "product_id:$pid"]);
        }
        respond(['success'=>(bool)$ok, 'message'=>$ok?'Product deleted.':'Failed to delete.']);
        break;


    case 'list_products':
      $stmt = $pdo->query("
        SELECT p.*, c.category_name, c.category_id, u.username AS added_by_name
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.category_id
        LEFT JOIN users u ON p.added_by = u.user_id
        ORDER BY p.date_added DESC
      ");
      $rows = $stmt->fetchAll();
      respond(['success'=>true, 'data'=>$rows]);
      break;

    // --- Orders ---
    case 'create_order':
        if (!isset($_SESSION['user'])) respond(['success'=>false,'message'=>'Unauthorized.']);
        $items = $input['items'] ?? [];
        if (!is_array($items) || count($items) === 0) respond(['success'=>false,'message'=>'No items.']);
        $received_by = $_SESSION['user']['user_id'];

        $total = 0;
        $stmtP = $pdo->prepare("SELECT product_id, price FROM products WHERE product_id = ?");
        foreach ($items as $it) {
            $pid = (int)($it['product_id'] ?? 0);
            $qty = (int)($it['quantity'] ?? 1);
            if ($pid <= 0 || $qty <= 0) respond(['success'=>false,'message'=>'Invalid item data.']);
            $stmtP->execute([$pid]);
            $p = $stmtP->fetch();
            if (!$p) respond(['success'=>false,'message'=>"Product not found: $pid"]);
            $total += $p['price'] * $qty;
        }

        $stmtO = $pdo->prepare("INSERT INTO orders (total_amount, received_by) VALUES (?, ?)");
        $ok = $stmtO->execute([$total, $received_by]);
        if (!$ok) respond(['success'=>false,'message'=>'Failed to create order.']);
        $order_id = $pdo->lastInsertId();

        $stmtItem = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, subtotal) VALUES (?, ?, ?, ?)");
        foreach ($items as $it) {
            $pid = (int)$it['product_id'];
            $qty = (int)$it['quantity'];
            $stmtP->execute([$pid]);
            $p = $stmtP->fetch();
            $subtotal = $p['price'] * $qty;
            $stmtItem->execute([$order_id, $pid, $qty, $subtotal]);
        }

        $log = $pdo->prepare("INSERT INTO activity_logs (user_id, action, details) VALUES (?, 'create_order', ?)");
        $log->execute([$received_by, "order_id:$order_id total:$total"]);
        respond(['success'=>true,'message'=>'Order created.','order_id'=>$order_id,'total'=>$total]);
        break;

    case 'list_orders':
        if (!isset($_SESSION['user'])) respond(['success'=>false,'message'=>'Unauthorized.']);
        $start = trim($input['date_start'] ?? '');
        $end   = trim($input['date_end'] ?? '');
        $params = [];
        $where = '';
        if ($start !== '' && $end !== '') {
            $where = 'WHERE o.order_date BETWEEN ? AND ?';
            $params = [$start . ' 00:00:00', $end . ' 23:59:59'];
        }
        $sql = "SELECT o.*, u.username AS received_by_name
                FROM orders o
                LEFT JOIN users u ON o.received_by = u.user_id
                $where
                ORDER BY o.order_date DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $orders = $stmt->fetchAll();

        $stmtItems = $pdo->prepare("SELECT oi.*, p.product_name FROM order_items oi LEFT JOIN products p ON oi.product_id = p.product_id WHERE oi.order_id = ?");
        foreach ($orders as &$o) {
            $stmtItems->execute([$o['order_id']]);
            $o['items'] = $stmtItems->fetchAll();
        }
        respond(['success'=>true,'data'=>$orders]);
        break;

    default:
        respond(['success'=>false,'message'=>'Invalid action.']);
}