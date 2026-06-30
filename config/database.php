<?php
class Database {
    private static $pdo = null;

    public static function getPDO() {
        if (self::$pdo === null) {
            try {
                $dbDir = dirname(__DIR__) . '/database';
                if (!is_dir($dbDir)) {
                    mkdir($dbDir, 0777, true);
                }
                
                $dbPath = $dbDir . '/fix_and_go.db';
                $isNew = !file_exists($dbPath);

                self::$pdo = new PDO("sqlite:" . $dbPath);
                self::$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                self::$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

                if ($isNew) {
                    self::initializeDatabase();
                }
            } catch (PDOException $e) {
                die("Database connection failed: " . $e->getMessage());
            }
        }
        return self::$pdo;
    }

    private static function initializeDatabase() {
        $db = self::$pdo;

        // Create Users Table
        $db->exec("CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            email TEXT UNIQUE NOT NULL,
            password TEXT NOT NULL,
            role TEXT CHECK(role IN ('admin', 'customer', 'cleaner')) NOT NULL,
            api_key TEXT UNIQUE,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        // Create Services Table
        $db->exec("CREATE TABLE IF NOT EXISTS services (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            description TEXT NOT NULL,
            price REAL NOT NULL,
            duration TEXT NOT NULL,
            image_url TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        // Create Bookings Table
        $db->exec("CREATE TABLE IF NOT EXISTS bookings (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            customer_id INTEGER NOT NULL,
            service_id INTEGER NOT NULL,
            booking_date TEXT NOT NULL,
            booking_time TEXT NOT NULL,
            address TEXT NOT NULL,
            notes TEXT,
            status TEXT CHECK(status IN ('pending', 'confirmed', 'completed', 'cancelled')) DEFAULT 'pending',
            total_price REAL NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (customer_id) REFERENCES users(id),
            FOREIGN KEY (service_id) REFERENCES services(id)
        )");

        // Seed Users
        $adminPassword = password_hash('admin123', PASSWORD_DEFAULT);
        $cleanerPassword = password_hash('cleaner123', PASSWORD_DEFAULT);
        $customerPassword = password_hash('customer123', PASSWORD_DEFAULT);

        $stmt = $db->prepare("INSERT INTO users (name, email, password, role, api_key) VALUES (?, ?, ?, ?, ?)");
        
        $stmt->execute(['Administrator Fix & Go', 'admin@fixandgo.com', $adminPassword, 'admin', null]);
        $stmt->execute(['Siti Cleaning Specialist', 'cleaner1@fixandgo.com', $cleanerPassword, 'cleaner', null]);
        $stmt->execute(['Budi Customer', 'customer@fixandgo.com', $customerPassword, 'customer', 'cust_api_key_budi123']);

        // Seed Services
        $stmtService = $db->prepare("INSERT INTO services (name, description, price, duration, image_url) VALUES (?, ?, ?, ?, ?)");
        
        $stmtService->execute([
            'Regular Cleaning', 
            'Pembersihan standar untuk kamar tidur, ruang tamu, dapur, dan kamar mandi. Menyapu, mengepel, dan merapikan ruangan.', 
            100000, 
            '2 Hours', 
            'https://images.unsplash.com/photo-1581578731548-c64695cc6952?q=80&w=300&auto=format&fit=crop'
        ]);
        
        $stmtService->execute([
            'Deep Cleaning', 
            'Pembersihan menyeluruh termasuk area yang sulit dijangkau, pembersihan noda membandel, debu tebal, dan desinfektan.', 
            250000, 
            '4 Hours', 
            'https://images.unsplash.com/photo-1527515637462-cff94eecc1ac?q=80&w=300&auto=format&fit=crop'
        ]);

        $stmtService->execute([
            'Kitchen Deep Clean', 
            'Fokus membersihkan noda minyak, kompor, kitchen set, kulkas bagian luar, bak cuci piring, dan lantai dapur.', 
            150000, 
            '3 Hours', 
            'https://images.unsplash.com/photo-1556911220-e15b29be8c8f?q=80&w=300&auto=format&fit=crop'
        ]);

        $stmtService->execute([
            'Sofa & Bed Vacuuming', 
            'Vacuum tungau dan pembersihan debu untuk kasur, sofa, gorden, dan karpet menggunakan mesin khusus vacuum hydro.', 
            200000, 
            '3 Hours', 
            'https://images.unsplash.com/photo-1540518614846-7eded433c457?q=80&w=300&auto=format&fit=crop'
        ]);
    }
}
?>
