-- Script de creación de base de datos para el sistema de Gimnasio
-- Este script crea las tablas en el SERVIDOR de base de datos PostgreSQL

-- Crear base de datos (ejecutar como superusuario)
-- CREATE DATABASE gimnasio_db;
-- \c gimnasio_db;

-- Tabla de Miembros
CREATE TABLE IF NOT EXISTS members (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    registration_date DATE NOT NULL DEFAULT CURRENT_DATE,
    status VARCHAR(20) DEFAULT 'active' CHECK (status IN ('active', 'inactive', 'suspended')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de Clases
CREATE TABLE IF NOT EXISTS classes (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    instructor VARCHAR(100) NOT NULL,
    schedule_time TIME NOT NULL,
    schedule_days VARCHAR(50) NOT NULL, -- Ej: 'Lunes, Miércoles, Viernes'
    capacity INTEGER NOT NULL CHECK (capacity > 0),
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de Tipos de Membresía
CREATE TABLE IF NOT EXISTS membership_types (
    id SERIAL PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    price DECIMAL(10, 2) NOT NULL CHECK (price >= 0),
    duration_days INTEGER NOT NULL CHECK (duration_days > 0),
    description TEXT
);

-- Tabla de Pagos
CREATE TABLE IF NOT EXISTS payments (
    id SERIAL PRIMARY KEY,
    member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE CASCADE,
    membership_type_id INTEGER NOT NULL REFERENCES membership_types(id),
    amount DECIMAL(10, 2) NOT NULL CHECK (amount >= 0),
    payment_date DATE NOT NULL DEFAULT CURRENT_DATE,
    payment_method VARCHAR(50) DEFAULT 'cash' CHECK (payment_method IN ('cash', 'card', 'transfer')),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insertar datos de ejemplo para tipos de membresía
INSERT INTO membership_types (name, price, duration_days, description) VALUES
    ('Mensual', 50.00, 30, 'Membresía mensual estándar'),
    ('Trimestral', 135.00, 90, 'Membresía trimestral con descuento'),
    ('Anual', 500.00, 365, 'Membresía anual con máximo descuento')
ON CONFLICT (name) DO NOTHING;

-- Insertar datos de ejemplo
INSERT INTO members (name, email, phone, registration_date) VALUES
    ('Juan Pérez', 'juan.perez@email.com', '0987654321', '2024-01-15'),
    ('María García', 'maria.garcia@email.com', '0987654322', '2024-02-20'),
    ('Carlos López', 'carlos.lopez@email.com', '0987654323', '2024-03-10')
ON CONFLICT (email) DO NOTHING;

INSERT INTO classes (name, instructor, schedule_time, schedule_days, capacity, description) VALUES
    ('Yoga Matutino', 'Ana Martínez', '08:00:00', 'Lunes, Miércoles, Viernes', 20, 'Clase de yoga para principiantes'),
    ('CrossFit', 'Pedro Rodríguez', '18:00:00', 'Martes, Jueves, Sábado', 15, 'Entrenamiento de alta intensidad'),
    ('Pilates', 'Laura Sánchez', '10:00:00', 'Lunes, Miércoles, Viernes', 18, 'Clase de pilates para fortalecimiento')
ON CONFLICT DO NOTHING;

CREATE TABLE IF NOT EXISTS lockers (
    id SERIAL PRIMARY KEY,
    code VARCHAR(10) NOT NULL UNIQUE,
    location VARCHAR(50) NOT NULL,
    size VARCHAR(10) NOT NULL DEFAULT 'medium' CHECK (size IN ('small', 'medium', 'large')),
    monthly_fee DECIMAL(10, 2) NOT NULL DEFAULT 0 CHECK (monthly_fee >= 0),
    under_maintenance BOOLEAN NOT NULL DEFAULT FALSE,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS locker_assignments (
    id SERIAL PRIMARY KEY,
    locker_id INTEGER NOT NULL REFERENCES lockers(id) ON DELETE RESTRICT,
    member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE CASCADE,
    assigned_on DATE NOT NULL DEFAULT CURRENT_DATE,
    expires_on DATE,
    released_on DATE,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT locker_assignments_expiry_after_start CHECK (expires_on IS NULL OR expires_on >= assigned_on),
    CONSTRAINT locker_assignments_release_after_start CHECK (released_on IS NULL OR released_on >= assigned_on)
);

CREATE UNIQUE INDEX IF NOT EXISTS locker_assignments_one_active_per_locker
    ON locker_assignments (locker_id) WHERE released_on IS NULL;

CREATE UNIQUE INDEX IF NOT EXISTS locker_assignments_one_active_per_member
    ON locker_assignments (member_id) WHERE released_on IS NULL;

CREATE OR REPLACE VIEW locker_overview AS
SELECT
    l.id,
    l.code,
    l.location,
    l.size,
    l.monthly_fee,
    l.under_maintenance,
    l.notes,
    l.created_at,
    a.id AS assignment_id,
    a.member_id,
    m.name AS member_name,
    a.assigned_on,
    a.expires_on,
    CASE
        WHEN l.under_maintenance THEN 'maintenance'
        WHEN a.id IS NOT NULL THEN 'occupied'
        ELSE 'available'
    END AS state
FROM lockers l
LEFT JOIN locker_assignments a ON a.locker_id = l.id AND a.released_on IS NULL
LEFT JOIN members m ON m.id = a.member_id;

INSERT INTO lockers (code, location, size, monthly_fee, under_maintenance) VALUES
    ('A-01', 'Vestidor hombres', 'medium', 5.00, FALSE),
    ('A-02', 'Vestidor hombres', 'medium', 5.00, FALSE),
    ('A-03', 'Vestidor hombres', 'large', 8.00, FALSE),
    ('B-01', 'Vestidor mujeres', 'medium', 5.00, FALSE),
    ('B-02', 'Vestidor mujeres', 'small', 3.00, TRUE),
    ('B-03', 'Vestidor mujeres', 'large', 8.00, FALSE)
ON CONFLICT (code) DO NOTHING;

INSERT INTO locker_assignments (locker_id, member_id, assigned_on, expires_on)
SELECT l.id, m.id, DATE '2026-12-01', DATE '2027-03-01'
FROM lockers l
JOIN members m ON m.email = 'juan.perez@email.com'
WHERE l.code = 'A-02'
ON CONFLICT DO NOTHING;


CREATE TABLE IF NOT EXISTS services (
    id SERIAL PRIMARY KEY,
    name VARCHAR(60) NOT NULL,
    category VARCHAR(20) NOT NULL CHECK (category IN ('training', 'wellness', 'nutrition', 'evaluation')),
    description TEXT,
    price DECIMAL(10, 2) NOT NULL CHECK (price >= 0 AND price <= 1000),
    duration_minutes INTEGER NOT NULL CHECK (duration_minutes BETWEEN 5 AND 480),
    active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE UNIQUE INDEX IF NOT EXISTS services_unique_name ON services (LOWER(name));

INSERT INTO services (name, category, description, price, duration_minutes, active) VALUES
    ('Entrenamiento personal', 'training', 'Sesión uno a uno con un entrenador', 15.00, 60, TRUE),
    ('Evaluación física', 'evaluation', 'Peso, medidas y composición corporal', 10.00, 30, TRUE),
    ('Asesoría nutricional', 'nutrition', 'Consulta con plan de alimentación', 20.00, 45, TRUE),
    ('Sauna', 'wellness', NULL, 5.00, 30, TRUE),
    ('Masaje deportivo', 'wellness', 'Suspendido hasta contratar masajista', 25.00, 50, FALSE)
ON CONFLICT DO NOTHING;
