<?php
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_member') {
        $name = trim($_POST['name'] ?? '');
        $color = $_POST['color'] ?? '#8b5cf6'; // Default color

        if (!empty($name)) {
            $stmt = $pdo->prepare("INSERT INTO members (name, color) VALUES (:name, :color)");
            $stmt->execute([':name' => $name, ':color' => $color]);
        }
    } 
    elseif ($action === 'add_transaction') {
        $type = $_POST['type'] ?? 'expense';
        $amount = floatval($_POST['amount'] ?? 0);
        $category = trim($_POST['category'] ?? 'Other');
        $date = $_POST['date'] ?? date('Y-m-d');
        $description = trim($_POST['description'] ?? '');
        $member_id = !empty($_POST['member_id']) ? intval($_POST['member_id']) : null;

        if ($amount > 0) {
            $stmt = $pdo->prepare("INSERT INTO transactions (type, amount, category, date, description, member_id) 
                                   VALUES (:type, :amount, :category, :date, :description, :member_id)");
            $stmt->execute([
                ':type' => $type,
                ':amount' => $amount,
                ':category' => $category,
                ':date' => $date,
                ':description' => $description,
                ':member_id' => $member_id
            ]);
        }
    }
    elseif ($action === 'delete_transaction') {
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM transactions WHERE id = :id");
            $stmt->execute([':id' => $id]);
        }
    }
    elseif ($action === 'delete_member') {
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM members WHERE id = :id");
            $stmt->execute([':id' => $id]);
        }
    }

    // Redirect back to index.php to prevent form resubmission
    header('Location: index.php');
    exit;
}
?>
