-- InvoicePro Complete Database Schema
-- MySQL 8.0+ | UTF8MB4
-- Run: mysql -u root -p < schema.sql

CREATE DATABASE IF NOT EXISTS invoicepro CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE invoicepro;

-- =============================================
-- ROLES
-- =============================================
CREATE TABLE roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO roles (name, description) VALUES
('admin', 'Full system control - manage users, settings, templates, all invoices'),
('finance_manager', 'View all invoices and reports - cannot change settings or user details'),
('finance_consultant', 'Create invoices - sees own invoices + invoices for assigned customers');

-- =============================================
-- USERS
-- =============================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    role_id INT NOT NULL DEFAULT 3,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    phone VARCHAR(50),
    company_name VARCHAR(255),
    city VARCHAR(100),
    country VARCHAR(100),
    avatar VARCHAR(255),
    is_active TINYINT(1) DEFAULT 1,
    email_verified_at TIMESTAMP NULL,
    invite_token VARCHAR(255) NULL,
    invite_expires_at TIMESTAMP NULL,
    password_reset_token VARCHAR(255) NULL,
    password_reset_expires TIMESTAMP NULL,
    last_login_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(id)
);

-- Default admin: admin@neeswarth.ae / Admin@123456
INSERT INTO users (role_id, name, email, password_hash, is_active, email_verified_at) VALUES
(1, 'System Admin', 'admin@neeswarth.ae',
 '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, NOW());

-- =============================================
-- CUSTOMERS
-- =============================================
CREATE TABLE customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    created_by INT NOT NULL,
    assigned_to INT NULL COMMENT 'Finance Consultant assigned to this customer',
    company_name VARCHAR(255) NOT NULL,
    contact_person VARCHAR(150),
    email VARCHAR(255),
    cc_emails TEXT COMMENT 'Comma-separated additional CC emails',
    phone VARCHAR(50),
    address_line1 VARCHAR(255),
    address_line2 VARCHAR(255),
    city VARCHAR(100),
    state VARCHAR(100),
    country VARCHAR(100),
    postal_code VARCHAR(20),
    trn_number VARCHAR(100) COMMENT 'Tax Registration Number',
    vat_registration_number VARCHAR(100),
    notes TEXT,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id),
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL
);

-- =============================================
-- PRODUCTS / SERVICES MASTER DATA
-- =============================================
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    created_by INT NOT NULL,
    sku VARCHAR(150) COMMENT 'Item code like CFQ7TTC0LH16000:9MAA',
    name VARCHAR(255) NOT NULL,
    description TEXT,
    unit_price DECIMAL(15,4) DEFAULT 0.0000,
    unit VARCHAR(50) DEFAULT 'Unit',
    default_tax_id INT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- =============================================
-- TAX MANAGEMENT
-- =============================================
CREATE TABLE taxes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    rate DECIMAL(6,3) NOT NULL COMMENT 'e.g. 5.000 for 5%',
    description TEXT,
    is_default TINYINT(1) DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

INSERT INTO taxes (name, rate, description, is_default) VALUES
('VAT 5%', 5.000, 'UAE Value Added Tax at 5%', 1),
('Tax Exempt', 0.000, 'Zero rated / Tax Exempt', 0);

-- =============================================
-- INVOICES
-- =============================================
CREATE TABLE invoices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    invoice_number VARCHAR(50) NOT NULL UNIQUE,
    created_by INT NOT NULL,
    customer_id INT NOT NULL,
    salesperson_name VARCHAR(150),
    status ENUM('draft','sent','paid','partial','overdue','cancelled') DEFAULT 'draft',
    invoice_date DATE NOT NULL,
    due_date DATE,
    po_number VARCHAR(100) COMMENT 'Customer Purchase Order Number',
    currency VARCHAR(10) DEFAULT 'AED',
    subtotal DECIMAL(15,2) DEFAULT 0.00,
    tax_total DECIMAL(15,2) DEFAULT 0.00,
    discount_amount DECIMAL(15,2) DEFAULT 0.00,
    total DECIMAL(15,2) DEFAULT 0.00,
    amount_paid DECIMAL(15,2) DEFAULT 0.00,
    amount_due DECIMAL(15,2) DEFAULT 0.00,
    notes TEXT,
    terms TEXT,
    bank_details TEXT,
    internal_comments TEXT,
    template_id INT DEFAULT 1,
    recurring_type ENUM('none','monthly','quarterly','yearly') DEFAULT 'none',
    recurring_active TINYINT(1) DEFAULT 0,
    recurring_next_date DATE NULL,
    recurring_end_date DATE NULL,
    parent_invoice_id INT NULL,
    sent_at TIMESTAMP NULL,
    viewed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id),
    FOREIGN KEY (customer_id) REFERENCES customers(id),
    FOREIGN KEY (parent_invoice_id) REFERENCES invoices(id) ON DELETE SET NULL
);

CREATE TABLE invoice_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    invoice_id INT NOT NULL,
    product_id INT NULL,
    sku VARCHAR(150),
    description VARCHAR(1000) NOT NULL,
    quantity DECIMAL(12,3) DEFAULT 1.000,
    unit VARCHAR(50) DEFAULT 'Unit',
    unit_price DECIMAL(15,4) NOT NULL,
    tax_id INT NULL,
    tax_rate DECIMAL(6,3) DEFAULT 0.000,
    tax_amount DECIMAL(15,2) DEFAULT 0.00,
    line_subtotal DECIMAL(15,2) NOT NULL COMMENT 'qty * unit_price',
    line_total DECIMAL(15,2) NOT NULL COMMENT 'line_subtotal + tax_amount',
    sort_order INT DEFAULT 0,
    FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL,
    FOREIGN KEY (tax_id) REFERENCES taxes(id) ON DELETE SET NULL
);

-- =============================================
-- PAYMENTS
-- =============================================
CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    invoice_id INT NOT NULL,
    recorded_by INT NOT NULL,
    amount DECIMAL(15,2) NOT NULL,
    payment_date DATE NOT NULL,
    payment_mode ENUM('bank_transfer','cash','cheque','credit_card','online','other') NOT NULL DEFAULT 'bank_transfer',
    reference_number VARCHAR(255),
    notes TEXT,
    receipt_number VARCHAR(50) UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE,
    FOREIGN KEY (recorded_by) REFERENCES users(id)
);

-- =============================================
-- SETTINGS
-- =============================================
CREATE TABLE settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value MEDIUMTEXT,
    setting_type ENUM('text','number','boolean','json','html','color') DEFAULT 'text',
    group_name VARCHAR(100) DEFAULT 'general',
    label VARCHAR(255),
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

INSERT INTO settings (setting_key, setting_value, setting_type, group_name, label) VALUES
-- Company
('company_name',         'Nee-Swarth FZE',                    'text',  'company', 'Company Name'),
('company_tagline',      '',                                   'text',  'company', 'Tagline'),
('company_address',      'Business Centre, SPC Free Zone, Sharjah, UAE', 'text', 'company', 'Address'),
('company_phone',        '',                                   'text',  'company', 'Phone'),
('company_email',        'info@neeswarth.ae',                  'text',  'company', 'Email'),
('company_website',      '',                                   'text',  'company', 'Website'),
('company_trn',          '100592149700003',                    'text',  'company', 'TRN Number'),
('company_vat',          '',                                   'text',  'company', 'VAT Registration Number'),
('company_logo',         '',                                   'text',  'company', 'Logo Path'),
-- Bank Details
('bank_details',         'Name of Account: M/S NEE SWARTH FZE\nAccount Number: 09330211012135    IBAN: AE420313109330211012135\nBank Name: Janata Bank Limited    Branch: Dubai Branch, UAE\nRouting Code: 103120111    Swift Code: JANBAEAA\nSCBLUS33 - Standard Chartered Bank - Routing bank of Janata Bank', 'text', 'company', 'Bank Details'),
-- Invoice Defaults
('default_currency',     'AED',                                'text',  'invoice', 'Default Currency'),
('invoice_prefix',       'INV-',                               'text',  'invoice', 'Invoice Number Prefix'),
('invoice_start_number', '1000',                               'number','invoice', 'Starting Invoice Number'),
('invoice_notes',        'Thank you for your trusted business with us.', 'text', 'invoice', 'Default Invoice Notes'),
('invoice_terms',        'Payment is due within 30 days of invoice date.', 'text', 'invoice', 'Default Terms'),
('default_due_days',     '30',                                 'number','invoice', 'Default Payment Due Days'),
('default_template',     '1',                                  'number','invoice', 'Default Invoice Template'),
-- Design
('invoice_font',         'Inter',                              'text',  'design',  'Invoice Font Family'),
('invoice_primary_color','#1a56db',                            'color', 'design',  'Primary Accent Color'),
('invoice_secondary_color','#f3f4f6',                          'color', 'design',  'Secondary / Header BG Color'),
-- Email
('email_from_name',      'Nee-Swarth FZE',                    'text',  'email',   'Email From Name'),
('email_subject_invoice','Invoice {{invoice_number}} from {{company_name}}', 'text', 'email', 'Invoice Email Subject'),
('email_template_invoice','<p>Dear {{customer_name}},</p><p>Please find attached invoice <strong>{{invoice_number}}</strong> amounting to <strong>{{currency}} {{total}}</strong>, due on <strong>{{due_date}}</strong>.</p><p>{{notes}}</p><p>Please contact us for any queries regarding this invoice.</p><p>Warm regards,<br><strong>{{company_name}}</strong><br>{{company_email}}</p>', 'html', 'email', 'Invoice Email Body'),
('email_subject_receipt','Payment Receipt {{receipt_number}} - {{company_name}}', 'text', 'email', 'Receipt Email Subject'),
('email_template_receipt','<p>Dear {{customer_name}},</p><p>Thank you! We have received your payment of <strong>{{currency}} {{amount}}</strong> on <strong>{{payment_date}}</strong>.</p><p>Receipt No: <strong>{{receipt_number}}</strong></p><p>Warm regards,<br><strong>{{company_name}}</strong></p>', 'html', 'email', 'Receipt Email Body'),
('email_subject_reminder','Reminder: Invoice {{invoice_number}} is Due', 'text', 'email', 'Reminder Email Subject'),
('email_template_reminder','<p>Dear {{customer_name}},</p><p>This is a friendly reminder that invoice <strong>{{invoice_number}}</strong> for <strong>{{currency}} {{amount_due}}</strong> is due on <strong>{{due_date}}</strong>.</p><p>Warm regards,<br><strong>{{company_name}}</strong></p>', 'html', 'email', 'Reminder Email Body');

-- =============================================
-- INVOICE TEMPLATES
-- =============================================
CREATE TABLE invoice_templates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    thumbnail VARCHAR(255),
    css_overrides TEXT,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO invoice_templates (name, description) VALUES
('Classic Tax Invoice', 'Exact match of the Nee-Swarth FZE invoice format with logo, TRN, Qty/Item/Description/Unit Price/VAT/TAX%/Total columns and Bank Details footer'),
('Modern', 'Contemporary design with colored header band'),
('Minimal', 'Clean minimal layout with light styling');

-- =============================================
-- NOTIFICATIONS
-- =============================================
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type VARCHAR(100),
    title VARCHAR(255),
    message TEXT,
    link VARCHAR(500),
    data JSON,
    read_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- =============================================
-- AUDIT LOG
-- =============================================
CREATE TABLE audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    action VARCHAR(100),
    entity_type VARCHAR(100),
    entity_id INT,
    description TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- =============================================
-- INDEXES
-- =============================================
CREATE INDEX idx_invoices_customer    ON invoices(customer_id);
CREATE INDEX idx_invoices_created_by  ON invoices(created_by);
CREATE INDEX idx_invoices_status      ON invoices(status);
CREATE INDEX idx_invoices_date        ON invoices(invoice_date);
CREATE INDEX idx_invoices_recurring   ON invoices(recurring_active, recurring_next_date);
CREATE INDEX idx_payments_invoice     ON payments(invoice_id);
CREATE INDEX idx_notifications_user   ON notifications(user_id, read_at);
CREATE INDEX idx_customers_assigned   ON customers(assigned_to);
CREATE INDEX idx_products_sku         ON products(sku);
