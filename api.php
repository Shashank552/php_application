<?php
// api.php — handles JSON persistence with simple file locking.

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');

$DATA_FILE = __DIR__ . DIRECTORY_SEPARATOR . 'data.json';

function read_items($file) {
  if (!file_exists($file)) {
    file_put_contents($file, json_encode([], JSON_PRETTY_PRINT));
  }
  $fp = fopen($file, 'r');
  if (!$fp) return [];
  flock($fp, LOCK_SH);
  $contents = stream_get_contents($fp);
  flock($fp, LOCK_UN);
  fclose($fp);
  $data = json_decode($contents, true);
  if (!is_array($data)) $data = [];
  return $data;
}

function write_items($file, $items) {
  $fp = fopen($file, 'c+');
  if (!$fp) return false;
  // lock exclusively
  if (!flock($fp, LOCK_EX)) { fclose($fp); return false; }
  ftruncate($fp, 0);
  rewind($fp);
  $ok = fwrite($fp, json_encode($items, JSON_PRETTY_PRINT)) !== false;
  fflush($fp);
  flock($fp, LOCK_UN);
  fclose($fp);
  return $ok;
}

function uuidv4() {
  $data = random_bytes(16);
  $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
  $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
  return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

$action = $_POST['action'] ?? 'list';

if ($action === 'list') {
  $items = read_items($DATA_FILE);
  // sort by datetime desc
  usort($items, function($a, $b) {
    return strcmp($b['datetime'], $a['datetime']);
  });
  echo json_encode(['items' => $items]);
  exit;
}

if ($action === 'add') {
  $product_name = trim($_POST['product_name'] ?? '');
  $quantity = floatval($_POST['quantity'] ?? 0);
  $price = floatval($_POST['price'] ?? 0);
  if ($product_name === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Product name is required']);
    exit;
  }
  $item = [
    'id' => uuidv4(),
    'product_name' => $product_name,
    'quantity' => $quantity,
    'price' => $price,
    'datetime' => gmdate('c'), // ISO-8601 in UTC
    'total' => $quantity * $price
  ];
  $items = read_items($DATA_FILE);
  $items[] = $item;
  if (!write_items($DATA_FILE, $items)) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to write data']);
    exit;
  }
  echo json_encode(['ok' => true, 'item' => $item]);
  exit;
}

if ($action === 'update') {
  $id = $_POST['id'] ?? '';
  $product_name = trim($_POST['product_name'] ?? '');
  $quantity = floatval($_POST['quantity'] ?? 0);
  $price = floatval($_POST['price'] ?? 0);
  if ($id === '' || $product_name === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid input']);
    exit;
  }
  $items = read_items($DATA_FILE);
  $found = false;
  foreach ($items as &$it) {
    if ($it['id'] === $id) {
      $it['product_name'] = $product_name;
      $it['quantity'] = $quantity;
      $it['price'] = $price;
      $it['total'] = $quantity * $price;
      // keep original datetime submitted
      $found = true;
      break;
    }
  }
  if (!$found) {
    http_response_code(404);
    echo json_encode(['error' => 'Item not found']);
    exit;
  }
  if (!write_items($DATA_FILE, $items)) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to write data']);
    exit;
  }
  echo json_encode(['ok' => true]);
  exit;
}

http_response_code(400);
echo json_encode(['error' => 'Unknown action']);
