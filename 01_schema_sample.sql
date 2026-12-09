SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS unistationary
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE unistationary;

DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;

CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    status TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    description VARCHAR(500) DEFAULT NULL,
    price DECIMAL(10, 2) UNSIGNED NOT NULL,
    sale_price DECIMAL(10, 2) UNSIGNED DEFAULT NULL,
    stock INT UNSIGNED NOT NULL DEFAULT 50,
    image VARCHAR(255) NOT NULL,
    status TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_products_category
        FOREIGN KEY (category_id) REFERENCES categories(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO categories (id, name) VALUES
(1, 'Pens'),
(2, 'Notebooks'),
(3, 'Study Tools'),
(4, 'Office Supplies'),
(5, 'Decor');

INSERT INTO products (category_id, name, description, price, sale_price, stock, image) VALUES
(1, '0.7mm Retractable Blue Ballpoint Pen', 'Smooth-writing 0.7mm ballpoint pen with quick-drying blue ink and a soft rubber grip for comfortable everyday note-taking.', 1.50, 0.99, 120, 'img/0.7mm Retractable Blue Ballpoint Pen.jpeg'),
(1, 'Hexagonal 2B Wooden Pencil', 'Natural wood 2B graphite pencil with a break-resistant core, ideal for writing, sketching, and shading multiple-choice exam sheets.', 1.20, 0.85, 150, 'img/Hexagonal 2B Wooden Pencil.jpg'),
(1, '0.5mm Mechanical Drafting Pencil', 'Precision 0.5mm mechanical pencil featuring a sturdy metal tip sleeve that stabilizes lead for neat writing and technical drawing.', 3.50, 2.79, 80, 'img/0.5mm Mechanical Drafting Pencil0.5mm Mechanical Drafting Pencil.jpg'),
(1, 'Chisel Tip Fluorescent Highlighter', '4mm chisel-tip highlighter delivering vibrant translucent color to emphasize key study notes without smudging printed text.', 2.20, 1.69, 95, 'img/Chisel Tip Fluorescent Highlighter.jpg'),
(1, 'Dry-Erase Bullet Tip Whiteboard Marker', 'Bold bullet-tip whiteboard marker with low-odor ink that wipes off cleanly with a dry cloth without leaving ghosting stains.', 2.40, 1.89, 85, 'img/Dry-Erase Bullet Tip Whiteboard Marker.jpg'),
(2, '120-Page College Ruled Notebook', '120-page lined notebook with smooth, high-opacity cream paper that reduces eye strain and prevents ink bleed-through.', 3.99, 2.99, 70, 'img/120-Page College Ruled Notebook.jpg'),
(2, 'A5 Twin-Wire Spiral Notebook (200 Pages)', 'Hardcover A5 spiral-bound notebook that folds flat 360 degrees, protecting inner pages during daily backpack carry.', 6.50, 4.99, 60, 'img/A5 Twin-Wire Spiral Notebook (200 Pages).jpg'),
(2, '5-Color Neon Sticky Notes Pad', 'Assorted bright self-adhesive note pads for color-coding study schedules and reminders, peeling off cleanly without sticky residue.', 3.49, 2.69, 90, 'img/5-Color Neon Sticky Notes Pad.jpg'),
(3, 'Dust-Free Soft White PVC Eraser', 'Soft PVC eraser that cleanly removes dark graphite marks without tearing paper, rolling residue together for easy cleanup.', 1.80, 1.29, 130, 'img/Dust-Free Soft White PVC Eraser.jpg'),
(3, '20cm Clear Plastic Straight Ruler', 'Durable transparent 20cm acrylic ruler with fade-resistant millimeter and centimeter markings for accurate measuring and underlining.', 1.60, 1.19, 110, 'img/20cm Clear Plastic Straight Ruler.jpg'),
(3, '5mm x 8m Dry Correction Tape Roller', 'Smooth-gliding 8-meter dry correction tape that adheres flat to paper and allows instant rewriting with zero drying time.', 2.99, 2.29, 75, 'img/5mm x 8m Dry Correction Tape Roller.jpg'),
(3, 'Zippered Canvas Pencil Case Pouch', 'Lightweight, durable canvas pencil pouch with a spacious compartment holding a scientific calculator, 20cm ruler, and over 20 pens.', 8.99, 6.99, 45, 'img/Zippered Canvas Pencil Case Pouch.jpg'),
(3, 'Casio fx-991EX ClassWiz Scientific Calculator', 'High-resolution LCD scientific calculator featuring 552 functions for equations, matrices, calculus, and statistical analysis.', 29.99, 24.50, 30, 'img/Casio fx-991EX ClassWiz Scientific Calculator.jpg'),
(3, 'Compact Handheld Pencil Sharpener', 'Pocket-sized plastic pencil sharpener fitted with a precision steel blade for quick, effortless sharpening with minimal lead breakage.', 1.40, 0.99, 140, 'img/Compact Handheld Pencil Sharpener.jpg'),
(4, 'Rounded-Tip Student Craft Scissors', 'Sharp stainless steel paper scissors designed with safe rounded tips and ergonomic plastic handles for comfortable cutting.', 3.20, 2.49, 65, 'img/Rounded-Tip Student Craft Scissors.jpg'),
(4, '15g Non-Toxic Washable Glue Stick', 'Twist-up solid glue stick that bonds paper smoothly without wrinkling, mess, or harsh chemical odors.', 1.99, 1.49, 100, 'img/15g Non-Toxic Washable Glue Stick.jpg'),
(4, 'Compact No. 10 Desktop Stapler', 'Sturdy plastic-cased metal stapler with a smooth spring mechanism capable of binding up to 15 sheets of standard paper.', 4.99, 3.89, 55, 'img/Compact No. 10 Desktop Stapler.jpg'),
(4, '19mm Black Metal Binder Clips (12-Pack)', 'Rust-resistant tempered steel binder clips providing a strong grip to keep loose handouts and study packets neatly secured.', 2.50, 1.95, 85, 'img/19mm Black Metal Binder Clips (12-Pack).jpg'),
(5, '24-Color Soft-Core Colored Pencils Set', 'Set of 24 richly pigmented colored pencils with smooth, blendable cores ideal for art projects, shading, and mind mapping.', 11.99, 9.49, 40, 'img/24-Color Soft-Core Colored Pencils Set.jpg'),
(5, '12-Color Watercolor Paint Pan Set with Brush', 'Fast-dissolving solid watercolor cakes with vibrant coverage and a built-in mixing palette lid, complete with a paintbrush.', 9.99, 7.99, 35, 'img/12-Color Watercolor Paint Pan Set with Brush.jpg');
