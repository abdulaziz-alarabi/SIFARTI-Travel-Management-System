-- ============================================================================
-- SIFARTI - Travel & Visitor Services Management System
-- Schema for MySQL 8 / MariaDB 10.4+ (XAMPP). Charset: utf8mb4.
-- Core tables follow the ERD figure in the source report (users, employees,
-- hotels, rooms, transport, campaigns, bookings, rooms_booking, complaints).
-- Columns/tables marked [ADDED] are design assumptions of this reconstruction.
-- Import order: database.sql, then seed.sql.
-- ============================================================================
CREATE DATABASE IF NOT EXISTS sifarti_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sifarti_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS transport_assignments, rooms_booking, complaints, bookings, campaigns, transport, rooms, hotels, users, employees;
SET FOREIGN_KEY_CHECKS = 1;

-- Staff accounts (role: admin | employee). Visitors are in `users`.
CREATE TABLE employees (
  employee_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(100) NOT NULL,
  role        ENUM('admin','employee') NOT NULL DEFAULT 'employee',
  phone       VARCHAR(20)  NOT NULL,
  password    VARCHAR(255) NOT NULL,                       -- password_hash()
  is_active   TINYINT(1)   NOT NULL DEFAULT 1,             -- [ADDED]
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, -- [ADDED]
  updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_employees_phone (phone)
) ENGINE=InnoDB;

-- Visitors / beneficiaries
CREATE TABLE users (
  user_id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name         VARCHAR(100) NOT NULL,
  nationality  VARCHAR(60)  NOT NULL,
  phone        VARCHAR(20)  NOT NULL,
  group_number VARCHAR(30)  NULL,
  password     VARCHAR(255) NOT NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_users_phone (phone)
) ENGINE=InnoDB;

CREATE TABLE hotels (
  hotel_id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(120) NOT NULL,
  location      VARCHAR(150) NOT NULL,
  city          ENUM('madinah','makkah') NOT NULL DEFAULT 'madinah',  -- [ADDED]
  stars         TINYINT UNSIGNED NOT NULL DEFAULT 3,                  -- [ADDED]
  contact_phone VARCHAR(20) NULL,                                     -- [ADDED]
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CHECK (stars BETWEEN 1 AND 5)
) ENGINE=InnoDB;

CREATE TABLE rooms (
  room_id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  hotel_id    INT UNSIGNED NOT NULL,
  room_type   ENUM('single','double','triple','quad','suite') NOT NULL,
  beds        TINYINT UNSIGNED NOT NULL,
  capacity    TINYINT UNSIGNED NOT NULL,                  -- persons per room
  total_rooms SMALLINT UNSIGNED NOT NULL DEFAULT 1,       -- [ADDED] number of rooms of this type
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_rooms_hotel_type (hotel_id, room_type),
  CONSTRAINT fk_rooms_hotel FOREIGN KEY (hotel_id) REFERENCES hotels(hotel_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE transport (
  transport_id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  type            ENUM('bus','car','van') NOT NULL,
  name            VARCHAR(80) NOT NULL,                   -- [ADDED] descriptive name
  capacity        SMALLINT UNSIGNED NOT NULL,             -- seats per vehicle
  total_count     SMALLINT UNSIGNED NOT NULL DEFAULT 0,   -- [ADDED] fleet size
  available_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CHECK (available_count <= total_count)
) ENGINE=InnoDB;

CREATE TABLE campaigns (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  campaign_code     VARCHAR(30) NOT NULL,
  campaign_name     VARCHAR(150) NOT NULL,
  trip_type         ENUM('umrah','hajj','visit') NOT NULL,
  capacity          SMALLINT UNSIGNED NOT NULL,
  employee_id       INT UNSIGNED NULL,                    -- responsible employee
  notes             TEXT NULL,
  madinah_hotel_id  INT UNSIGNED NULL,
  makkah_hotel_id   INT UNSIGNED NULL,
  start_date        DATE NOT NULL,
  end_date          DATE NOT NULL,
  status            ENUM('planned','active','closed') NOT NULL DEFAULT 'planned',  -- [ADDED]
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_campaigns_code (campaign_code),
  CONSTRAINT fk_campaigns_employee FOREIGN KEY (employee_id)      REFERENCES employees(employee_id) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_campaigns_madinah  FOREIGN KEY (madinah_hotel_id) REFERENCES hotels(hotel_id)       ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_campaigns_makkah   FOREIGN KEY (makkah_hotel_id)  REFERENCES hotels(hotel_id)       ON DELETE SET NULL ON UPDATE CASCADE,
  CHECK (end_date >= start_date)
) ENGINE=InnoDB;

CREATE TABLE bookings (
  booking_id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id        INT UNSIGNED NOT NULL,
  num_people     SMALLINT UNSIGNED NOT NULL,
  start_date     DATE NOT NULL,
  end_date       DATE NOT NULL,
  status         ENUM('pending','confirmed','in_progress','completed','cancelled') NOT NULL DEFAULT 'pending',
  employee_id    INT UNSIGNED NULL,                       -- employee handling the booking
  booking_type   ENUM('umrah','hajj','visit') NOT NULL,
  trip_type      ENUM('individual','group') NOT NULL,
  campaign_code  VARCHAR(30) NULL,                        -- references campaigns.campaign_code
  extra_services TEXT NULL,
  phone          VARCHAR(20) NOT NULL,                    -- contact phone for this booking
  room_type      ENUM('single','double','triple','quad','suite') NOT NULL,  -- requested room type
  transport_type ENUM('none','bus','car','van') NOT NULL DEFAULT 'none',    -- requested transport
  hotel_id       INT UNSIGNED NULL,                       -- requested / main hotel
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_bookings_status (status),
  KEY idx_bookings_start (start_date),
  CONSTRAINT fk_bookings_user     FOREIGN KEY (user_id)       REFERENCES users(user_id)           ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_bookings_employee FOREIGN KEY (employee_id)   REFERENCES employees(employee_id)   ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_bookings_campaign FOREIGN KEY (campaign_code) REFERENCES campaigns(campaign_code) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_bookings_hotel    FOREIGN KEY (hotel_id)      REFERENCES hotels(hotel_id)         ON DELETE SET NULL ON UPDATE CASCADE,
  CHECK (end_date >= start_date)
) ENGINE=InnoDB;

-- Room allocation: which rooms (and how many) a booking occupies.
CREATE TABLE rooms_booking (
  room_booking_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id      INT UNSIGNED NOT NULL,
  room_id         INT UNSIGNED NOT NULL,
  rooms_count     SMALLINT UNSIGNED NOT NULL,
  start_date      DATE NOT NULL,
  end_date        DATE NOT NULL,                          -- [ADDED] needed for availability checks
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_rb_room_dates (room_id, start_date, end_date),
  CONSTRAINT fk_rb_booking FOREIGN KEY (booking_id) REFERENCES bookings(booking_id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_rb_room    FOREIGN KEY (room_id)    REFERENCES rooms(room_id)       ON DELETE RESTRICT ON UPDATE CASCADE,
  CHECK (rooms_count >= 1),
  CHECK (end_date >= start_date)
) ENGINE=InnoDB;

-- [ADDED] Transportation assignment: links bookings to vehicle types and decrements transport.available_count.
CREATE TABLE transport_assignments (
  assignment_id  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id     INT UNSIGNED NOT NULL,
  transport_id   INT UNSIGNED NOT NULL,
  vehicles_count SMALLINT UNSIGNED NOT NULL,
  assigned_by    INT UNSIGNED NULL,
  notes          VARCHAR(255) NULL,
  assigned_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_ta_booking   FOREIGN KEY (booking_id)   REFERENCES bookings(booking_id)   ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_ta_transport FOREIGN KEY (transport_id) REFERENCES transport(transport_id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_ta_employee  FOREIGN KEY (assigned_by)  REFERENCES employees(employee_id) ON DELETE SET NULL ON UPDATE CASCADE,
  CHECK (vehicles_count >= 1)
) ENGINE=InnoDB;

CREATE TABLE complaints (
  complaint_id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id        INT UNSIGNED NOT NULL,
  booking_id     INT UNSIGNED NULL,                       -- [ADDED] optional related booking
  complaint_type ENUM('accommodation','transport','service','staff','other') NOT NULL,
  notes          TEXT NOT NULL,
  status         ENUM('new','in_review','resolved','rejected') NOT NULL DEFAULT 'new',
  admin_response TEXT NULL,                               -- [ADDED]
  handled_by     INT UNSIGNED NULL,                       -- [ADDED]
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_complaints_status (status),
  CONSTRAINT fk_complaints_user    FOREIGN KEY (user_id)    REFERENCES users(user_id)         ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_complaints_booking FOREIGN KEY (booking_id) REFERENCES bookings(booking_id)   ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_complaints_handler FOREIGN KEY (handled_by) REFERENCES employees(employee_id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;
