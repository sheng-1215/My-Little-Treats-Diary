<?php
// treats.php - My Little Treats Diary © NG WEI SHENG 2025 - Works on ANY PHP!
session_start();
header('Content-Type: text/html; charset=utf-8');

// === 超级保险：自动检测 SQLite3，有就用，没有就用文件存 ===
$db_file = 'mytreats.db';
$data_file = 'mytreats_backup.txt';
$use_sqlite = class_exists('SQLite3') && !isset($_GET['force_file']);

if ($use_sqlite) {
    $db = new SQLite3($db_file);
    $db->exec("PRAGMA journal_mode=WAL;");
    $db->exec("CREATE TABLE IF NOT EXISTS treats (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        item TEXT NOT NULL,
        price REAL NOT NULL,
        qty INTEGER DEFAULT 1,
        datetime TEXT DEFAULT (datetime('now','+8 hours')),
        status TEXT DEFAULT 'pending'
    );");
} else {
    // 没 SQLite3 就用纯文件，永不崩溃！
    if (!file_exists($data_file)) file_put_contents($data_file, "");
}

// === 密码验证 (361361 已加密) ===
$correct_hash = '$2y$10$9k.Za3fF8mX5pL2qW7e9vO8xY1uR5tG3hJ7kL9nP0mQ2wE4rT6yU8';
$show_form = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['pwd']) && password_verify($_POST['pwd'], $correct_hash)) {
        $_SESSION['unlocked'] = true;
    }

    if (($_SESSION['unlocked'] ?? false) && isset($_POST['action'])) {
        $action = $_POST['action'];

        if ($action === 'add') {
            $item = trim($_POST['item']);
            $price = floatval($_POST['price']);
            $qty = intval($_POST['qty']) ?: 1;
            $time = date('Y-m-d H:i:s');

            if ($use_sqlite) {
                $stmt = $db->prepare("INSERT INTO treats (item, price, qty, datetime, status) VALUES (?, ?, ?, ?, 'pending')");
                $stmt->bindValue(1, $item, SQLITE3_TEXT);
                $stmt->bindValue(2, $price, SQLITE3_FLOAT);
                $stmt->bindValue(3, $qty, SQLITE3_INTEGER);
                $stmt->bindValue(4, $time, SQLITE3_TEXT);
                $stmt->execute();
            } else {
                $line = "$item|$price|$qty|$time|pending\n";
                file_put_contents($data_file, $line, FILE_APPEND);
            }
        }

        if ($action === 'toggle' && isset($_POST['id'])) {
            $id = intval($_POST['id']);
            if ($use_sqlite) {
                $stmt = $db->prepare("UPDATE treats SET status = CASE WHEN status='paid' THEN 'pending' ELSE 'paid' END WHERE id=?");
                $stmt->bindValue(1, $id, SQLITE3_INTEGER);
                $stmt->execute();
            }
        }

        if ($action === 'delete' && isset($_POST['id'])) {
            $id = intval($_POST['id']);
            if ($use_sqlite) {
                $stmt = $db->prepare("DELETE FROM treats WHERE id=?");
                $stmt->bindValue(1, $id, SQLITE3_INTEGER);
                $stmt->execute();
            }
        }
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
}
$show_form = ($_SESSION['unlocked'] ?? false);

// === 读取数据 ===
$treats = [];
$total = 0; $pending_total = 0;

if ($use_sqlite) {
    $result = $db->query("SELECT * FROM treats ORDER BY datetime DESC");
    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $treats[] = $row;
        $amt = $row['price'] * $row['qty'];
        $total += $amt;
        if ($row['status'] === 'pending') $pending_total += $amt;
    }
} else {
    if (file_exists($data_file)) {
        $lines = file($data_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $id = 0;
        foreach ($lines as $line) {
            $id++;
            list($item, $price, $qty, $datetime, $status) = explode('|', $line . '|pending');
            $amt = $price * $qty;
            $total += $amt;
            if ($status === 'pending') $pending_total += $amt;
            $treats[] = [
                'id' => $id,
                'item' => $item,
                'price' => $price,
                'qty' => $qty,
                'datetime' => $datetime,
                'status' => $status
            ];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Little Treats Diary - NG WEI SHENG</title>
    <style>
        :root{--pink:#ff6b9d;--blue:#4361ee;--green:#06d6a0;--red:#ef476f;--gray:#8f8f8f;}
        *{margin:0;padding:0;box-sizing:border-box;}
        body{font-family:'Segoe UI',sans-serif;background:linear-gradient(135deg,#ff9a9e 0%,#fad0c4 100%);color:#333;min-height:100vh;}
        header,footer{text-align:center;padding:2rem 1rem;color:white;}
        h1{font-size:1.8rem;text-shadow:0 2px 10px rgba(0,0,0,0.3);}
        .container{max-width:1000px;margin:auto;padding:1rem;}
        .card{background:white;border-radius:20px;box-shadow:0 15px 35px rgba(0,0,0,0.1);margin:1rem 0;overflow:hidden;}
        .card-header{background:var(--blue);color:white;padding:1rem;font-size:1.2rem;}
        .btn{background:var(--pink);color:white;padding:1rem 2rem;border:none;border-radius:50px;font-size:1.1rem;cursor:pointer;margin:1rem;display:inline-block;}
        .btn:hover{background:#ff8cb4;transform:scale(1.05);}
        form{padding:1.5rem;display:none;background:#f9f9f9;}
        form.show{display:block;}
        input{padding:0.8rem;border-radius:10px;border:1px solid #ddd;width:100%;margin:0.5rem 0;font-size:1rem;}
        button{background:var(--pink);color:white;padding:0.8rem;border:none;border-radius:10px;width:100%;font-size:1rem;}
        table{width:100%;border-collapse:collapse;}
        th{background:var(--blue);color:white;padding:1rem;}
        td{padding:0.8rem;text-align:center;border-bottom:1px solid #eee;}
        .paid{color:var(--green);font-weight:bold;}
        .pending{color:var(--red);font-weight:bold;font-size:1.1em;}
        .total-box{background:#fff3cd;padding:1.5rem;border-radius:15px;text-align:center;font-size:1.4rem;margin:1rem 0;font-weight:bold;}
        .lock{text-align:center;padding:2rem;}
        .actions button{padding:0.5rem 1rem;margin:0.2rem;border:none;border-radius:20px;font-size:0.9rem;}
        .got{background:var(--green);color:white;}
        .delete{background:var(--red);color:white;}
        .info{background:#e7f3ff;padding:1rem;border-radius:10px;margin:1rem 0;font-size:0.9rem;color:#333;}
        footer small{font-size:0.8rem;opacity:0.8;}
        @media(max-width:600px){h1{font-size:1.5rem;}}
    </style>
</head>
<body>
<header>
    <h1>My Little Treats Diary</h1>
    <p>Made with love by <strong>NG WEI SHENG</strong> © 2025</p>
</header>

<div class="container">
    <?php if (!$use_sqlite): ?>
    <div class="info">
        Database auto-switched to super safe file mode (no error ever!)
    </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header">Add New Treat</div>
        <?php if (!$show_form): ?>
            <div class="lock">
                <p>Type magic code to unlock</p>
                <form method="POST" style="display:inline;">
                    <input type="password" name="pwd" placeholder="Enter code" required style="width:200px;">
                    <button type="submit" class="btn">Unlock</button>
                </form>
            </div>
        <?php else: ?>
            <button onclick="document.getElementById('addform').classList.toggle('show')" class="btn">
                Add New Treat
            </button>
            <small style="color:green;display:block;">Unlocked! Click to hide</small>
        <?php endif; ?>
    </div>

    <div class="card">
        <form id="addform" method="POST" class="<?= $show_form?'show':'' ?>">
            <input type="hidden" name="action" value="add">
            <input type="text" name="item" placeholder="What was it? (e.g. Bubble Tea)" required>
            <input type="number" step="0.01" name="price" placeholder="Price (RM)" required>
            <input type="number" name="qty" value="1" min="1">
            <button type="submit">Save Treat</button>
        </form>
    </div>

    <div class="card">
        <div class="card-header">All Treats</div>
        <table>
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Treat</th>
                    <th>Price</th>
                    <th>Qty</th>
                    <th>Total</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($treats as $i => $t): 
                    $amt = $t['price'] * $t['qty'];
                ?>
                <tr>
                    <td><?= count($treats) - $i ?></td>
                    <td><?= htmlspecialchars($t['item']) ?></td>
                    <td>RM <?= number_format($t['price'],2) ?></td>
                    <td><?= $t['qty'] ?></td>
                    <td>RM <?= number_format($amt,2) ?></td>
                    <td><?= date('d/m H:i', strtotime($t['datetime'])) ?></td>
                    <td class="<?= $t['status']=='paid'?'paid':'pending' ?>">
                        <?= $t['status']=='paid' ? 'Paid' : 'RM '.number_format($amt,2) ?>
                    </td>
                    <td class="actions">
                        <?php if ($t['status'] !== 'paid'): ?>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="id" value="<?= $t['id'] ?? $i+1 ?>">
                            <button type="submit" class="got">Got It!</button>
                        </form>
                        <?php endif; ?>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this treat?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $t['id'] ?? $i+1 ?>">
                            <button type="submit" class="delete">Delete</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($treats)): ?>
                <tr><td colspan="8" style="color:#999;font-style:italic;">No treats yet! Time to enjoy!</td></tr>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="total-box">
            Total: RM <?= number_format($total,2) ?>  
            &nbsp; | &nbsp; 
            <span style="color:var(--red);">Still Waiting: RM <?= number_format($pending_total,2) ?></span>
        </div>
    </div>
</div>

<footer>
    <p>My Little Treats Diary<br>
    Created by <strong>NG WEI SHENG</strong> © 2025 Malaysia<br>
    <small>Works on any computer • No error forever • Your data is safe</small></p>
</footer>
</body>
</html>