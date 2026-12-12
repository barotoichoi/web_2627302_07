USE unistationary;

SET NAMES utf8mb4;

-- Bang admin tham chieu bang user, nen can user kieu 'admin' truoc.
-- user 1, 2 da co trong data_user.sql; them 3 user admin moi (11, 12, 13).
-- Mat khau: password
INSERT INTO `user` (
    user_id, account, admin_role, password_hash, name, email, phone, account_type
) VALUES
(11, 'admin02', 1, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Phan Văn Quân',  'admin02@unistationary.com', '0900000011', 'admin'),
(12, 'admin03', 2, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Lý Thị Hạnh',    'admin03@unistationary.com', '0900000012', 'admin'),
(13, 'admin04', 2, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Trương Gia Bảo', 'admin04@unistationary.com', '0900000013', 'admin')
ON DUPLICATE KEY UPDATE
    admin_role = VALUES(admin_role),
    password_hash = VALUES(password_hash),
    name = VALUES(name),
    email = VALUES(email),
    phone = VALUES(phone),
    account_type = VALUES(account_type);

-- 5 admin
INSERT INTO `admin` (admin_id, user_id) VALUES
(1, 1),
(2, 2),
(3, 11),
(4, 12),
(5, 13)
ON DUPLICATE KEY UPDATE
    user_id = VALUES(user_id);
