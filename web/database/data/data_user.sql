USE unistationary;

SET NAMES utf8mb4;

-- Mat khau cua tat ca user mau: 123456
INSERT INTO `user` (
    user_id,
    account,
    password_hash,
    name,
    email,
    phone,
    account_type
) VALUES
(1,  'admin1',        '1234567', 'Nguyễn Quản Trị',    'admin@unistationary.com',   '0900000001', 'admin'),
(2,  'admin2',        '123456', 'Trần Thị Nhân Viên', 'staff01@unistationary.com', '0900000002', 'admin'),
(3,  'levanan',       '123456', 'Lê Văn An',          'an.le@example.com',         '0912345601', 'customer'),
(4,  'phamthibinh',   '123456', 'Phạm Thị Bình',      'binh.pham@example.com',     '0912345602', 'customer'),
(5,  'hoangminhchau', '123456', 'Hoàng Minh Châu',    'chau.hoang@example.com',    '0912345603', 'customer'),
(6,  'vunquocdung',   '123456', 'Vũ Quốc Dũng',       'dung.vu@example.com',       '0912345604', 'customer'),
(7,  'dangthuha',     '123456', 'Đặng Thu Hà',        'ha.dang@example.com',       '0912345605', 'customer'),
(8,  'buianhkhoa',    '123456', 'Bùi Anh Khoa',       'khoa.bui@example.com',      '0912345606', 'customer'),
(9,  'ngomailinh',    '123456', 'Ngô Mai Linh',       'linh.ngo@example.com',      '0912345607', 'customer'),
(10, 'dohoangnam',    '123456', 'Đỗ Hoàng Nam',       'nam.do@example.com',        '0912345608', 'customer')
ON DUPLICATE KEY UPDATE
    password_hash = VALUES(password_hash),
    name = VALUES(name),
    email = VALUES(email),
    phone = VALUES(phone),
    account_type = VALUES(account_type);
