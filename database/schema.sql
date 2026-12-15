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

CREATE TABLE IF NOT EXISTS routines (
    id SERIAL PRIMARY KEY,
    name VARCHAR(60) NOT NULL,
    goal VARCHAR(20) NOT NULL CHECK (goal IN ('strength', 'hypertrophy', 'endurance', 'weight_loss', 'mobility')),
    level VARCHAR(20) NOT NULL CHECK (level IN ('beginner', 'intermediate', 'advanced')),
    days_per_week INTEGER NOT NULL CHECK (days_per_week BETWEEN 1 AND 7),
    member_id INTEGER REFERENCES members(id) ON DELETE SET NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS routine_exercises (
    id SERIAL PRIMARY KEY,
    routine_id INTEGER NOT NULL REFERENCES routines(id) ON DELETE CASCADE,
    day_number INTEGER NOT NULL CHECK (day_number BETWEEN 1 AND 7),
    exercise VARCHAR(60) NOT NULL,
    sets INTEGER NOT NULL CHECK (sets BETWEEN 1 AND 10),
    reps INTEGER NOT NULL CHECK (reps BETWEEN 1 AND 100),
    rest_seconds INTEGER NOT NULL CHECK (rest_seconds BETWEEN 0 AND 600)
);

CREATE INDEX IF NOT EXISTS routine_exercises_by_day ON routine_exercises (routine_id, day_number);

INSERT INTO routines (name, goal, level, days_per_week, member_id)
SELECT 'Fuerza básica 3 días', 'strength', 'beginner', 3, m.id
FROM members m
WHERE m.email = 'juan.perez@email.com'
  AND NOT EXISTS (SELECT 1 FROM routines WHERE name = 'Fuerza básica 3 días');

INSERT INTO routines (name, goal, level, days_per_week)
SELECT 'Cardio y movilidad', 'endurance', 'beginner', 2
WHERE NOT EXISTS (SELECT 1 FROM routines WHERE name = 'Cardio y movilidad');

INSERT INTO routine_exercises (routine_id, day_number, exercise, sets, reps, rest_seconds)
SELECT r.id, e.day_number, e.exercise, e.sets, e.reps, e.rest_seconds
FROM routines r
JOIN (VALUES
    ('Fuerza básica 3 días', 1, 'Sentadilla', 4, 8, 120),
    ('Fuerza básica 3 días', 1, 'Press de banca', 4, 8, 120),
    ('Fuerza básica 3 días', 2, 'Peso muerto', 3, 6, 150),
    ('Fuerza básica 3 días', 2, 'Dominadas asistidas', 3, 8, 90),
    ('Fuerza básica 3 días', 3, 'Press militar', 3, 10, 90),
    ('Fuerza básica 3 días', 3, 'Remo con barra', 3, 10, 90),
    ('Cardio y movilidad', 1, 'Saltos de cuerda', 5, 50, 60),
    ('Cardio y movilidad', 1, 'Burpees', 4, 12, 60),
    ('Cardio y movilidad', 2, 'Zancadas caminando', 3, 20, 60),
    ('Cardio y movilidad', 2, 'Estiramiento de cadera', 3, 10, 30)
) AS e(routine_name, day_number, exercise, sets, reps, rest_seconds) ON e.routine_name = r.name
WHERE NOT EXISTS (SELECT 1 FROM routine_exercises x WHERE x.routine_id = r.id);

CREATE TABLE IF NOT EXISTS diet_plans (
    id SERIAL PRIMARY KEY,
    member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE CASCADE,
    week_start DATE NOT NULL CHECK (EXTRACT(ISODOW FROM week_start) = 1),
    daily_calorie_target INTEGER NOT NULL CHECK (daily_calorie_target BETWEEN 1000 AND 5000),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT diet_plans_one_per_member_and_week UNIQUE (member_id, week_start)
);

CREATE TABLE IF NOT EXISTS diet_meals (
    id SERIAL PRIMARY KEY,
    plan_id INTEGER NOT NULL REFERENCES diet_plans(id) ON DELETE CASCADE,
    day_number INTEGER NOT NULL CHECK (day_number BETWEEN 1 AND 7),
    meal_type VARCHAR(20) NOT NULL CHECK (meal_type IN ('breakfast', 'morning_snack', 'lunch', 'afternoon_snack', 'dinner')),
    description VARCHAR(200) NOT NULL,
    calories INTEGER NOT NULL CHECK (calories BETWEEN 0 AND 3000),
    CONSTRAINT diet_meals_one_per_slot UNIQUE (plan_id, day_number, meal_type)
);

INSERT INTO diet_plans (member_id, week_start, daily_calorie_target)
SELECT m.id, DATE '2026-12-14', 2200
FROM members m
WHERE m.email = 'juan.perez@email.com'
ON CONFLICT (member_id, week_start) DO NOTHING;

INSERT INTO diet_meals (plan_id, day_number, meal_type, description, calories)
SELECT p.id, d.day_number, d.meal_type, d.description, d.calories
FROM diet_plans p
JOIN members m ON m.id = p.member_id AND m.email = 'juan.perez@email.com'
CROSS JOIN (VALUES
    (1, 'breakfast', 'Avena con plátano y miel', 450),
    (1, 'morning_snack', 'Yogur griego con nueces', 250),
    (1, 'lunch', 'Pechuga a la plancha con arroz y ensalada', 750),
    (1, 'afternoon_snack', 'Batido de proteína', 300),
    (1, 'dinner', 'Salmón con verduras al vapor', 600),
    (2, 'breakfast', 'Huevos revueltos con pan integral', 400),
    (2, 'lunch', 'Lentejas con arroz', 700),
    (2, 'dinner', 'Tortilla de verduras', 450)
) AS d(day_number, meal_type, description, calories)
WHERE p.week_start = DATE '2026-12-14'
ON CONFLICT (plan_id, day_number, meal_type) DO NOTHING;

CREATE TABLE IF NOT EXISTS access_visits (
    id SERIAL PRIMARY KEY,
    member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE CASCADE,
    checked_in_at TIMESTAMP(0) NOT NULL,
    checked_out_at TIMESTAMP(0),
    CONSTRAINT access_visits_exit_after_entry CHECK (checked_out_at IS NULL OR checked_out_at >= checked_in_at)
);

CREATE UNIQUE INDEX IF NOT EXISTS access_visits_one_open_per_member
    ON access_visits (member_id) WHERE checked_out_at IS NULL;

CREATE INDEX IF NOT EXISTS access_visits_by_entry ON access_visits (checked_in_at DESC);

CREATE TABLE IF NOT EXISTS access_rejections (
    id SERIAL PRIMARY KEY,
    member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE CASCADE,
    attempted_at TIMESTAMP(0) NOT NULL,
    reason VARCHAR(20) NOT NULL CHECK (reason IN ('inactive_member', 'no_membership', 'already_inside'))
);

CREATE INDEX IF NOT EXISTS access_rejections_by_attempt ON access_rejections (attempted_at DESC);

INSERT INTO payments (member_id, membership_type_id, amount, payment_date, payment_method)
SELECT m.id, t.id, t.price, CAST(now() AT TIME ZONE 'America/Guayaquil' AS DATE) - s.days_ago, 'cash'
FROM (VALUES
    ('juan.perez@email.com', 'Mensual', 10),
    ('maria.garcia@email.com', 'Trimestral', 20),
    ('carlos.lopez@email.com', 'Mensual', 45)
) AS s(email, type_name, days_ago)
JOIN members m ON m.email = s.email
JOIN membership_types t ON t.name = s.type_name
WHERE NOT EXISTS (SELECT 1 FROM payments p WHERE p.member_id = m.id);

INSERT INTO access_visits (member_id, checked_in_at, checked_out_at)
SELECT m.id,
       DATE_TRUNC('minute', now() AT TIME ZONE 'America/Guayaquil') - v.entered_ago,
       DATE_TRUNC('minute', now() AT TIME ZONE 'America/Guayaquil') - v.left_ago
FROM (VALUES
    ('maria.garcia@email.com', INTERVAL '1 day 3 hours', INTERVAL '1 day 1 hour 30 minutes'),
    ('juan.perez@email.com', INTERVAL '1 day 2 hours', INTERVAL '1 day 45 minutes'),
    ('juan.perez@email.com', INTERVAL '40 minutes', NULL)
) AS v(email, entered_ago, left_ago)
JOIN members m ON m.email = v.email
WHERE NOT EXISTS (SELECT 1 FROM access_visits);

INSERT INTO access_rejections (member_id, attempted_at, reason)
SELECT m.id,
       DATE_TRUNC('minute', now() AT TIME ZONE 'America/Guayaquil') - INTERVAL '1 day 2 hours 10 minutes',
       'no_membership'
FROM members m
WHERE m.email = 'carlos.lopez@email.com'
  AND NOT EXISTS (SELECT 1 FROM access_rejections);

CREATE TABLE IF NOT EXISTS products (
    id SERIAL PRIMARY KEY,
    sku VARCHAR(20) NOT NULL,
    name VARCHAR(80) NOT NULL,
    category VARCHAR(20) NOT NULL CHECK (category IN ('supplement', 'drink', 'snack', 'apparel', 'accessory')),
    sale_price DECIMAL(10, 2) NOT NULL CHECK (sale_price >= 0 AND sale_price <= 1000),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE UNIQUE INDEX IF NOT EXISTS products_unique_sku ON products (UPPER(sku));

CREATE TABLE IF NOT EXISTS stock_movements (
    id SERIAL PRIMARY KEY,
    product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE RESTRICT,
    movement_type VARCHAR(10) NOT NULL CHECK (movement_type IN ('entry', 'sale')),
    quantity INTEGER NOT NULL CHECK (quantity BETWEEN 1 AND 1000),
    unit_price DECIMAL(10, 2) NOT NULL CHECK (unit_price >= 0 AND unit_price <= 1000),
    member_id INTEGER REFERENCES members(id) ON DELETE SET NULL,
    moved_on DATE NOT NULL,
    notes VARCHAR(200),
    CONSTRAINT stock_movements_buyer_only_on_sale CHECK (movement_type = 'sale' OR member_id IS NULL)
);

CREATE INDEX IF NOT EXISTS stock_movements_by_product ON stock_movements (product_id, moved_on DESC);

CREATE OR REPLACE VIEW product_stock AS
SELECT
    p.id,
    p.sku,
    p.name,
    p.category,
    p.sale_price,
    p.created_at,
    CAST(COALESCE(SUM(CASE mv.movement_type WHEN 'entry' THEN mv.quantity ELSE -mv.quantity END), 0) AS INTEGER) AS stock,
    CAST(COUNT(mv.id) AS INTEGER) AS movement_count
FROM products p
LEFT JOIN stock_movements mv ON mv.product_id = p.id
GROUP BY p.id;

INSERT INTO products (sku, name, category, sale_price) VALUES
    ('SUP-WHEY-01', 'Proteína whey 2 lb', 'supplement', 45.00),
    ('BEB-AGUA-500', 'Agua mineral 500 ml', 'drink', 0.75),
    ('BEB-ISO-600', 'Bebida isotónica 600 ml', 'drink', 1.50),
    ('SNK-BARRA-01', 'Barra de proteína', 'snack', 2.25),
    ('ACC-TOALLA-01', 'Toalla de microfibra', 'accessory', 8.00)
ON CONFLICT DO NOTHING;

INSERT INTO stock_movements (product_id, movement_type, quantity, unit_price, member_id, moved_on)
SELECT p.id, s.movement_type, s.quantity, s.unit_price, m.id,
       CAST(now() AT TIME ZONE 'America/Guayaquil' AS DATE) - s.days_ago
FROM (VALUES
    ('SUP-WHEY-01', 'entry', 10, 30.00, NULL, 14),
    ('BEB-AGUA-500', 'entry', 48, 0.35, NULL, 14),
    ('BEB-ISO-600', 'entry', 24, 0.80, NULL, 14),
    ('SNK-BARRA-01', 'entry', 20, 1.20, NULL, 14),
    ('SUP-WHEY-01', 'sale', 2, 45.00, 'juan.perez@email.com', 6),
    ('BEB-AGUA-500', 'sale', 45, 0.75, NULL, 3),
    ('SNK-BARRA-01', 'sale', 5, 2.25, 'maria.garcia@email.com', 1)
) AS s(sku, movement_type, quantity, unit_price, buyer_email, days_ago)
JOIN products p ON p.sku = s.sku
LEFT JOIN members m ON m.email = s.buyer_email
WHERE NOT EXISTS (SELECT 1 FROM stock_movements);
