# 📚 Система Управления Библиотекой (СУБ) v1.0

Веб-приложение для автоматизации библиотечных процессов: учёта книжного фонда,
выдачи и возврата книг, контроля задолженностей, управления читателями и аналитики.

---

## ⚡ Быстрый старт

### Требования
- PHP 8.1+
- MySQL 8.0+ / MariaDB 10.6+
- Apache (с mod_rewrite) или Nginx
- Рекомендуется: XAMPP / Laragon

### Установка

**1. Распакуйте проект** в папку веб-сервера:
```
c:/xampp/htdocs/library/   (Windows/XAMPP)
/var/www/html/library/     (Linux/Apache)
```

**2. Создайте базу данных** и импортируйте схему:
```sql
mysql -u root -p < sql/library_schema.sql
```
Или через phpMyAdmin: создайте БД `library_db`, затем импортируйте `sql/library_schema.sql`.

**3. Настройте подключение** в `config/database.php`:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'library_db');
define('DB_USER', 'root');
define('DB_PASS', '');        // ← ваш пароль MySQL
```

**4. Откройте в браузере:**
```
http://localhost/library/
```

---

## 🔑 Демо-аккаунты (тестовые данные)

| Роль          | Логин          | Пароль   |
|---------------|----------------|----------|
| Администратор | `admin`        | `password` |
| Библиотекарь  | `bibliotekar`  | `password` |
| Читатель      | `smirnov`      | `password` |
| Читатель      | `kozlova`      | `password` |

> ⚠️ **Смените пароли** перед запуском в продакшн!

---

## 📁 Структура проекта

```
library_system/
├── index.php              # Страница входа
├── auth.php               # Контроллер аутентификации
├── dashboard.php          # Панель управления
├── register.php           # Саморегистрация читателя
├── logout.php             # Выход
├── catalog.php            # Каталог для читателей
├── my_books.php           # Личные займы читателя
├── statistics.php         # Статистика (Адм/Библ)
├── audit_log.php          # Журнал аудита (только Адм)
│
├── books/
│   ├── books.php          # Каталог с поиском и фильтрами
│   ├── add_book.php       # Добавление книги
│   └── edit_book.php      # Редактирование книги
│
├── borrowings/
│   ├── issue.php          # Выдача книги
│   ├── return.php         # Возврат книги
│   ├── active.php         # Все активные займы
│   ├── overdue.php        # Просроченные займы
│   └── reservations.php   # Бронирования
│
├── readers/
│   ├── readers.php        # База читателей
│   ├── add_reader.php     # Регистрация читателя
│   ├── reader_profile.php # Профиль и история
│   └── edit_reader.php    # Редактирование
│
├── config/
│   └── database.php       # Конфигурация + глобальные функции
│
├── includes/
│   └── sidebar.php        # Боковое меню (все страницы)
│
├── assets/
│   ├── css/style.css      # Glassmorphism стили
│   └── js/main.js         # JavaScript (Charts, Search, UX)
│
├── api/
│   └── overdue_check.php  # Cron-скрипт обновления просрочек
│
└── sql/
    └── library_schema.sql # Схема БД + тестовые данные
```

---

## 🔒 Безопасность

| Угроза | Защита |
|--------|--------|
| SQL-инъекции | PDO Prepared Statements |
| XSS | htmlspecialchars() на весь вывод |
| CSRF | Токены на всех формах |
| Брутфорс | Блокировка IP после 5 попыток (15 мин) |
| Сессии | session_regenerate_id(), таймаут 30 мин |
| Пароли | Bcrypt (PASSWORD_BCRYPT) |
| Доступ | RBAC: Администратор / Библиотекарь / Читатель |

---

## ⏰ Cron-задача (автообновление просрочек)

Добавьте в crontab для автоматической проверки каждую ночь:
```bash
# Открыть редактор cron
crontab -e

# Добавить строку (замените путь):
5 0 * * * php /var/www/html/library/api/overdue_check.php >> /var/log/library_cron.log 2>&1
```

---

## ⚙️ Настройки (config/database.php)

```php
define('FINE_PER_DAY', 6.00);        // штраф за просрочку, ₽/день
define('MAX_BOOKS_PER_READER', 5);   // максимум книг на руках
define('LOAN_DAYS_DEFAULT', 14);     // стандартный срок займа в днях
define('SESSION_TIMEOUT', 1800);     // таймаут сессии (30 мин)
define('MAX_LOGIN_ATTEMPTS', 5);     // попытки входа до блокировки
define('BLOCK_DURATION_MINUTES', 15);// длительность блокировки
```

---

## 📊 Технологии

- **Backend:** PHP 8.1+ (OOP, PDO)
- **Database:** MySQL / MariaDB
- **Frontend:** HTML5, CSS3 (Glassmorphism), Vanilla JS
- **Charts:** Chart.js 4.x (CDN)
- **Fonts:** Google Fonts (Inter)
- **Server:** Apache / XAMPP

---

## 📄 Лицензия

MIT License — свободное использование, копирование и модификация.
Техническая документация: CC BY 4.0.
