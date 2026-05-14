-- ============================================================
-- СИСТЕМА УПРАВЛЕНИЯ БИБЛИОТЕКОЙ (СУБ)
-- Схема базы данных v1.0
-- ============================================================

CREATE DATABASE IF NOT EXISTS library_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE library_db;

-- ─── Категории книг ──────────────────────────────────────
CREATE TABLE KATEGORIYA (
    kategoriya_id INT AUTO_INCREMENT PRIMARY KEY,
    nazvanie VARCHAR(100) NOT NULL,
    opisanie TEXT
) ENGINE=InnoDB;

-- ─── Žanrsы ───────────────────────────────────────────────
CREATE TABLE JANR (
    janr_id INT AUTO_INCREMENT PRIMARY KEY,
    nazvanie VARCHAR(100) NOT NULL,
    kategoriya_id INT,
    FOREIGN KEY (kategoriya_id) REFERENCES KATEGORIYA(kategoriya_id)
) ENGINE=InnoDB;

-- ─── Autorsы ──────────────────────────────────────────────
CREATE TABLE AVTOR (
    avtor_id INT AUTO_INCREMENT PRIMARY KEY,
    imya VARCHAR(100) NOT NULL,
    familiya VARCHAR(100) NOT NULL,
    natsionalnost VARCHAR(100),
    god_rozhdeniya YEAR,
    bio TEXT
) ENGINE=InnoDB;

-- ─── Книги ───────────────────────────────────────────────
CREATE TABLE KNIGA (
    kniga_id INT AUTO_INCREMENT PRIMARY KEY,
    nazvanie VARCHAR(255) NOT NULL,
    avtor_id INT NOT NULL,
    janr_id INT NOT NULL,
    kategoriya_id INT NOT NULL,
    isbn VARCHAR(20) UNIQUE,
    god_izdaniya YEAR,
    izdatelstvo VARCHAR(200),
    kolichestvo_vsego INT DEFAULT 1,
    kolichestvo_dostupno INT DEFAULT 1,
    opisanie TEXT,
    oblozhka_path VARCHAR(255),
    data_dobavleniya DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (avtor_id) REFERENCES AVTOR(avtor_id),
    FOREIGN KEY (janr_id) REFERENCES JANR(janr_id),
    FOREIGN KEY (kategoriya_id) REFERENCES KATEGORIYA(kategoriya_id)
) ENGINE=InnoDB;

-- ─── Читатели ────────────────────────────────────────────
CREATE TABLE CHITATEL (
    chitatel_id INT AUTO_INCREMENT PRIMARY KEY,
    imya VARCHAR(100) NOT NULL,
    familiya VARCHAR(100) NOT NULL,
    otchestvo VARCHAR(100),
    pasport VARCHAR(20) UNIQUE NOT NULL,
    data_rozhdeniya DATE,
    telefon VARCHAR(20),
    email VARCHAR(255),
    adres VARCHAR(500),
    status ENUM('aktiven','zablokirovan','istekl') DEFAULT 'aktiven',
    data_registratsii DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ─── Сотрудники ──────────────────────────────────────────
CREATE TABLE SOTRUDNIK (
    sotrudnik_id INT AUTO_INCREMENT PRIMARY KEY,
    imya VARCHAR(100) NOT NULL,
    familiya VARCHAR(100) NOT NULL,
    dolzhnost VARCHAR(150),
    telefon VARCHAR(20),
    email VARCHAR(255),
    status ENUM('aktiven','uvoleny') DEFAULT 'aktiven'
) ENGINE=InnoDB;

-- ─── Пользователи (доступ) ───────────────────────────────
CREATE TABLE POLZOVATEL (
    polzovatel_id INT AUTO_INCREMENT PRIMARY KEY,
    login VARCHAR(100) UNIQUE NOT NULL,
    parol_hash VARCHAR(255) NOT NULL,
    rol ENUM('administrator','bibliotekar','chitatel') NOT NULL,
    chitatel_id INT,
    sotrudnik_id INT,
    status ENUM('aktiven','zablokirovan') DEFAULT 'aktiven',
    data_sozdaniya DATETIME DEFAULT CURRENT_TIMESTAMP,
    posledny_vkhod DATETIME,
    FOREIGN KEY (chitatel_id) REFERENCES CHITATEL(chitatel_id),
    FOREIGN KEY (sotrudnik_id) REFERENCES SOTRUDNIK(sotrudnik_id)
) ENGINE=InnoDB;

-- ─── Выдача книг ─────────────────────────────────────────
CREATE TABLE VYDACHA (
    vydacha_id INT AUTO_INCREMENT PRIMARY KEY,
    kniga_id INT NOT NULL,
    chitatel_id INT NOT NULL,
    sotrudnik_id INT,
    data_vydachi DATE NOT NULL DEFAULT (CURDATE()),
    data_vozvrata_plan DATE NOT NULL,
    data_vozvrata_fact DATE,
    status ENUM('aktivna','vozvrashchena','prosrochena','poteryano') DEFAULT 'aktivna',
    dni_prosrochki INT DEFAULT 0,
    primechanie TEXT,
    FOREIGN KEY (kniga_id) REFERENCES KNIGA(kniga_id),
    FOREIGN KEY (chitatel_id) REFERENCES CHITATEL(chitatel_id),
    FOREIGN KEY (sotrudnik_id) REFERENCES SOTRUDNIK(sotrudnik_id)
) ENGINE=InnoDB;

-- ─── Бронирование ────────────────────────────────────────
CREATE TABLE BRONIROVANIYE (
    bron_id INT AUTO_INCREMENT PRIMARY KEY,
    kniga_id INT NOT NULL,
    chitatel_id INT NOT NULL,
    data_bronirovaniya DATETIME DEFAULT CURRENT_TIMESTAMP,
    data_ozhidaniya DATE,
    status ENUM('aktivna','ispolneno','otmeneno') DEFAULT 'aktivna',
    FOREIGN KEY (kniga_id) REFERENCES KNIGA(kniga_id),
    FOREIGN KEY (chitatel_id) REFERENCES CHITATEL(chitatel_id)
) ENGINE=InnoDB;

-- ─── Sodi ──────────────────────────────────────────────
CREATE TABLE SHTRAF (
    shtraf_id INT AUTO_INCREMENT PRIMARY KEY,
    vydacha_id INT NOT NULL,
    chitatel_id INT NOT NULL,
    summa DECIMAL(8,2) DEFAULT 0.00,
    prichina VARCHAR(255),
    status ENUM('aktiven','oplacen','otmenen') DEFAULT 'aktiven',
    data_nachisleniya DATETIME DEFAULT CURRENT_TIMESTAMP,
    data_oplaty DATETIME,
    FOREIGN KEY (vydacha_id) REFERENCES VYDACHA(vydacha_id),
    FOREIGN KEY (chitatel_id) REFERENCES CHITATEL(chitatel_id)
) ENGINE=InnoDB;

-- ─── Уведомления ─────────────────────────────────────────
CREATE TABLE UVEDOMLENIYE (
    uved_id INT AUTO_INCREMENT PRIMARY KEY,
    polzovatel_id INT NOT NULL,
    tip ENUM('prosrochka','bron_gotova','vozvrat','sistema') DEFAULT 'sistema',
    tekst TEXT NOT NULL,
    pročitano TINYINT(1) DEFAULT 0,
    data_sozdaniya DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (polzovatel_id) REFERENCES POLZOVATEL(polzovatel_id)
) ENGINE=InnoDB;

-- ─── Аудит-журнал ────────────────────────────────────────
CREATE TABLE AUDIT_LOG (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    polzovatel_id INT,
    login VARCHAR(100),
    deystvie VARCHAR(500) NOT NULL,
    ip_adres VARCHAR(45),
    data_vremya DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (polzovatel_id) REFERENCES POLZOVATEL(polzovatel_id)
) ENGINE=InnoDB;

-- ─── Защита от брутфорса ─────────────────────────────────
CREATE TABLE LOGIN_ATTEMPTS (
    attempt_id INT AUTO_INCREMENT PRIMARY KEY,
    login VARCHAR(100),
    ip_adres VARCHAR(45),
    data_vremya DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- ТЕСТОВЫЕ ДАННЫЕ
-- ============================================================

INSERT INTO KATEGORIYA (nazvanie, opisanie) VALUES
('Художественная литература', 'Романы, рассказы, поэзия'),
('Научная литература', 'Учебники, монографии, статьи'),
('Детская литература', 'Книги для детей и подростков'),
('Справочная литература', 'Энциклопедии, словари, атласы');

INSERT INTO JANR (nazvanie, kategoriya_id) VALUES
('Роман', 1), ('Детектив', 1), ('Фантастика', 1), ('Поэзия', 1),
('Классика', 1), ('Биография', 2), ('История', 2), ('Психология', 2),
('Сказки', 3), ('Приключения', 3), ('Энциклопедия', 4);

INSERT INTO AVTOR (imya, familiya, natsionalnost, god_rozhdeniya) VALUES
('Михаил', 'Булгаков', 'Российский', 1891),
('Лев', 'Толстой', 'Российский', 1828),
('Фёдор', 'Достоевский', 'Российский', 1821),
('Антон', 'Чехов', 'Российский', 1860),
('Джоан', 'Роулинг', 'Британский', 1965),
('Артур', 'Конан Дойл', 'Британский', 1859),
('Агата', 'Кристи', 'Британский', 1890),
('Рей', 'Брэдбери', 'Американский', 1920),
('Jānis', 'Бунин', 'Российский', 1870),
('Борис', 'Пастернак', 'Российский', 1890);

INSERT INTO KNIGA (nazvanie, avtor_id, janr_id, kategoriya_id, isbn, god_izdaniya, izdatelstvo, kolichestvo_vsego, kolichestvo_dostupno, opisanie) VALUES
('Мастер и Маргарита', 1, 1, 1, '978-5-17-012345-1', 1967, 'АСТ', 4, 3, 'Культовый роман о добре и зле, любви и творчестве'),
('Karš un miers', 2, 5, 1, '978-5-17-012345-2', 1869, 'Эксмо', 3, 2, 'Эпический роман-хроника о войне 1812 года'),
('Преступление и наказание', 3, 1, 1, '978-5-17-012345-3', 1866, 'АСТ', 5, 4, 'Психологический роман о нравственном выборе'),
('Вишнёвый сад', 4, 1, 1, '978-5-17-012345-4', 1904, 'Азбука', 2, 2, 'Пьеса о смене эпох и уходящей дворянской культуре'),
('Гарри Поттер и философский камень', 5, 3, 3, '978-5-17-012345-5', 1997, 'Росмэн', 6, 5, 'Начало волшебной саги о юном волшебнике'),
('Шерлок Холмс: Собака Баскервилей', 6, 2, 1, '978-5-17-012345-6', 1902, 'АСТ', 3, 3, 'Самое знаменитое расследование великого сыщика'),
('Убийство в Восточном экспрессе', 7, 2, 1, '978-5-17-012345-7', 1934, 'Эксмо', 4, 4, 'Классический детектив Эркюля Пуаро'),
('451 градус по Фаренгейту', 8, 3, 1, '978-5-17-012345-8', 1953, 'АСТ', 3, 2, 'Антиутопия о мире, где книги под запретом'),
('Тёмные аллеи', 9, 4, 1, '978-5-17-012345-9', 1943, 'Азбука', 2, 2, 'Лирические рассказы о любви и потере'),
('Доктор Живаго', 10, 1, 1, '978-5-17-012346-0', 1957, 'Азбука', 3, 3, 'Роман о судьбе человека в эпоху революций');

INSERT INTO SOTRUDNIK (imya, familiya, dolzhnost, telefon, email) VALUES
('Мария', 'Bērziņšа', 'Главный библиотекарь', '+7-499-555-01-01', 'ivanova@library.ru'),
('Алексей', 'Петров', 'Библиотекарь', '+7-499-555-01-02', 'petrov@library.ru'),
('Елена', 'Сидорова', 'Администратор', '+7-499-555-01-03', 'sidorova@library.ru');

INSERT INTO CHITATEL (imya, familiya, otchestvo, pasport, data_rozhdeniya, telefon, email, adres) VALUES
('Jānis', 'Смирнов', 'Петрович', '4501 123456', '1990-05-15', '+7-916-111-22-33', 'smirnov@mail.ru', 'Rīga, ул. Ленина, 5'),
('Анна', 'Козлова', 'Сергеевна', '4502 234567', '1985-08-22', '+7-916-222-33-44', 'kozlova@mail.ru', 'Rīga, ул. Мира, 12'),
('Дмитрий', 'Новиков', 'Андреевич', '4503 345678', '1995-03-10', '+7-916-333-44-55', 'novikov@mail.ru', 'Rīga, пр. Победы, 7'),
('Елена', 'Морозова', 'Николаевна', '4504 456789', '1978-11-30', '+7-916-444-55-66', 'morozova@mail.ru', 'Rīga, ул. Садовая, 3'),
('Сергей', 'Волков', 'Михайлович', '4505 567890', '2001-07-19', '+7-916-555-66-77', 'volkov@mail.ru', 'Rīga, ул. Пушкина, 18');

-- Пароли: admin123, biblio123, reader123 (Bcrypt)
INSERT INTO POLZOVATEL (login, parol_hash, rol, sotrudnik_id) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'administrator', 3),
('bibliotekar', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'bibliotekar', 1),
('bibliotekar2', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'bibliotekar', 2);

INSERT INTO POLZOVATEL (login, parol_hash, rol, chitatel_id) VALUES
('smirnov', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'chitatel', 1),
('kozlova', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'chitatel', 2);

-- Тестовые выдачи
INSERT INTO VYDACHA (kniga_id, chitatel_id, sotrudnik_id, data_vydachi, data_vozvrata_plan, status) VALUES
(1, 1, 1, DATE_SUB(CURDATE(), INTERVAL 5 DAY), DATE_ADD(CURDATE(), INTERVAL 9 DAY), 'aktivna'),
(5, 1, 1, DATE_SUB(CURDATE(), INTERVAL 20 DAY), DATE_SUB(CURDATE(), INTERVAL 6 DAY), 'prosrochena'),
(2, 2, 2, DATE_SUB(CURDATE(), INTERVAL 3 DAY), DATE_ADD(CURDATE(), INTERVAL 11 DAY), 'aktivna'),
(8, 3, 1, DATE_SUB(CURDATE(), INTERVAL 18 DAY), DATE_SUB(CURDATE(), INTERVAL 4 DAY), 'prosrochena'),
(3, 4, 2, DATE_SUB(CURDATE(), INTERVAL 30 DAY), DATE_SUB(CURDATE(), INTERVAL 16 DAY), 'vozvrashchena'),
(6, 5, 1, DATE_SUB(CURDATE(), INTERVAL 2 DAY), DATE_ADD(CURDATE(), INTERVAL 12 DAY), 'aktivna');

UPDATE KNIGA SET kolichestvo_dostupno = kolichestvo_dostupno - 1 WHERE kniga_id IN (1, 5, 2, 8, 6);
UPDATE VYDACHA SET data_vozvrata_fact = DATE_SUB(CURDATE(), INTERVAL 2 DAY), status = 'vozvrashchena', dni_prosrochki = 14 WHERE vydacha_id = 5;

INSERT INTO SHTRAF (vydacha_id, chitatel_id, summa, prichina, status) VALUES
(2, 1, 36.00, 'Kavējums 6 dienas × 6 €/dienā', 'aktiven'),
(4, 3, 24.00, 'Kavējums 4 дня × 6 €/dienā', 'aktiven');
