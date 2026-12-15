SET NAMES utf8mb4;

USE unistationary;

INSERT INTO product (name, category, price, stock, image_url)
VALUES
-- =========================================
-- 1. PENS (16 PRODUCTS)
-- =========================================
('0.7mm Retractable Blue Ballpoint Pen', 'Pens', 38000, 120, 'img/Pens/0.7mm Retractable Blue Ballpoint Pen.jpg'),
('Hexagonal 2B Wooden Pencil', 'Pens', 30000, 150, 'img/Pens/Hexagonal 2B Wooden Pencil.jpg'),
('0.5mm Mechanical Drafting Pencil', 'Pens', 88000, 80, 'img/Pens/0.5mm Mechanical Drafting Pencil.jpg'),
('Chisel Tip Fluorescent Highlighter', 'Pens', 55000, 95, 'img/Pens/Chisel Tip Fluorescent Highlighter.jpg'),
('Dry-Erase Bullet Tip Whiteboard Marker', 'Pens', 60000, 85, 'img/Pens/Dry-Erase Bullet Tip Whiteboard Marker.jpg'),
('Black Gel Ink Pen', 'Pens', 45000, 100, 'img/Pens/Black Gel Ink Pen.jpg'),
('Red Ballpoint Pen', 'Pens', 38000, 110, 'img/Pens/Red Ballpoint Pen.jpg'),
('Fine Tip Permanent Marker', 'Pens', 70000, 75, 'img/Pens/Fine Tip Permanent Marker.jpg'),
('Pastel Color Highlighter Set', 'Pens', 163000, 60, 'img/Pens/Pastel Color Highlighter Set.jpg'),
('Fountain Pen with Ink Cartridge', 'Pens', 225000, 35, 'img/Pens/Fountain Pen with Ink Cartridge.jpg'),
('0.38mm Fine Liner Pen', 'Pens', 63000, 90, 'img/Pens/0.38mm Fine Liner Pen.jpg'),
('Whiteboard Marker Set', 'Pens', 200000, 50, 'img/Pens/Whiteboard Marker Set.jpg'),
('Metallic Color Gel Pen Set', 'Pens', 238000, 40, 'img/Pens/Metallic Color Gel Pen Set.jpg'),
('Dual Brush Art Marker', 'Pens', 80000, 70, 'img/Pens/Dual Brush Art Marker.jpg'),
('Colored Ballpoint Pen Set', 'Pens', 150000, 65, 'img/Pens/Colored Ballpoint Pen Set.jpg'),
('Black Calligraphy Pen', 'Pens', 113000, 45, 'img/Pens/Black Calligraphy Pen.png'),

-- =========================================
-- 2. NOTEBOOKS (12 PRODUCTS)
-- =========================================
('120-Page College Ruled Notebook', 'Notebooks', 100000, 70, 'img/Notebooks/120-Page College Ruled Notebook.jpg'),
('A5 Twin-Wire Spiral Notebook (200 Pages)', 'Notebooks', 163000, 60, 'img/Notebooks/A5 Twin-Wire Spiral Notebook (200 Pages).jpg'),
('5-Color Neon Sticky Notes Pad', 'Notebooks', 87000, 90, 'img/Notebooks/5-Color Neon Sticky Notes Pad.jpg'),
('A4 Hardcover Ruled Notebook', 'Notebooks', 225000, 45, 'img/Notebooks/A4 Hardcover Ruled Notebook.jpg'),
('A5 Dotted Bullet Journal', 'Notebooks', 188000, 55, 'img/Notebooks/A5 Dotted Bullet Journal.jpg'),
('Pocket Size Memo Notebook', 'Notebooks', 63000, 100, 'img/Notebooks/Pocket Size Memo Notebook.jpg'),
('Pastel Cover Composition Notebook', 'Notebooks', 125000, 75, 'img/Notebooks/Pastel Cover Composition Notebook.jpg'),
('Weekly Planner Notebook', 'Notebooks', 250000, 40, 'img/Notebooks/Weekly Planner Notebook.jpg'),
('Daily Study Planner', 'Notebooks', 213000, 50, 'img/Notebooks/Daily Study Planner.jpg'),
('Grid Paper Notebook', 'Notebooks', 138000, 65, 'img/Notebooks/Grid Paper Notebook.jpg'),
('Floral Hardcover Journal', 'Notebooks', 275000, 30, 'img/Notebooks/Floral Hardcover Journal.jpg'),
('Mini Sticky Notes Collection', 'Notebooks', 105000, 85, 'img/Notebooks/Mini Sticky Notes Collection.jpg'),

-- =========================================
-- 3. STUDY TOOLS (18 PRODUCTS)
-- =========================================
('Dust-Free Soft White PVC Eraser', 'Study Tools', 45000, 130, 'img/Study Tools/Dust-Free Soft White PVC Eraser.jpg'),
('20cm Clear Plastic Straight Ruler', 'Study Tools', 40000, 110, 'img/Study Tools/20cm Clear Plastic Straight Ruler.jpg'),
('5mm x 8m Dry Correction Tape Roller', 'Study Tools', 75000, 75, 'img/Study Tools/5mm x 8m Dry Correction Tape Roller.jpg'),
('Zippered Canvas Pencil Case Pouch', 'Study Tools', 225000, 45, 'img/Study Tools/Zippered Canvas Pencil Case Pouch.jpg'),
('Casio fx-991EX ClassWiz Scientific Calculator', 'Study Tools', 750000, 30, 'img/Study Tools/Casio fx-991EX ClassWiz Scientific Calculator.jpg'),
('Compact Handheld Pencil Sharpener', 'Study Tools', 35000, 140, 'img/Study Tools/Compact Handheld Pencil Sharpener.jpg'),
('Geometry Math Set', 'Study Tools', 150000, 60, 'img/Study Tools/Geometry Math Set.jpg'),
('Plastic Protractor', 'Study Tools', 38000, 100, 'img/Study Tools/Plastic Protractor.jpg'),
('Metal Compass Drawing Tool', 'Study Tools', 100000, 55, 'img/Study Tools/Metal Compass Drawing Tool.jpg'),
('Scientific Calculator with Cover', 'Study Tools', 500000, 35, 'img/Study Tools/Scientific Calculator with Cover.jpg'),
('Dual Hole Pencil Sharpener', 'Study Tools', 55000, 90, 'img/Study Tools/Dual Hole Pencil Sharpener.jpg'),
('Correction Pen 8ml', 'Study Tools', 63000, 80, 'img/Study Tools/Correction Pen 8ml.jpg'),
('Colorful Index Divider Tabs', 'Study Tools', 88000, 75, 'img/Study Tools/Colorful Index Divider Tabs.jpg'),
('Transparent Book Cover Set', 'Study Tools', 113000, 65, 'img/Study Tools/Transparent Book Cover Set.jpg'),
('Reading Book Stand', 'Study Tools', 325000, 25, 'img/Study Tools/Reading Book Stand.jpg'),
('Adjustable Desk Book Holder', 'Study Tools', 400000, 20, 'img/Study Tools/Adjustable Desk Book Holder.jpg'),
('Flash Cards Study Set', 'Study Tools', 125000, 70, 'img/Study Tools/Flash Cards Study Set.jpg'),
('Reusable Learning Whiteboard', 'Study Tools', 175000, 40, 'img/Study Tools/Reusable Learning Whiteboard.jpg'),

-- =========================================
-- 4. OFFICE SUPPLIES (16 PRODUCTS)
-- =========================================
('Rounded-Tip Student Craft Scissors', 'Office Supplies', 80000, 65, 'img/Office Supplies/Rounded-Tip Student Craft Scissors.jpg'),
('15g Non-Toxic Washable Glue Stick', 'Office Supplies', 50000, 100, 'img/Office Supplies/15g Non-Toxic Washable Glue Stick.jpg'),
('Compact No. 10 Desktop Stapler', 'Office Supplies', 125000, 55, 'img/Office Supplies/Compact No. 10 Desktop Stapler.jpg'),
('19mm Black Metal Binder Clips (12-Pack)', 'Office Supplies', 63000, 85, 'img/Office Supplies/19mm Black Metal Binder Clips (12-Pack).jpg'),
('A4 Document File Folder', 'Office Supplies', 75000, 90, 'img/Office Supplies/A4 Document File Folder.jpg'),
('Colorful Paper Clips Set', 'Office Supplies', 45000, 120, 'img/Office Supplies/Colorful Paper Clips Set.jpg'),
('Desktop Tape Dispenser', 'Office Supplies', 150000, 40, 'img/Office Supplies/Desktop Tape Dispenser.jpg'),
('Clear Adhesive Tape Roll', 'Office Supplies', 38000, 100, 'img/Office Supplies/Clear Adhesive Tape Roll.jpg'),
('Heavy Duty Hole Puncher', 'Office Supplies', 200000, 35, 'img/Office Supplies/Heavy Duty Hole Puncher.jpg'),
('Plastic Document Organizer', 'Office Supplies', 250000, 30, 'img/Office Supplies/Plastic Document Organizer.jpg'),
('A4 Copy Paper 500 Sheets', 'Office Supplies', 175000, 80, 'img/Office Supplies/A4 Copy Paper 500 Sheets.jpg'),
('Mini Desktop Calculator', 'Office Supplies', 213000, 45, 'img/Office Supplies/Mini Desktop Calculator.jpg'),
('Wooden Desk Organizer', 'Office Supplies', 375000, 25, 'img/Office Supplies/Wooden Desk Organizer.jpg'),
('Push Pins Color Set', 'Office Supplies', 55000, 95, 'img/Office Supplies/Push Pins Color Set.jpg'),
('Self Adhesive Label Stickers', 'Office Supplies', 88000, 70, 'img/Office Supplies/Self Adhesive Label Stickers.jpg'),
('Expandable Document Wallet', 'Office Supplies', 163000, 40, 'img/Office Supplies/Expandable Document Wallet.jpg'),

-- =========================================
-- 5. DECOR (18 PRODUCTS)
-- =========================================
('24-Color Soft-Core Colored Pencils Set', 'Decor', 300000, 40, 'img/Decor/24-Color Soft-Core Colored Pencils Set.jpg'),
('12-Color Watercolor Paint Pan Set with Brush', 'Decor', 250000, 35, 'img/Decor/12-Color Watercolor Paint Pan Set with Brush.jpg'),
('Pastel Washi Tape Set', 'Decor', 150000, 60, 'img/Decor/Pastel Washi Tape Set.jpg'),
('Decorative Sticker Collection', 'Decor', 88000, 90, 'img/Decor/Decorative Sticker Collection.jpg'),
('Mini Desk Plant in Ceramic Pot', 'Decor', 225000, 30, 'img/Decor/Mini Desk Plant in Ceramic Pot.jpg'),
('Cute Animal Memo Holder', 'Decor', 113000, 55, 'img/Decor/Cute Animal Memo Holder.jpg'),
('Rainbow Paper Garland', 'Decor', 175000, 25, 'img/Decor/Rainbow Paper Garland.jpg'),
('Acrylic Desk Photo Frame', 'Decor', 188000, 35, 'img/Decor/Acrylic Desk Photo Frame.jpg'),
('Pastel Desk Calendar', 'Decor', 225000, 40, 'img/Decor/Pastel Desk Calendar.jpg'),
('Decorative Paper Clips', 'Decor', 100000, 75, 'img/Decor/Decorative Paper Clips.jpg'),
('Colorful Desk Storage Box', 'Decor', 238000, 30, 'img/Decor/Colorful Desk Storage Box.jpg'),
('Mini LED Desk Light', 'Decor', 375000, 20, 'img/Decor/Mini LED Desk Light.jpg'),
('Cute Cartoon Pencil Holder', 'Decor', 150000, 50, 'img/Decor/Cute Cartoon Pencil Holder.jpg'),
('Floral Decorative Notebook Set', 'Decor', 325000, 25, 'img/Decor/Floral Decorative Notebook Set.jpg'),
('DIY Craft Paper Set', 'Decor', 163000, 45, 'img/Decor/DIY Craft Paper Set.jpg'),
('Glitter Glue Set', 'Decor', 125000, 55, 'img/Decor/Glitter Glue Set.jpg'),
('Watercolor Brush Set', 'Decor', 200000, 35, 'img/Decor/Watercolor Brush Set.jpg'),
('Mini Decorative Desk Clock', 'Decor', 350000, 20, 'img/Decor/Mini Decorative Desk Clock.jpg');
