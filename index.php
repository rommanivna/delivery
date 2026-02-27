<?php
session_start();

// 1. КОНФІГУРАЦІЯ
$host = 'localhost';
$port = '5432';
$db = 'practice_db';
$user = 'anastasiiacherkes';
$pass = '';

// 2. ПІДКЛЮЧЕННЯ
try {
    $dsn = "pgsql:host=$host;port=$port;dbname=$db";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);


    // Створення таблиці 
    $pdo->exec("CREATE TABLE IF NOT EXISTS products (
        id SERIAL PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        price DECIMAL(10, 2) NOT NULL,
        description TEXT,
        category VARCHAR(50)
    )");

    if (isset($_POST["add_new_product"])) {
        $name = $_POST["new_name"];
        $price = $_POST["new_price"];
        $description = $_POST["new_desc"];
        $category = $_POST["new_cat"];

        try {
            $sql = "INSERT INTO products (name, price, description, category) VALUES (:name, :price, :description, :category)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':name' => $name,
                ':price' => $price,
                ':description' => $description,
                ':category' => $category,
            ]);

            header("Location: index.php");
            exit;
        } catch (PDOException $e) {
            echo "Помилка: " . $e->getMessage();
        }
    }
    $count = $pdo->query("SELECT count(*) FROM products")->fetchColumn();
    if ($count == 0) {
        $pdo->exec("INSERT INTO products (name, price, description, category) VALUES 
            ('Піца Маргарита', 180.00, 'Класика: томати, моцарела, базилік', 'Піца'),
            ('Бургер BBQ', 220.00, 'Яловичина, бекон, соус барбекю', 'Бургери'),
            ('Салат Цезар', 150.00, 'Курка-гриль, пармезан, соус', 'Салати')");
    }

    $products = $pdo->query("SELECT * FROM products ORDER BY id DESC")->fetchAll();

} catch (PDOException $e) {
    die("Помилка підключення до бази: " . $e->getMessage());
}

// 3. ЛОГІКА КОШИКА (ДОДАВАННЯ)
if (isset($_POST["order"])) {
    $_SESSION['cart'][] = [
        'id' => $_POST["order"],
        'name' => $_POST["name"],
        'price' => $_POST["price"]
    ];
    header("Location: " . $_SERVER['PHP_SELF']); // Перезавантаження, щоб уникнути повторної відправки
    exit;
}

// 4. ЛОГІКА КОШИКА (ВИДАЛЕННЯ)
if (isset($_POST["delete_item"])) {
    $index = $_POST["delete_item"];
    if (isset($_SESSION['cart'][$index])) {
        unset($_SESSION['cart'][$index]);
        $_SESSION['cart'] = array_values($_SESSION['cart']); // Перезбираємо масив
    }
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}
$cart_count = count($_SESSION['cart'] ?? []);
$isfull = ($cart_count > 5);
?>

<!DOCTYPE html>
<html lang="uk">

<head>
    <meta charset="UTF-8">
    <title>Смачна Лавка 🍕</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <header>
        <h1>Смачна Лавка 🍕</h1>
        <p>Найшвидша доставка їжі у твоєму місті</p>
    </header>

    <div class="cart-container"
        style="max-width: 1000px; margin: 20px auto; background: #fff; padding: 20px; border-radius: 15px; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
        <h2>🛒 Твій кошик</h2>
        <?php if (empty($_SESSION['cart'])): ?>
            <p>Кошик порожній... Пора щось скуштувати! 😉</p>
        <?php else: ?>
            <ul style="list-style: none; padding: 0;">
                <?php foreach ($_SESSION['cart'] as $index => $cartItem): ?>
                    <li
                        style="display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #eee; align-items: center;">
                        <span><?= htmlspecialchars($cartItem['name']) ?> — <b><?= $cartItem['price'] ?> грн</b></span>
                        <form method="POST" style="margin: 0;">
                            <input type="hidden" name="delete_item" value="<?= $index ?>">
                            <button type="submit"
                                style="background: #ff4757; color: white; border: none; padding: 5px 12px; border-radius: 8px; cursor: pointer;">Видалити</button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p style="font-size: 1.2rem;"><strong>Разом: <?= array_sum(array_column($_SESSION['cart'], 'price')) ?>
                    грн</strong></p>
        <?php endif; ?>
    </div>

    <div class="admin-form">
        <h3>➕ Додати нову страву в меню</h3>
        <form method="POST" class="admin-grid">
            <input type="text" name="new_name" placeholder="Назва страви (напр. Суші)" required class="form-input">
            <input type="number" name="new_price" placeholder="Ціна" step="0.01" required class="form-input">
            <input type="text" name="new_cat" placeholder="Категорія (Піца, Бургери...)" class="form-input">
            <textarea name="new_desc" placeholder="Опис страви" class="form-textarea"></textarea>
            <button type="submit" name="add_new_product" class="submit-btn">
                Додати в базу 📥
            </button>
        </form>
    </div>



    <div class="container">
        <?php if (empty($products)): ?>
            <div class="empty-state">Меню порожнє 🥗</div>
        <?php else: ?>
            <?php foreach ($products as $item): ?>
                <div class="product-card">
                    <span class="category"><?= htmlspecialchars($item['category']) ?></span>
                    <div class="product-name"><?= htmlspecialchars($item['name']) ?></div>
                    <div class="description"><?= htmlspecialchars($item['description']) ?></div>
                    <div class="price-tag"><?= number_format($item['price'], 2) ?> грн</div>



                    <form method="POST">
                        <input type="hidden" name="order" value="<?= $item['id'] ?>">
                        <input type="hidden" name="name" value="<?= htmlspecialchars($item['name']) ?>">
                        <input type="hidden" name="price" value="<?= $item['price'] ?>">
                        <button type="submit" class="order-btn" <?= $isfull ? 'disabled' : '' ?>>
                            <?= $isfull ? 'Кошик переповнений' : 'Замовити ✨' ?>
                        </button>
                    </form>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

</body>

</html>