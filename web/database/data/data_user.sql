USE unistationary;

SET NAMES utf8mb4;

-- Mat khau cua tat ca user mau: password
INSERT INTO `user` (
    user_id,
    account,
    admin_role,
    password_hash,
    name,
    email,
    phone,
    account_type
) VALUES
(1,  'admin',      1,    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Nguyễn Quản Trị',  'admin@unistationary.com',   '0900000001', 'admin'),
(2,  'staff01',    2,    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Trần Thị Nhân Viên', 'staff01@unistationary.com', '0900000002', 'admin'),
(3,  'customer01', NULL, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Lê Văn An',        'an.le@example.com',         '0912345601', 'customer'),
(4,  'customer02', NULL, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Phạm Thị Bình',    'binh.pham@example.com',     '0912345602', 'customer'),
(5,  'customer03', NULL, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Hoàng Minh Châu',  'chau.hoang@example.com',    '0912345603', 'customer'),
(6,  'customer04', NULL, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Vũ Quốc Dũng',     'dung.vu@example.com',       '0912345604', 'customer'),
(7,  'customer05', NULL, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Đặng Thu Hà',      'ha.dang@example.com',       '0912345605', 'customer'),
(8,  'customer06', NULL, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Bùi Anh Khoa',     'khoa.bui@example.com',      '0912345606', 'customer'),
(9,  'customer07', NULL, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Ngô Mai Linh',     'linh.ngo@example.com',      '0912345607', 'customer'),
(10, 'customer08', NULL, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Đỗ Hoàng Nam',     'nam.do@example.com',        '0912345608', 'customer')
ON DUPLICATE KEY UPDATE
    admin_role = VALUES(admin_role),
    password_hash = VALUES(password_hash),
    name = VALUES(name),
    email = VALUES(email),
    phone = VALUES(phone),
    account_type = VALUES(account_type);
