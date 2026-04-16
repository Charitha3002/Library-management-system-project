-- Create Database
CREATE DATABASE IF NOT EXISTS library_management;
USE library_management;

-- Users Table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'librarian', 'user') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Books Table
CREATE TABLE IF NOT EXISTS books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    isbn VARCHAR(20) UNIQUE NOT NULL,
    title VARCHAR(255) NOT NULL,
    author VARCHAR(255) NOT NULL,
    category VARCHAR(100),
    total_copies INT DEFAULT 1,
    available_copies INT DEFAULT 1,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Transactions (Circulation) Table
CREATE TABLE IF NOT EXISTS transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    book_id INT,
    issue_date DATE NOT NULL,
    due_date DATE NOT NULL,
    return_date DATE NULL,
    fine_amount DECIMAL(10, 2) DEFAULT 0.00,
    status ENUM('issued', 'returned', 'overdue') DEFAULT 'issued',
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE
);

-- Insert Default Admin (Password: admin123)
-- In a real app, this should be a proper hash. Here we use md5 for demonstration on a simple LAMP stack.
INSERT IGNORE INTO users (name, email, password, role) VALUES 
('System Admin', 'admin@library.local', MD5('admin123'), 'admin');

-- Insert Sample Books
INSERT IGNORE INTO books (isbn, title, author, category, total_copies, available_copies) VALUES
('978-0131103627', 'The C Programming Language', 'Brian W. Kernighan', 'Computer Science', 5, 5),
('978-0201835953', 'The Mythical Man-Month', 'Frederick P. Brooks Jr.', 'Software Engineering', 3, 3),
('978-0321751041', 'Design Patterns', 'Erich Gamma', 'Software Engineering', 4, 4);
