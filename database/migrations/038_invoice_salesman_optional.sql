-- An invoice can be made by the user himself, without a salesman (shown as "You" on the dashboard).
ALTER TABLE invoices MODIFY salesman_id BIGINT UNSIGNED NULL;
