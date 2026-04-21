<?php
require_once 'db.php';

// Fetch summary data
$income_stmt = $pdo->query("SELECT SUM(amount) FROM transactions WHERE type = 'income'");
$total_income = $income_stmt->fetchColumn() ?: 0;

$expense_stmt = $pdo->query("SELECT SUM(amount) FROM transactions WHERE type = 'expense'");
$total_expense = $expense_stmt->fetchColumn() ?: 0;

$total_balance = $total_income - $total_expense;

// Fetch members
$members = $pdo->query("SELECT * FROM members")->fetchAll(PDO::FETCH_ASSOC);

// Fetch recent transactions
$transactions = $pdo->query("
    SELECT t.*, m.name as member_name, m.color as member_color 
    FROM transactions t 
    LEFT JOIN members m ON t.member_id = m.id 
    ORDER BY date DESC, id DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Fetch expenses by category for chart
$chart_data = $pdo->query("
    SELECT category, SUM(amount) as total 
    FROM transactions 
    WHERE type = 'expense' 
    GROUP BY category
")->fetchAll(PDO::FETCH_ASSOC);

$chart_labels = [];
$chart_amounts = [];
foreach ($chart_data as $row) {
    $chart_labels[] = $row['category'];
    $chart_amounts[] = $row['total'];
}

?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Budżet Domowy</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="container">
        <header>
            <h1>Budżet Rodzinny</h1>
            <p>Zarządzaj wspólnymi finansami w jednym miejscu</p>
        </header>

        <section class="dashboard-grid">
            <div class="glass-card summary-card balance">
                <div class="summary-title">Całkowity Balans</div>
                <div class="summary-amount <?= $total_balance >= 0 ? 'amount-income' : 'amount-expense' ?>">
                    <?= number_format($total_balance, 2) ?> PLN
                </div>
            </div>
            <div class="glass-card summary-card income">
                <div class="summary-title">Przychody</div>
                <div class="summary-amount amount-income">
                    +<?= number_format($total_income, 2) ?> PLN
                </div>
            </div>
            <div class="glass-card summary-card expense">
                <div class="summary-title">Wydatki</div>
                <div class="summary-amount amount-expense">
                    -<?= number_format($total_expense, 2) ?> PLN
                </div>
            </div>
        </section>

        <div class="main-grid">
            <aside>
                <div class="glass-card" style="margin-bottom: 2rem;">
                    <h2>Dodaj Transakcję</h2>
                    <form action="actions.php" method="POST">
                        <input type="hidden" name="action" value="add_transaction">
                        
                        <div class="form-group">
                            <label>Typ operacji</label>
                            <select name="type" required>
                                <option value="expense">Wydatek</option>
                                <option value="income">Przychód</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Kwota (PLN)</label>
                            <input type="number" step="0.01" name="amount" required min="0.01" placeholder="np. 150.00">
                        </div>

                        <div class="form-group">
                            <label>Kategoria</label>
                            <select name="category" required>
                                <option value="Jedzenie">Jedzenie i Zakupy</option>
                                <option value="Mieszkanie">Mieszkanie (Czynsz, Rachunki)</option>
                                <option value="Transport">Transport</option>
                                <option value="Rozrywka">Rozrywka</option>
                                <option value="Zdrowie">Zdrowie</option>
                                <option value="Edukacja">Edukacja</option>
                                <option value="Wypłata">Wypłata / Wynagrodzenie</option>
                                <option value="Inne">Inne</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Członek rodziny</label>
                            <select name="member_id">
                                <option value="">-- Wspólne --</option>
                                <?php foreach ($members as $member): ?>
                                    <option value="<?= $member['id'] ?>"><?= htmlspecialchars($member['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Data</label>
                            <input type="date" name="date" required value="<?= date('Y-m-d') ?>">
                        </div>

                        <div class="form-group">
                            <label>Opis (opcjonalnie)</label>
                            <input type="text" name="description" placeholder="Krótki opis...">
                        </div>

                        <button type="submit">Zapisz Transakcję</button>
                    </form>
                </div>

                <div class="glass-card">
                    <h2>Rodzina</h2>
                    <form action="actions.php" method="POST">
                        <input type="hidden" name="action" value="add_member">
                        <div class="form-group">
                            <label>Imię członka rodziny</label>
                            <input type="text" name="name" required placeholder="np. Anna">
                        </div>
                        <div class="form-group">
                            <label>Kolor profilu</label>
                            <input type="color" name="color" value="#8b5cf6" style="padding: 0; height: 40px; cursor: pointer;">
                        </div>
                        <button type="submit">Dodaj Osobę</button>
                    </form>

                    <div class="members-list">
                        <?php if (empty($members)): ?>
                            <p style="color: var(--text-muted); font-size: 0.9rem;">Brak dodanych osób.</p>
                        <?php else: ?>
                            <?php foreach ($members as $member): ?>
                                <div class="member-badge" style="justify-content: space-between; width: 100%;">
                                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                                        <div class="member-color-dot" style="background-color: <?= htmlspecialchars($member['color']) ?>"></div>
                                        <?= htmlspecialchars($member['name']) ?>
                                    </div>
                                    <form action="actions.php" method="POST" style="margin: 0; display: flex;" onsubmit="return confirm('Usunąć tę osobę? Transakcje z nią powiązane staną się wspólne.');">
                                        <input type="hidden" name="action" value="delete_member">
                                        <input type="hidden" name="id" value="<?= $member['id'] ?>">
                                        <button type="submit" style="background: transparent; border: none; color: var(--text-muted); font-size: 1.2rem; cursor: pointer; padding: 0; width: auto; font-weight: bold;" title="Usuń">&times;</button>
                                    </form>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </aside>

            <main>
                <div class="glass-card" style="margin-bottom: 2rem;">
                    <h2>Struktura Wydatków</h2>
                    <div style="height: 300px; display: flex; justify-content: center;">
                        <canvas id="expenseChart"></canvas>
                    </div>
                </div>

                <div class="glass-card">
                    <h2>Historia Transakcji</h2>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Data</th>
                                    <th>Kategoria</th>
                                    <th>Opis</th>
                                    <th>Osoba</th>
                                    <th>Kwota</th>
                                    <th>Akcje</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($transactions)): ?>
                                    <tr>
                                        <td colspan="6" class="empty-state">Brak transakcji. Dodaj pierwszą z panelu po lewej stronie!</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($transactions as $t): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($t['date']) ?></td>
                                            <td><?= htmlspecialchars($t['category']) ?></td>
                                            <td><?= htmlspecialchars($t['description']) ?: '-' ?></td>
                                            <td>
                                                <?php if ($t['member_name']): ?>
                                                    <span class="member-badge" style="padding: 0.2rem 0.5rem; font-size: 0.75rem;">
                                                        <div class="member-color-dot" style="background-color: <?= htmlspecialchars($t['member_color']) ?>"></div>
                                                        <?= htmlspecialchars($t['member_name']) ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span style="color: var(--text-muted); font-size: 0.8rem;">Wspólne</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="type-<?= $t['type'] ?>" style="font-weight: bold;">
                                                <?= $t['type'] === 'income' ? '+' : '-' ?><?= number_format($t['amount'], 2) ?> PLN
                                            </td>
                                            <td>
                                                <form action="actions.php" method="POST" style="display:inline;" onsubmit="return confirm('Czy na pewno chcesz usunąć tę transakcję?');">
                                                    <input type="hidden" name="action" value="delete_transaction">
                                                    <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                                    <button type="submit" style="background: rgba(239, 68, 68, 0.2); color: var(--danger); padding: 0.3rem 0.6rem; border-radius: 4px; font-size: 0.8rem; width: auto; margin: 0;">Usuń</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script>
        const ctx = document.getElementById('expenseChart');
        const labels = <?= json_encode($chart_labels) ?>;
        const data = <?= json_encode($chart_amounts) ?>;

        if (labels.length > 0) {
            new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: labels,
                    datasets: [{
                        data: data,
                        backgroundColor: [
                            '#8b5cf6', '#ec4899', '#10b981', '#f59e0b', '#3b82f6', '#ef4444', '#6366f1', '#8b5cf6'
                        ],
                        borderWidth: 0,
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'right',
                            labels: {
                                color: '#f0f2f5',
                                font: {
                                    family: "'Inter', sans-serif"
                                }
                            }
                        }
                    }
                }
            });
        } else {
            ctx.parentElement.innerHTML = '<p class="empty-state">Brak wydatków do wyświetlenia wykresu.</p>';
        }
    </script>
</body>
</html>
