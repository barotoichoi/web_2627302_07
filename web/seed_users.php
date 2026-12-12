
<?php
require_once __DIR__ . '/connect.php';

// Bat dau transaction de tranh du lieu bi them dang do
$conn->begin_transaction();

try {

    // =====================================
    // 1. TAO TAI KHOAN ADMIN
    // =====================================
    $adminAccount = "admin01";

    $stmt = $conn->prepare(
        "SELECT user_id FROM `user` WHERE account = ?"
    );
    $stmt->bind_param("s", $adminAccount);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        $adminId = $row['user_id'];
    } else {
        $passwordHash = password_hash("Admin@123", PASSWORD_DEFAULT);
        $adminRole = 1;
        $name = "Administrator";
        $email = "admin@unistationary.com";
        $phone = "0900000001";
        $type = "admin";

        $stmt = $conn->prepare(
            "INSERT INTO `user`
            (account, admin_role, password_hash, name, email, phone, account_type)
            VALUES (?, ?, ?, ?, ?, ?, ?)"
        );

        $stmt->bind_param(
            "sisssss",
            $adminAccount,
            $adminRole,
            $passwordHash,
            $name,
            $email,
            $phone,
            $type
        );

        $stmt->execute();
        $adminId = $conn->insert_id;
    }

    // Tao ho so admin neu chua co
    $stmt = $conn->prepare(
        "SELECT admin_id FROM admin WHERE user_id = ?"
    );
    $stmt->bind_param("i", $adminId);
    $stmt->execute();

    if ($stmt->get_result()->num_rows == 0) {
        $stmt = $conn->prepare(
            "INSERT INTO admin (user_id) VALUES (?)"
        );
        $stmt->bind_param("i", $adminId);
        $stmt->execute();
    }


    // =====================================
    // 2. TAO TAI KHOAN CUSTOMER
    // =====================================
    $customerAccount = "customer01";

    $stmt = $conn->prepare(
        "SELECT user_id FROM `user` WHERE account = ?"
    );
    $stmt->bind_param("s", $customerAccount);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        $customerUserId = $row['user_id'];
    } else {
        $passwordHash = password_hash("Customer@123", PASSWORD_DEFAULT);
        $adminRole = 0;
        $name = "Nguyen Van A";
        $email = "customer@unistationary.com";
        $phone = "0900000002";
        $type = "customer";

        $stmt = $conn->prepare(
            "INSERT INTO `user`
            (account, admin_role, password_hash, name, email, phone, account_type)
            VALUES (?, ?, ?, ?, ?, ?, ?)"
        );

        $stmt->bind_param(
            "sisssss",
            $customerAccount,
            $adminRole,
            $passwordHash,
            $name,
            $email,
            $phone,
            $type
        );

        $stmt->execute();
        $customerUserId = $conn->insert_id;
    }

    // Tao ho so customer neu chua co
    $stmt = $conn->prepare(
        "SELECT customer_id FROM customer WHERE user_id = ?"
    );
    $stmt->bind_param("i", $customerUserId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        $customerId = $row['customer_id'];
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO customer (user_id, loyalty_points)
             VALUES (?, 100)"
        );
        $stmt->bind_param("i", $customerUserId);
        $stmt->execute();
        $customerId = $conn->insert_id;
    }


    // =====================================
    // 3. TAO DIA CHI MAU
    // =====================================
    $street = "123 Nguyen Trai";

    $stmt = $conn->prepare(
        "SELECT address_id FROM address
         WHERE customer_id = ? AND street_address = ?"
    );
    $stmt->bind_param("is", $customerId, $street);
    $stmt->execute();

    if ($stmt->get_result()->num_rows == 0) {
        $recipient = "Nguyen Van A";
        $recipientPhone = "0900000002";
        $ward = "Phuong Ben Thanh";
        $city = "Ho Chi Minh";
        $district = "Quan 1";
        $isDefault = 1;

        $stmt = $conn->prepare(
            "INSERT INTO address
            (customer_id, recipient_name, recipient_phone,
             street_address, ward, city, district, is_default)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );

        $stmt->bind_param(
            "issssssi",
            $customerId,
            $recipient,
            $recipientPhone,
            $street,
            $ward,
            $city,
            $district,
            $isDefault
        );

        $stmt->execute();
    }


    // =====================================
    // 4. TAO GIAO DICH DIEM MAU
    // =====================================
    $description = "Diem thuong khoi tao tai khoan";

    $stmt = $conn->prepare(
        "SELECT transaction_id FROM point_transaction
         WHERE customer_id = ? AND description = ?"
    );
    $stmt->bind_param("is", $customerId, $description);
    $stmt->execute();

    if ($stmt->get_result()->num_rows == 0) {
        $points = 100;
        $balanceAfter = 100;
        $orderId = null;

        $stmt = $conn->prepare(
            "INSERT INTO point_transaction
            (customer_id, order_id, points, balance_after, description)
            VALUES (?, ?, ?, ?, ?)"
        );

        $stmt->bind_param(
            "iiiis",
            $customerId,
            $orderId,
            $points,
            $balanceAfter,
            $description
        );

        $stmt->execute();
    }

    // Hoan tat
    $conn->commit();

    echo "<h2 style='color:green'>Them du lieu mau thanh cong!</h2>";
    echo "<p>Admin: admin01</p>";
    echo "<p>Customer: customer01</p>";
    echo "<p>Customer ID: " . $customerId . "</p>";

} catch (Exception $e) {
    $conn->rollback();
    echo "<h2 style='color:red'>Co loi xay ra!</h2>";
    echo $e->getMessage();
}
?>
