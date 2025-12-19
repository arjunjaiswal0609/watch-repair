create database WatchRepairs;

use WatchRepairs;

CREATE TABLE Users (
    user_id INT PRIMARY KEY IDENTITY(1,1),
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) CHECK (role IN ('customer', 'technician', 'admin')) NOT NULL,
    created_at DATETIME DEFAULT GETDATE()
);

-- Create the Customers table
CREATE TABLE Customers (
    customer_id INT PRIMARY KEY IDENTITY(1,1),
    user_id INT FOREIGN KEY REFERENCES Users(user_id) ON DELETE CASCADE,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    phone_number VARCHAR(20),
    address VARCHAR(255)
);

-- Create the Technicians table
CREATE TABLE Technicians (
    technician_id INT PRIMARY KEY IDENTITY(1,1),
    user_id INT FOREIGN KEY REFERENCES Users(user_id) ON DELETE CASCADE,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    specialty VARCHAR(255)
);

-- Create the Repair_Jobs table
CREATE TABLE Repair_Jobs (
    job_id INT PRIMARY KEY IDENTITY(1,1),
    customer_id INT FOREIGN KEY REFERENCES Customers(customer_id) ON DELETE NO ACTION,
    technician_id INT FOREIGN KEY REFERENCES Technicians(technician_id) ON DELETE NO ACTION,
    watch_brand VARCHAR(100) NOT NULL,
    watch_model VARCHAR(100) NOT NULL,
    issue_description TEXT,
    status VARCHAR(20) CHECK (status IN ('Received', 'In Progress', 'Ready', 'Collected')) NOT NULL,
    estimated_cost DECIMAL(10, 2),
    created_at DATETIME DEFAULT GETDATE(),
    updated_at DATETIME DEFAULT GETDATE()
);

-- Create the Inventory table
CREATE TABLE Inventory (
    part_id INT PRIMARY KEY IDENTITY(1,1),
    part_name VARCHAR(255) NOT NULL,
    stock_quantity INT NOT NULL,
    unit_cost DECIMAL(10, 2) NOT NULL
);

-- Create the Job_Parts table (to track which parts are used for each job)
CREATE TABLE Job_Parts (
    job_part_id INT PRIMARY KEY IDENTITY(1,1),
    job_id INT FOREIGN KEY REFERENCES Repair_Jobs(job_id) ON DELETE CASCADE,
    part_id INT FOREIGN KEY REFERENCES Inventory(part_id) ON DELETE CASCADE,
    quantity_used INT NOT NULL,
    price DECIMAL(10, 2) NOT NULL
);

select * from Users;
select * from Customers;
select * from Repair_Jobs;
select * from Technicians;
select * from Job_Parts;
select * from Inventory;

select * from Users;
select * from Users;