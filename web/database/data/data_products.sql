
SET NAMES utf8mb4;

USE unistationary;

INSERT INTO product (name, category, price, stock, image_url)
VALUES
-- =========================================
-- 1. PENS (16 PRODUCTS)
-- =========================================
('0.7mm Retractable Blue Ballpoint Pen', 'Pens', 1.50, 120, 'img/product-01.jpg'),
('Hexagonal 2B Wooden Pencil', 'Pens', 1.20, 150, 'img/product-02.jpg'),
('0.5mm Mechanical Drafting Pencil', 'Pens', 3.50, 80, 'img/product-03.jpg'),
('Chisel Tip Fluorescent Highlighter', 'Pens', 2.20, 95, 'img/product-04.jpg'),
('Dry-Erase Bullet Tip Whiteboard Marker', 'Pens', 2.40, 85, 'img/product-05.jpg'),
('Black Gel Ink Pen', 'Pens', 1.80, 100, 'img/product-06.jpg'),
('Red Ballpoint Pen', 'Pens', 1.50, 110, 'img/product-07.jpg'),
('Fine Tip Permanent Marker', 'Pens', 2.80, 75, 'img/product-08.jpg'),
('Pastel Color Highlighter Set', 'Pens', 6.50, 60, 'img/product-09.jpg'),
('Fountain Pen with Ink Cartridge', 'Pens', 8.99, 35, 'img/product-10.jpg'),
('0.38mm Fine Liner Pen', 'Pens', 2.50, 90, 'img/product-11.jpg'),
('Whiteboard Marker Set', 'Pens', 7.99, 50, 'img/product-12.jpg'),
('Metallic Color Gel Pen Set', 'Pens', 9.50, 40, 'img/product-13.jpg'),
('Dual Brush Art Marker', 'Pens', 3.20, 70, 'img/product-14.jpg'),
('Colored Ballpoint Pen Set', 'Pens', 5.99, 65, 'img/product-15.jpg'),
('Black Calligraphy Pen', 'Pens', 4.50, 45, 'img/product-16.jpg'),

-- =========================================
-- 2. NOTEBOOKS (12 PRODUCTS)
-- =========================================
('120-Page College Ruled Notebook', 'Notebooks', 3.99, 70, 'img/product-17.jpg'),
('A5 Twin-Wire Spiral Notebook (200 Pages)', 'Notebooks', 6.50, 60, 'img/product-18.jpg'),
('5-Color Neon Sticky Notes Pad', 'Notebooks', 3.49, 90, 'img/product-19.jpg'),
('A4 Hardcover Ruled Notebook', 'Notebooks', 8.99, 45, 'img/product-20.jpg'),
('A5 Dotted Bullet Journal', 'Notebooks', 7.50, 55, 'img/product-21.jpg'),
('Pocket Size Memo Notebook', 'Notebooks', 2.50, 100, 'img/product-22.jpg'),
('Pastel Cover Composition Notebook', 'Notebooks', 4.99, 75, 'img/product-23.jpg'),
('Weekly Planner Notebook', 'Notebooks', 9.99, 40, 'img/product-24.jpg'),
('Daily Study Planner', 'Notebooks', 8.50, 50, 'img/product-25.jpg'),
('Grid Paper Notebook', 'Notebooks', 5.50, 65, 'img/product-26.jpg'),
('Floral Hardcover Journal', 'Notebooks', 10.99, 30, 'img/product-27.jpg'),
('Mini Sticky Notes Collection', 'Notebooks', 4.20, 85, 'img/product-28.jpg'),

-- =========================================
-- 3. STUDY TOOLS (18 PRODUCTS)
-- =========================================
('Dust-Free Soft White PVC Eraser', 'Study Tools', 1.80, 130, 'img/product-29.jpg'),
('20cm Clear Plastic Straight Ruler', 'Study Tools', 1.60, 110, 'img/product-30.jpg'),
('5mm x 8m Dry Correction Tape Roller', 'Study Tools', 2.99, 75, 'img/product-31.jpg'),
('Zippered Canvas Pencil Case Pouch', 'Study Tools', 8.99, 45, 'img/product-32.jpg'),
('Casio fx-991EX ClassWiz Scientific Calculator', 'Study Tools', 29.99, 30, 'img/product-33.jpg'),
('Compact Handheld Pencil Sharpener', 'Study Tools', 1.40, 140, 'img/product-34.jpg'),
('Geometry Math Set', 'Study Tools', 5.99, 60, 'img/product-35.jpg'),
('透明 Plastic Protractor', 'Study Tools', 1.50, 100, 'img/product-36.jpg'),
('Metal Compass Drawing Tool', 'Study Tools', 3.99, 55, 'img/product-37.jpg'),
('Scientific Calculator with Cover', 'Study Tools', 19.99, 35, 'img/product-38.jpg'),
('Dual Hole Pencil Sharpener', 'Study Tools', 2.20, 90, 'img/product-39.jpg'),
('Correction Pen 8ml', 'Study Tools', 2.50, 80, 'img/product-40.jpg'),
('Colorful Index Divider Tabs', 'Study Tools', 3.50, 75, 'img/product-41.jpg'),
('Transparent Book Cover Set', 'Study Tools', 4.50, 65, 'img/product-42.jpg'),
('Reading Book Stand', 'Study Tools', 12.99, 25, 'img/product-43.jpg'),
('Adjustable Desk Book Holder', 'Study Tools', 15.99, 20, 'img/product-44.jpg'),
('Flash Cards Study Set', 'Study Tools', 4.99, 70, 'img/product-45.jpg'),
('Reusable Learning Whiteboard', 'Study Tools', 6.99, 40, 'img/product-46.jpg'),

-- =========================================
-- 4. OFFICE SUPPLIES (16 PRODUCTS)
-- =========================================
('Rounded-Tip Student Craft Scissors', 'Office Supplies', 3.20, 65, 'img/product-47.jpg'),
('15g Non-Toxic Washable Glue Stick', 'Office Supplies', 1.99, 100, 'img/product-48.jpg'),
('Compact No. 10 Desktop Stapler', 'Office Supplies', 4.99, 55, 'img/product-49.jpg'),
('19mm Black Metal Binder Clips (12-Pack)', 'Office Supplies', 2.50, 85, 'img/product-50.jpg'),
('A4 Document File Folder', 'Office Supplies', 2.99, 90, 'img/product-51.jpg'),
('Colorful Paper Clips Set', 'Office Supplies', 1.80, 120, 'img/product-52.jpg'),
('Desktop Tape Dispenser', 'Office Supplies', 5.99, 40, 'img/product-53.jpg'),
('Clear Adhesive Tape Roll', 'Office Supplies', 1.50, 100, 'img/product-54.jpg'),
('Heavy Duty Hole Puncher', 'Office Supplies', 7.99, 35, 'img/product-55.jpg'),
('Plastic Document Organizer', 'Office Supplies', 9.99, 30, 'img/product-56.jpg'),
('A4 Copy Paper 500 Sheets', 'Office Supplies', 6.99, 80, 'img/product-57.jpg'),
('Mini Desktop Calculator', 'Office Supplies', 8.50, 45, 'img/product-58.jpg'),
('Wooden Desk Organizer', 'Office Supplies', 14.99, 25, 'img/product-59.jpg'),
('Push Pins Color Set', 'Office Supplies', 2.20, 95, 'img/product-60.jpg'),
('Self Adhesive Label Stickers', 'Office Supplies', 3.50, 70, 'img/product-61.jpg'),
('Expandable Document Wallet', 'Office Supplies', 6.50, 40, 'img/product-62.jpg'),

-- =========================================
-- 5. DECOR (18 PRODUCTS)
-- =========================================
('24-Color Soft-Core Colored Pencils Set', 'Decor', 11.99, 40, 'img/product-63.jpg'),
('12-Color Watercolor Paint Pan Set with Brush', 'Decor', 9.99, 35, 'img/product-64.jpg'),
('Pastel Washi Tape Set', 'Decor', 5.99, 60, 'img/product-65.jpg'),
('Decorative Sticker Collection', 'Decor', 3.50, 90, 'img/product-66.jpg'),
('Mini Desk Plant in Ceramic Pot', 'Decor', 8.99, 30, 'img/product-67.jpg'),
('Cute Animal Memo Holder', 'Decor', 4.50, 55, 'img/product-68.jpg'),
('Rainbow Paper Garland', 'Decor', 6.99, 25, 'img/product-69.jpg'),
('Acrylic Desk Photo Frame', 'Decor', 7.50, 35, 'img/product-70.jpg'),
('Pastel Desk Calendar', 'Decor', 8.99, 40, 'img/product-71.jpg'),
('Decorative Paper Clips', 'Decor', 3.99, 75, 'img/product-72.jpg'),
('Colorful Desk Storage Box', 'Decor', 9.50, 30, 'img/product-73.jpg'),
('Mini LED Desk Light', 'Decor', 14.99, 20, 'img/product-74.jpg'),
('Cute Cartoon Pencil Holder', 'Decor', 5.99, 50, 'img/product-75.jpg'),
('Floral Decorative Notebook Set', 'Decor', 12.99, 25, 'img/product-76.jpg'),
('DIY Craft Paper Set', 'Decor', 6.50, 45, 'img/product-77.jpg'),
('Glitter Glue Set', 'Decor', 4.99, 55, 'img/product-78.jpg'),
('Watercolor Brush Set', 'Decor', 7.99, 35, 'img/product-79.jpg'),
('Mini Decorative Desk Clock', 'Decor', 13.99, 20, 'img/product-80.jpg');
