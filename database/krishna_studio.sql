-- Migration 001. Select the target database before importing this file.
-- Use krishna_wedding_studio locally or the provider-assigned name on shared hosting.
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE admins (
    id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    email VARCHAR(254) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CHECK (id = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE customers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    phone VARCHAR(20) NOT NULL UNIQUE,
    email VARCHAR(254),
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE services (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(100) NOT NULL UNIQUE,
    name_en VARCHAR(160) NOT NULL,
    name_gu VARCHAR(160) NOT NULL,
    description_en TEXT,
    description_gu TEXT,
    image_path VARCHAR(255),
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE packages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name_en VARCHAR(120) NOT NULL,
    name_gu VARCHAR(120) NOT NULL,
    description_en TEXT,
    description_gu TEXT,
    features_en TEXT,
    features_gu TEXT,
    price DECIMAL(10,2),
    is_sample BOOLEAN NOT NULL DEFAULT FALSE,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CHECK (price >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE bookings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reference VARCHAR(24) NOT NULL UNIQUE,
    submission_key CHAR(64) NOT NULL UNIQUE,
    customer_id INT UNSIGNED NOT NULL,
    package_id INT UNSIGNED,
    event_type VARCHAR(120) NOT NULL,
    event_date DATE NOT NULL,
    event_location VARCHAR(255) NOT NULL,
    requirements TEXT,
    studio_notes TEXT,
    quoted_price DECIMAL(10,2),
    status ENUM('pending','confirmed','rejected','completed','cancelled') NOT NULL DEFAULT 'pending',
    reserved_date DATE GENERATED ALWAYS AS (
        CASE WHEN status IN ('confirmed', 'completed') THEN event_date ELSE NULL END
    ) STORED,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY bookings_reserved_date (reserved_date),
    KEY bookings_event_status (event_date, status),
    KEY bookings_status_created (status, created_at),
    FOREIGN KEY (customer_id) REFERENCES customers (id),
    FOREIGN KEY (package_id) REFERENCES packages (id) ON DELETE SET NULL,
    CHECK (quoted_price >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE payments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id INT UNSIGNED NOT NULL,
    receipt_number VARCHAR(32) NOT NULL UNIQUE,
    amount DECIMAL(10,2) NOT NULL,
    method ENUM('cash','upi','bank_transfer','other') NOT NULL,
    kind ENUM('advance','additional') NOT NULL,
    transaction_reference VARCHAR(120),
    paid_on DATE NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY payments_paid_on (paid_on),
    FOREIGN KEY (booking_id) REFERENCES bookings (id),
    CHECK (amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE gallery_categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(100) NOT NULL UNIQUE,
    name_en VARCHAR(120) NOT NULL,
    name_gu VARCHAR(120) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE gallery_albums (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NOT NULL,
    slug VARCHAR(120) NOT NULL UNIQUE,
    title_en VARCHAR(160) NOT NULL,
    title_gu VARCHAR(160) NOT NULL,
    description_en TEXT,
    description_gu TEXT,
    video_url VARCHAR(500),
    is_published BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY albums_category_published (category_id, is_published),
    FOREIGN KEY (category_id) REFERENCES gallery_categories (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE gallery_images (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    album_id INT UNSIGNED NOT NULL,
    file_path VARCHAR(255) NOT NULL UNIQUE,
    caption_en VARCHAR(255),
    caption_gu VARCHAR(255),
    is_cover BOOLEAN NOT NULL DEFAULT FALSE,
    cover_album_id INT UNSIGNED GENERATED ALWAYS AS (
        CASE WHEN is_cover THEN album_id ELSE NULL END
    ) STORED,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY gallery_one_cover (cover_album_id),
    KEY images_album_order (album_id, sort_order),
    FOREIGN KEY (album_id) REFERENCES gallery_albums (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE enquiries (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    phone VARCHAR(20),
    email VARCHAR(254),
    subject VARCHAR(180),
    message TEXT NOT NULL,
    status ENUM('unread','read','replied') NOT NULL DEFAULT 'unread',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY enquiries_status_created (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE testimonials (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reviewer_name VARCHAR(150) NOT NULL,
    quote_en TEXT NOT NULL,
    quote_gu TEXT,
    rating TINYINT UNSIGNED NOT NULL,
    is_published BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE settings (
    name VARCHAR(100) PRIMARY KEY,
    value TEXT NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE activity_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_id TINYINT UNSIGNED,
    action VARCHAR(100) NOT NULL,
    entity_type VARCHAR(80),
    entity_id INT UNSIGNED,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY activity_entity (entity_type, entity_id),
    KEY activity_created (created_at),
    FOREIGN KEY (admin_id) REFERENCES admins (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO settings (name, value) VALUES
    ('studio_name', 'Krishna Wedding Studio'),
    ('studio_name_gu', 'કૃષ્ણા વેડિંગ સ્ટુડિયો'),
    ('tagline', 'Capturing Moments, Creating Memories.'),
    ('tagline_gu', 'પળોને કેદ કરીએ, યાદો સર્જીએ.'),
    ('owner', 'Alpesh Sheldiya'),
    ('locality', 'Amreli, Gujarat'),
    ('address', 'Point Complex, D.L.B. Society, Amreli, Gujarat 365601'),
    ('phone', '+91 97274 53246'),
    ('whatsapp', '+91 97274 53246'),
    ('email', 'krishnaphoto47@gmail.com'),
    ('hours', 'Monday – Saturday, 8:00 AM – 8:00 PM'),
    ('instagram_url', 'https://www.instagram.com/krishna_wedding_studio/'),
    ('facebook_name', 'Krishna Wedding Studio'),
    ('review_score', '5/5'),
    ('review_count', '16'),
    ('default_language', 'en');

INSERT INTO services (slug, name_en, name_gu, sort_order) VALUES
    ('wedding-photography', 'Wedding Photography', 'લગ્નની ફોટોગ્રાફી', 10),
    ('wedding-cinematography', 'Wedding Cinematography', 'લગ્નની ફિલ્મ', 20),
    ('pre-wedding', 'Pre-Wedding Photography', 'લગ્ન પહેલાંની ફોટોગ્રાફી', 30),
    ('engagement', 'Engagement Photography', 'સગાઈની ફોટોગ્રાફી', 40),
    ('haldi', 'Haldi Photography', 'પીઠીની ફોટોગ્રાફી', 50),
    ('mehndi', 'Mehndi Photography', 'મહેંદીની ફોટોગ્રાફી', 60),
    ('reception', 'Reception Photography', 'રિસેપ્શનની ફોટોગ્રાફી', 70),
    ('wedding-albums', 'Wedding Albums', 'લગ્નનાં ફોટો આલ્બમ', 80),
    ('maternity-baby', 'Maternity & Baby Shoots', 'ગર્ભાવસ્થા અને બાળકનું ફોટોશૂટ', 90),
    ('fashion-portfolio', 'Fashion & Portfolio Shoots', 'ફેશન અને પોર્ટફોલિયો ફોટોશૂટ', 100),
    ('product-corporate', 'Product & Corporate Event Photography', 'પ્રોડક્ટ અને કોર્પોરેટ ઇવેન્ટ ફોટોગ્રાફી', 110),
    ('custom', 'Custom Photography Services', 'જરૂર મુજબ ફોટોગ્રાફી', 120);

INSERT INTO gallery_categories (slug, name_en, name_gu) VALUES
    ('wedding', 'Wedding', 'લગ્ન'),
    ('pre-wedding', 'Pre-Wedding', 'લગ્ન પહેલાં'),
    ('engagement', 'Engagement', 'સગાઈ'),
    ('haldi', 'Haldi', 'પીઠી'),
    ('mehndi', 'Mehndi', 'મહેંદી'),
    ('reception', 'Reception', 'રિસેપ્શન'),
    ('couple', 'Couple Photography', 'યુગલ ફોટોગ્રાફી');
