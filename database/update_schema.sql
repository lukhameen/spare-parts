-- Update schema for new features
USE skspare_db;

-- Add user tracking to sales table
ALTER TABLE sales
ADD COLUMN IF NOT EXISTS user_id INT AFTER product_name,
ADD COLUMN IF NOT EXISTS is_approved BOOLEAN DEFAULT TRUE AFTER sale_date,
ADD COLUMN IF NOT EXISTS approved_by INT NULL AFTER is_approved,
ADD COLUMN IF NOT EXISTS approved_at TIMESTAMP NULL AFTER approved_by;

-- Add foreign key for user_id in sales
ALTER TABLE sales
ADD CONSTRAINT fk_sales_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL;

-- Add foreign key for approved_by in sales
ALTER TABLE sales
ADD CONSTRAINT fk_sales_approver FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL;

-- Add user tracking to spendings table
ALTER TABLE spendings
ADD COLUMN IF NOT EXISTS user_id INT AFTER description;

-- Add foreign key for user_id in spendings
ALTER TABLE spendings
ADD CONSTRAINT fk_spendings_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL;

-- Update returns table to support cash refunds
ALTER TABLE returns
MODIFY COLUMN return_type ENUM('exchange_same', 'exchange_different', 'cash_refund') NOT NULL;

-- Add user tracking to returns table
ALTER TABLE returns
ADD COLUMN IF NOT EXISTS user_id INT AFTER return_date;

-- Add foreign key for user_id in returns
ALTER TABLE returns
ADD CONSTRAINT fk_returns_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL;
