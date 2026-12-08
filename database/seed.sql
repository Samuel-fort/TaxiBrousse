INSERT INTO users (id, last_name, first_name, email, password_hash, phone, role, status) VALUES
(1, 'Rakoto', 'Aina', 'admin@demo.mg', '$2y$10$NuA8EeZBahQbtcPa/o4/IO30oSD4reFQB8wDfcRT5UHie6k1XLAVa', '0340000001', 'admin', 'active'),
(2, 'Rabe', 'Tiana', 'manager@demo.mg', '$2y$10$C/jksIqLnXqidnhhiMS51OFRaTHBzuASjMbuZjuPZ488Tj.qnUxDu', '0340000002', 'manager', 'active'),
(3, 'Andry', 'Miora', 'user@demo.mg', '$2y$10$as.5kQNSrajqkQXx3htpku9bSq.Jjl7uWLO.SQCwt91175I7657ou', '0340000003', 'user', 'active');

INSERT INTO customers (id, last_name, first_name, phone, cin) VALUES
(1, 'Randria', 'Lova', '0321000001', '101001234567'),
(2, 'Rasoanaivo', 'Hery', '0321000002', '101001234568'),
(3, 'Rakotoarisoa', 'Fara', '0321000003', '101001234569'),
(4, 'Razanamasy', 'Tojo', '0321000004', '101001234570'),
(5, 'Ravelo', 'Mamy', '0321000005', '101001234571'),
(6, 'Rajaonarison', 'Solo', '0321000006', '101001234572'),
(7, 'Ramanantsoa', 'Noro', '0321000007', '101001234573'),
(8, 'Raharisoa', 'Tovo', '0321000008', '101001234574'),
(9, 'Rakotomalala', 'Hanta', '0321000009', '101001234575'),
(10, 'Razafindrakoto', 'Kanto', '0321000010', '101001234576'),
(11, 'Rasolo', 'Mialy', '0321000011', '101001234577'),
(12, 'Ravelomanana', 'Feno', '0321000012', '101001234578'),
(13, 'Rakotondrabe', 'Lita', '0321000013', '101001234579'),
(14, 'Randrianasolo', 'Bema', '0321000014', '101001234580'),
(15, 'Rajaobelina', 'Sitraka', '0321000015', '101001234581'),
(16, 'Rasoazanany', 'Voara', '0321000016', '101001234582'),
(17, 'Rakotovao', 'Tiana', '0321000017', '101001234583'),
(18, 'Razafimahatratra', 'Lala', '0321000018', '101001234584'),
(19, 'Ramiandrisoa', 'Nantenaina', '0321000019', '101001234585'),
(20, 'Ratsimbazafy', 'Haja', '0321000020', '101001234586'),
(21, 'Ranaivo', 'Manda', '0321000021', '101001234587'),
(22, 'Ramanankavana', 'Faly', '0321000022', '101001234588'),
(23, 'Rakotoniaina', 'Voahirana', '0321000023', '101001234589'),
(24, 'Randriamanantena', 'Toky', '0321000024', '101001234590'),
(25, 'Rasolofoniaina', 'Hasina', '0321000025', '101001234591');

INSERT INTO categories (id, name, origin, destination) VALUES
(1, 'Antananarivo - Toamasina', 'Antananarivo', 'Toamasina'),
(2, 'Antananarivo - Fianarantsoa', 'Antananarivo', 'Fianarantsoa'),
(3, 'Antananarivo - Mahajanga', 'Antananarivo', 'Mahajanga'),
(4, 'Antananarivo - Antsirabe', 'Antananarivo', 'Antsirabe');

INSERT INTO products (id, category_id, departure_at, price, seats) VALUES
(1, 1, datetime('now', '+1 day', 'start of day', '+6 hours'), 60000, 15),
(2, 2, datetime('now', '+2 days', 'start of day', '+6 hours'), 50000, 15),
(3, 3, datetime('now', '+3 days', 'start of day', '+6 hours'), 70000, 15),
(4, 4, datetime('now', '+4 days', 'start of day', '+6 hours'), 25000, 15),
(5, 1, datetime('now', '+5 days', 'start of day', '+6 hours'), 60000, 15),
(6, 2, datetime('now', '+6 days', 'start of day', '+6 hours'), 50000, 15),
(7, 3, datetime('now', '+7 days', 'start of day', '+6 hours'), 70000, 15),
(8, 4, datetime('now', '+8 days', 'start of day', '+6 hours'), 25000, 15),
(9, 1, datetime('now', '+9 days', 'start of day', '+6 hours'), 60000, 15),
(10, 2, datetime('now', '+10 days', 'start of day', '+6 hours'), 50000, 15);

INSERT INTO orders (id, customer_id, user_id, status, paid) VALUES
(1, 1, 3, 'confirmed', 1),
(2, 2, 3, 'confirmed', 0),
(3, 3, 3, 'confirmed', 1),
(4, 4, 3, 'confirmed', 0),
(5, 5, 3, 'confirmed', 1),
(6, 6, 3, 'confirmed', 0),
(7, 7, 3, 'confirmed', 1),
(8, 8, 3, 'confirmed', 0);

INSERT INTO order_lines (order_id, product_id, quantity, unit_price) VALUES
(1, 1, 2, 60000),
(2, 2, 1, 50000),
(3, 3, 3, 70000),
(4, 4, 2, 25000),
(5, 5, 1, 60000),
(6, 6, 2, 50000),
(7, 7, 1, 70000),
(8, 8, 4, 25000);
