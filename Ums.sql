-- 1. Customers
CREATE TABLE customers (
    customer_id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    type VARCHAR(50), -- Household, Business, Government
    address TEXT,
    phone VARCHAR(20),
    email VARCHAR(50)
);

-- 2. Utilities
CREATE TABLE utilities (
    utility_id SERIAL PRIMARY KEY,
    utility_name VARCHAR(20) -- Electricity, Water, Gas
);

-- 3. Meters
CREATE TABLE meters (
    meter_id SERIAL PRIMARY KEY,
    customer_id INT REFERENCES customers(customer_id),
    utility_id INT REFERENCES utilities(utility_id),
    meter_number VARCHAR(50) UNIQUE,
    installation_date DATE
);

-- 4. Meter Readings
CREATE TABLE meter_readings (
    reading_id SERIAL PRIMARY KEY,
    meter_id INT REFERENCES meters(meter_id),
    reading_date DATE,
    reading_value NUMERIC(10,2)
);

-- 5. Tariffs
CREATE TABLE tariffs (
    tariff_id SERIAL PRIMARY KEY,
    utility_id INT REFERENCES utilities(utility_id),
    min_range NUMERIC,
    max_range NUMERIC,
    price_per_unit NUMERIC
);

-- 6. Bills
CREATE TABLE bills (
    bill_id SERIAL PRIMARY KEY,
    customer_id INT REFERENCES customers(customer_id),
    meter_id INT REFERENCES meters(meter_id),
    billing_date DATE,
    due_date DATE,
    total_amount NUMERIC(10,2),
    status VARCHAR(20) DEFAULT 'Pending'
);

-- 7. Payments
CREATE TABLE payments (
    payment_id SERIAL PRIMARY KEY,
    bill_id INT REFERENCES bills(bill_id),
    payment_date DATE,
    amount NUMERIC(10,2),
    payment_method VARCHAR(20)
);

-- 8. Managers (for login)
CREATE TABLE managers (
    manager_id SERIAL PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(50) NOT NULL
);

-- Add a default manager account
INSERT INTO managers(username, password) VALUES ('admin', 'admin123');
--customer
INSERT INTO customers (name, type, address, phone, email) VALUES
('John Doe', 'Household', '123 Main Street, Colombo', '0712345678', 'john@gmail.com'),
('Jane Smith', 'Household', '45 Park Avenue, Kandy', '0771234567', 'jane@gmail.com'),
('ABC Company', 'Business', '12 Industrial Road, Colombo', '0112345678', 'abc@company.com'),
('XYZ Corporation', 'Business', '78 Corporate Lane, Galle', '0119876543', 'xyz@corp.com'),
('Government Office', 'Government', '100 State Road, Colombo', '0111122334', 'gov@sl.gov.lk'),
('Michael Perera', 'Household', '56 Temple Road, Kurunegala', '0715566778', 'michael@gmail.com'),
('Nimali Fernando', 'Household', '89 Lake Road, Negombo', '0778899001', 'nimali@gmail.com');

--ut
INSERT INTO utilities (utility_name) VALUES
('Electricity'),
('Water'),
('Gas');

--meter
INSERT INTO meters (customer_id, utility_id, meter_number, installation_date) VALUES
-- Customer 1 (Household)
(1, 1, 'E1001', '2025-01-01'),
(1, 2, 'W1001', '2025-01-01'),
(1, 3, 'G1001', '2025-01-01'),

-- Customer 2 (Household)
(2, 1, 'E1002', '2025-02-01'),
(2, 2, 'W1002', '2025-02-01'),
(2, 3, 'G1002', '2025-02-01'),

-- Customer 3 (Business)
(3, 1, 'E1003', '2025-01-15'),
(3, 2, 'W1003', '2025-01-15'),
(3, 3, 'G1003', '2025-01-15'),

-- Customer 4 (Business)
(4, 1, 'E1004', '2025-03-01'),
(4, 2, 'W1004', '2025-03-01'),
(4, 3, 'G1004', '2025-03-01'),

-- Customer 5 (Government)
(5, 1, 'E1005', '2025-01-10'),
(5, 2, 'W1005', '2025-01-10'),
(5, 3, 'G1005', '2025-01-10');

--meter reading
INSERT INTO meter_readings (meter_id, reading_date, reading_value) VALUES
-- Meter 1 (Electricity - Customer 1)
(1, '2025-10-01', 150.00),
(1, '2025-11-01', 180.00),
(1, '2025-12-01', 210.00),

-- Meter 2 (Water - Customer 1)
(2, '2025-10-01', 25.00),
(2, '2025-11-01', 30.00),
(2, '2025-12-01', 35.00),

-- Meter 3 (Gas - Customer 1)
(3, '2025-10-01', 60.00),
(3, '2025-11-01', 65.00),
(3, '2025-12-01', 70.00),

-- Meter 4 (Electricity - Customer 2)
(4, '2025-12-01', 160.00),

-- Meter 5 (Water - Customer 2)
(5, '2025-12-01', 28.00),

-- Meter 6 (Gas - Customer 2)
(6, '2025-12-01', 55.00);

--tariffs
INSERT INTO tariffs (utility_id, min_range, max_range, price_per_unit) VALUES
-- Electricity Tariffs
(1, 0, 100, 10),
(1, 101, 300, 15),
(1, 301, 1000, 20),

-- Water Tariffs
(2, 0, 50, 5),
(2, 51, 150, 8),
(2, 151, 500, 12),

-- Gas Tariffs
(3, 0, 100, 7),
(3, 101, 300, 10),
(3, 301, 800, 15);

--bills
INSERT INTO bills (customer_id, meter_id, billing_date, due_date, total_amount, status) VALUES
(1, 1, '2025-12-01', '2025-12-10', 120.00, 'Paid'),
(1, 2, '2025-12-01', '2025-12-10', 35.00, 'Paid'),
(1, 3, '2025-12-01', '2025-12-10', 70.00, 'Pending'),

(2, 4, '2025-12-01', '2025-12-12', 160.00, 'Pending'),
(2, 5, '2025-12-01', '2025-12-12', 28.00, 'Paid'),
(2, 6, '2025-12-01', '2025-12-12', 55.00, 'Pending');

--payments
INSERT INTO payments (bill_id, payment_date, amount, payment_method) VALUES
(1, '2025-12-05', 120.00, 'Cash'),
(2, '2025-12-06', 35.00, 'Card'),
(5, '2025-12-07', 28.00, 'Online');

--message
CREATE TABLE messages (
    message_id SERIAL PRIMARY KEY,
    customer_id INT REFERENCES customers(customer_id),
    message_text TEXT NOT NULL,
    sent_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);




