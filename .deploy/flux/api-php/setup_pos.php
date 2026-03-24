<?php
require_once 'config.php';

try {
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 1. Table: Products
    $conn->exec("CREATE TABLE IF NOT EXISTS pos_products (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(100) NOT NULL,
        category VARCHAR(50) NOT NULL, 
        price DECIMAL(15,2) NOT NULL,
        image_color VARCHAR(20) DEFAULT 'orange', -- For UI placeholder circle color
        is_active TINYINT(1) DEFAULT 1
    )");
    echo "Table 'pos_products' ready.<br>";

    // 2. Table: Orders (Header)
    $conn->exec("CREATE TABLE IF NOT EXISTS pos_orders (
        id INT PRIMARY KEY AUTO_INCREMENT,
        invoice_no VARCHAR(50) UNIQUE NOT NULL,
        total_amount DECIMAL(15,2) NOT NULL,
        payment_method VARCHAR(50) DEFAULT 'Cash',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        created_by INT
    )");
    echo "Table 'pos_orders' ready.<br>";

    // 3. Table: Order Items (Detail)
    $conn->exec("CREATE TABLE IF NOT EXISTS pos_order_items (
        id INT PRIMARY KEY AUTO_INCREMENT,
        order_id INT NOT NULL,
        product_id INT NOT NULL,
        product_name VARCHAR(100) NOT NULL,
        quantity INT NOT NULL,
        price DECIMAL(15,2) NOT NULL,
        subtotal DECIMAL(15,2) NOT NULL,
        FOREIGN KEY (order_id) REFERENCES pos_orders(id) ON DELETE CASCADE
    )");
    echo "Table 'pos_order_items' ready.<br>";

    // 4. Permission for POS
    $conn->exec("INSERT IGNORE INTO permissions (perm_key, label, perm_group) VALUES ('menu_pos', 'Access POS System', 'Menu')");
    // Assign to Admin (Role 1)
    $conn->exec("INSERT IGNORE INTO role_permissions (role_id, perm_key) VALUES (1, 'menu_pos')");
    // Assign to Manager (Role 2)
    $conn->exec("INSERT IGNORE INTO role_permissions (role_id, perm_key) VALUES (2, 'menu_pos')");
    echo "Permissions updated.<br>";

    // 5. Seed Dummy Products if empty
    $count = $conn->query("SELECT COUNT(*) FROM pos_products")->fetchColumn();
    if ($count == 0) {
        $products = [
            ['Chicken Bowl', 'Main Dish', 45000, 'orange'],
            ['Creamy Risotto', 'Main Dish', 55000, 'emerald'],
            ['Schnitzel', 'Main Dish', 60000, 'yellow'],
            ['Fried Cheese', 'Main Dish', 35000, 'purple'],
            ['Mozzarella Bowl', 'Main Dish', 40000, 'red'],
            ['Spaghetti Carbonara', 'Main Dish', 50000, 'orange'],
            ['Ice Tea', 'Drinks', 15000, 'blue'],
            ['Lemonade', 'Drinks', 20000, 'yellow'],
            ['Chocolate Cake', 'Desserts', 30000, 'purple'],
            ['Beef Burger', 'Main Dish', 65000, 'red'],
        ];

        $stmt = $conn->prepare("INSERT INTO pos_products (name, category, price, image_color) VALUES (?, ?, ?, ?)");
        foreach ($products as $p) {
            $stmt->execute($p);
        }
        echo "Dummy products inserted.<br>";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
