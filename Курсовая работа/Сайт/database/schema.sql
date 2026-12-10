CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('tourist','manager','admin') NOT NULL DEFAULT 'tourist',
    active BOOLEAN NOT NULL DEFAULT TRUE,
    auth_version INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS destinations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL UNIQUE,
    country VARCHAR(80) NOT NULL,
    zone ENUM('ru','abroad') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tours (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    destination_id INT UNSIGNED NOT NULL,
    slug VARCHAR(80) NOT NULL UNIQUE,
    title VARCHAR(120) NOT NULL,
    category ENUM('nature','city','coast','active') NOT NULL,
    days TINYINT UNSIGNED NOT NULL,
    price INT UNSIGNED NOT NULL,
    image VARCHAR(40) NOT NULL,
    summary VARCHAR(300) NOT NULL,
    itinerary TEXT NOT NULL,
    includes_text VARCHAR(350) NOT NULL,
    is_published BOOLEAN NOT NULL DEFAULT TRUE,
    is_archived BOOLEAN NOT NULL DEFAULT FALSE,
    FOREIGN KEY (destination_id) REFERENCES destinations(id),
    CHECK (days BETWEEN 1 AND 60),
    CHECK (price > 0),
    INDEX published_destination (is_published, destination_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS departures (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tour_id INT UNSIGNED NOT NULL,
    starts_on DATE NOT NULL,
    capacity SMALLINT UNSIGNED NOT NULL,
    is_open BOOLEAN NOT NULL DEFAULT TRUE,
    FOREIGN KEY (tour_id) REFERENCES tours(id),
    UNIQUE (tour_id, starts_on),
    CHECK (capacity BETWEEN 1 AND 200),
    INDEX date_open (starts_on, is_open)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS favorites (
    user_id INT UNSIGNED NOT NULL,
    tour_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (user_id, tour_id),
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (tour_id) REFERENCES tours(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS bookings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    departure_id INT UNSIGNED NOT NULL,
    request_token CHAR(32) NOT NULL,
    people TINYINT UNSIGNED NOT NULL,
    price_per_person INT UNSIGNED NOT NULL,
    contact_name VARCHAR(80) NOT NULL,
    contact_email VARCHAR(190) NOT NULL,
    note VARCHAR(500) NOT NULL DEFAULT '',
    status ENUM('new','confirmed','completed','cancelled') NOT NULL DEFAULT 'new',
    demo_method ENUM('card','sbp') DEFAULT NULL,
    demo_paid_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (departure_id) REFERENCES departures(id),
    UNIQUE (user_id, request_token),
    CHECK (people BETWEEN 1 AND 10),
    CHECK (price_per_person > 0),
    INDEX departure_status (departure_id, status),
    INDEX created_status (created_at, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS booking_status_history (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id INT UNSIGNED NOT NULL,
    status ENUM('confirmed','completed','cancelled') NOT NULL,
    changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(id),
    INDEX booking_history_order (booking_id, changed_at, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
