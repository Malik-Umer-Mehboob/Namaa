-- Memo book management: receipt books (50 or 100 pages) issued to salesmen, so any page number
-- given by a customer can be traced to the salesman who has that book.
CREATE TABLE IF NOT EXISTS memo_books (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id BIGINT UNSIGNED NOT NULL,
    voucher_number VARCHAR(20) NOT NULL,
    salesman_id BIGINT UNSIGNED NULL,
    salesman_name VARCHAR(191) NOT NULL,
    whatsapp VARCHAR(30) NULL,
    book_number VARCHAR(30) NOT NULL,
    capacity SMALLINT UNSIGNED NOT NULL,
    start_page INT UNSIGNED NOT NULL,
    end_page INT UNSIGNED NOT NULL,
    page_digits TINYINT UNSIGNED NOT NULL DEFAULT 4,
    issued_on DATE NOT NULL,
    created_by BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    deleted_at DATETIME NULL,
    UNIQUE KEY memo_books_org_book (organization_id, book_number),
    KEY memo_books_pages (organization_id, start_page, end_page),
    CONSTRAINT memo_books_org_fk FOREIGN KEY (organization_id) REFERENCES organizations (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
