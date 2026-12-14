SET NAMES utf8mb4;

USE unistationary;

INSERT INTO product (name, category, price, stock, image_url)
VALUES
-- =========================================
-- 1. PENS (16 PRODUCTS)
-- =========================================
('0.7mm Retractable Blue Ballpoint Pen', 'Pens', 38000, 120, 'img/Pens/product-01.jpg'),
('Hexagonal 2B Wooden Pencil', 'Pens', 30000, 150, 'img/Pens/product-02.jpg'),
('0.5mm Mechanical Drafting Pencil', 'Pens', 88000, 80, 'img/Pens/product-03.jpg'),
('Chisel Tip Fluorescent Highlighter', 'Pens', 55000, 95, 'img/Pens/product-04.jpg'),
('Dry-Erase Bullet Tip Whiteboard Marker', 'Pens', 60000, 85, 'img/Pens/product-05.jpg'),
('Black Gel Ink Pen', 'Pens', 45000, 100, 'img/Pens/product-06.jpg'),
('Red Ballpoint Pen', 'Pens', 38000, 110, 'img/Pens/product-07.jpg'),
('Fine Tip Permanent Marker', 'Pens', 70000, 75, 'img/Pens/product-08.jpg'),
('Pastel Color Highlighter Set', 'Pens', 163000, 60, 'img/Pens/product-09.jpg'),
('Fountain Pen with Ink Cartridge', 'Pens', 225000, 35, 'img/Pens/product-10.jpg'),
('0.38mm Fine Liner Pen', 'Pens', 63000, 90, 'img/Pens/product-11.jpg'),
('Whiteboard Marker Set', 'Pens', 200000, 50, 'img/Pens/product-12.jpg'),
('Metallic Color Gel Pen Set', 'Pens', 238000, 40, 'img/Pens/product-13.jpg'),
('Dual Brush Art Marker', 'Pens', 80000, 70, 'img/Pens/product-14.jpg'),
('Colored Ballpoint Pen Set', 'Pens', 150000, 65, 'img/Pens/product-15.jpg'),
('Black Calligraphy Pen', 'Pens', 113000, 45, 'img/Pens/product-16.jpg'),

-- =========================================
-- 2. NOTEBOOKS (12 PRODUCTS)
-- =========================================
('120-Page College Ruled Notebook', 'Notebooks', 100000, 70, 'img/Notebooks/product-17.jpg'),
('A5 Twin-Wire Spiral Notebook (200 Pages)', 'Notebooks', 163000, 60, 'img/Notebooks/product-18.jpg'),
('5-Color Neon Sticky Notes Pad', 'Notebooks', 87000, 90, 'img/Notebooks/product-19.jpg'),
('A4 Hardcover Ruled Notebook', 'Notebooks', 225000, 45, 'img/Notebooks/product-20.jpg'),
('A5 Dotted Bullet Journal', 'Notebooks', 188000, 55, 'img/Notebooks/product-21.jpg'),
('Pocket Size Memo Notebook', 'Notebooks', 63000, 100, 'img/Notebooks/product-22.jpg'),
('Pastel Cover Composition Notebook', 'Notebooks', 125000, 75, 'img/Notebooks/product-23.jpg'),
('Weekly Planner Notebook', 'Notebooks', 250000, 40, 'img/Notebooks/product-24.jpg'),
('Daily Study Planner', 'Notebooks', 213000, 50, 'img/Notebooks/product-25.jpg'),
('Grid Paper Notebook', 'Notebooks', 138000, 65, 'img/Notebooks/product-26.jpg'),
('Floral Hardcover Journal', 'Notebooks', 275000, 30, 'img/Notebooks/product-27.jpg'),
('Mini Sticky Notes Collection', 'Notebooks', 105000, 85, 'img/Notebooks/product-28.jpg'),

-- =========================================
-- 3. STUDY TOOLS (18 PRODUCTS)
-- =========================================
('Dust-Free Soft White PVC Eraser', 'Study Tools', 45000, 130, 'img/Study Tools/product-29.jpg'),
('20cm Clear Plastic Straight Ruler', 'Study Tools', 40000, 110, 'img/Study Tools/product-30.jpg'),
('5mm x 8m Dry Correction Tape Roller', 'Study Tools', 75000, 75, 'img/Study Tools/product-31.jpg'),
('Zippered Canvas Pencil Case Pouch', 'Study Tools', 225000, 45, 'img/Study Tools/product-32.jpg'),
('Casio fx-991EX ClassWiz Scientific Calculator', 'Study Tools', 750000, 30, 'img/Study Tools/product-33.jpg'),
('Compact Handheld Pencil Sharpener', 'Study Tools', 35000, 140, 'img/Study Tools/product-34.jpg'),
('Geometry Math Set', 'Study Tools', 150000, 60, 'img/Study Tools/product-35.jpg'),
('透明 Plastic Protractor', 'Study Tools', 38000, 100, 'img/Study Tools/product-36.jpg'),
('Metal Compass Drawing Tool', 'Study Tools', 100000, 55, 'img/Study Tools/product-37.jpg'),
('Scientific Calculator with Cover', 'Study Tools', 500000, 35, 'img/Study Tools/product-38.jpg'),
('Dual Hole Pencil Sharpener', 'Study Tools', 55000, 90, 'img/Study Tools/product-39.jpg'),
('Correction Pen 8ml', 'Study Tools', 63000, 80, 'img/Study Tools/product-40.jpg'),
('Colorful Index Divider Tabs', 'Study Tools', 88000, 75, 'img/Study Tools/product-41.jpg'),
('Transparent Book Cover Set', 'Study Tools', 113000, 65, 'img/Study Tools/product-42.jpg'),
('Reading Book Stand', 'Study Tools', 325000, 25, 'img/Study Tools/product-43.jpg'),
('Adjustable Desk Book Holder', 'Study Tools', 400000, 20, 'img/Study Tools/product-44.jpg'),
('Flash Cards Study Set', 'Study Tools', 125000, 70, 'img/Study Tools/product-45.jpg'),
('Reusable Learning Whiteboard', 'Study Tools', 175000, 40, 'img/Study Tools/product-46.jpg'),

-- =========================================
-- 4. OFFICE SUPPLIES (16 PRODUCTS)
-- =========================================
('Rounded-Tip Student Craft Scissors', 'Office Supplies', 80000, 65, 'img/Office Supplies/product-47.jpg'),
('15g Non-Toxic Washable Glue Stick', 'Office Supplies', 50000, 100, 'img/Office Supplies/product-48.jpg'),
('Compact No. 10 Desktop Stapler', 'Office Supplies', 125000, 55, 'img/Office Supplies/product-49.jpg'),
('19mm Black Metal Binder Clips (12-Pack)', 'Office Supplies', 63000, 85, 'img/Office Supplies/product-50.jpg'),
('A4 Document File Folder', 'Office Supplies', 75000, 90, 'img/Office Supplies/product-51.jpg'),
('Colorful Paper Clips Set', 'Office Supplies', 45000, 120, 'img/Office Supplies/product-52.jpg'),
('Desktop Tape Dispenser', 'Office Supplies', 150000, 40, 'img/Office Supplies/product-53.jpg'),
('Clear Adhesive Tape Roll', 'Office Supplies', 38000, 100, 'img/Office Supplies/product-54.jpg'),
('Heavy Duty Hole Puncher', 'Office Supplies', 200000, 35, 'img/Office Supplies/product-55.jpg'),
('Plastic Document Organizer', 'Office Supplies', 250000, 30, 'img/Office Supplies/product-56.jpg'),
('A4 Copy Paper 500 Sheets', 'Office Supplies', 175000, 80, 'img/Office Supplies/product-57.jpg'),
('Mini Desktop Calculator', 'Office Supplies', 213000, 45, 'img/Office Supplies/product-58.jpg'),
('Wooden Desk Organizer', 'Office Supplies', 375000, 25, 'img/Office Supplies/product-59.jpg'),
('Push Pins Color Set', 'Office Supplies', 55000, 95, 'img/Office Supplies/product-60.jpg'),
('Self Adhesive Label Stickers', 'Office Supplies', 88000, 70, 'img/Office Supplies/product-61.jpg'),
('Expandable Document Wallet', 'Office Supplies', 163000, 40, 'img/Office Supplies/product-62.jpg'),

-- =========================================
-- 5. DECOR (18 PRODUCTS)
-- =========================================
('24-Color Soft-Core Colored Pencils Set', 'Decor', 300000, 40, 'img/Decor/product-63.jpg'),
('12-Color Watercolor Paint Pan Set with Brush', 'Decor', 250000, 35, 'img/Decor/product-64.jpg'),
('Pastel Washi Tape Set', 'Decor', 150000, 60, 'img/Decor/product-65.jpg'),
('Decorative Sticker Collection', 'Decor', 88000, 90, 'img/Decor/product-66.jpg'),
('Mini Desk Plant in Ceramic Pot', 'Decor', 225000, 30, 'img/Decor/product-67.jpg'),
('Cute Animal Memo Holder', 'Decor', 113000, 55, 'img/Decor/product-68.jpg'),
('Rainbow Paper Garland', 'Decor', 175000, 25, 'img/Decor/product-69.jpg'),
('Acrylic Desk Photo Frame', 'Decor', 188000, 35, 'img/Decor/product-70.jpg'),
('Pastel Desk Calendar', 'Decor', 225000, 40, 'img/Decor/product-71.jpg'),
('Decorative Paper Clips', 'Decor', 100000, 75, 'img/Decor/product-72.jpg'),
('Colorful Desk Storage Box', 'Decor', 238000, 30, 'img/Decor/product-73.jpg'),
('Mini LED Desk Light', 'Decor', 375000, 20, 'img/Decor/product-74.jpg'),
('Cute Cartoon Pencil Holder', 'Decor', 150000, 50, 'img/Decor/product-75.jpg'),
('Floral Decorative Notebook Set', 'Decor', 325000, 25, 'img/Decor/product-76.jpg'),
('DIY Craft Paper Set', 'Decor', 163000, 45, 'img/Decor/product-77.jpg'),
('Glitter Glue Set', 'Decor', 125000, 55, 'img/Decor/product-78.jpg'),
('Watercolor Brush Set', 'Decor', 200000, 35, 'img/Decor/product-79.jpg'),
('Mini Decorative Desk Clock', 'Decor', 350000, 20, 'img/Decor/product-80.jpg');
