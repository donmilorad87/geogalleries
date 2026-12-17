-- Runs once, when the MariaDB volume is first created: a separate database for PHPUnit (RefreshDatabase wipes it).
CREATE DATABASE IF NOT EXISTS geogalleries_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON geogalleries_test.* TO 'geogalleries'@'%';
