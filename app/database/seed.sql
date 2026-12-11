-- =====================================================================
--  DONNÉES DE DÉMO - Tsenako
--  Comptes de test :
--     admin@example.com  /  Admin123!   (rôle admin)
--     user@example.com   /  User1234!   (rôle user)
--  Les mots de passe ci-dessous sont des empreintes bcrypt, pas du clair.
-- =====================================================================

INSERT INTO users (id, name, email, password_hash, role) VALUES
 (1, 'Administrateur', 'admin@example.com', '$2y$10$eWl8VjJzq33azTEXXsJEVetzFk23CJkzFM1SNe5Q4UcAPG99rnZc2', 'admin'),
 (2, 'Utilisateur Démo', 'user@example.com', '$2y$10$ANn1aIgUPweBMa7G3PX2jOVLTPH/upuO6FVpU6GYv3NgFfUCXxc5C', 'user');

INSERT INTO categories (id, name) VALUES (1, 'Général');

INSERT INTO products (name, sku, description, price, stock, category_id, owner_id) VALUES
 ('Ordinateur portable 15"', 'PRD-001', 'Produit de démonstration : Ordinateur portable 15".', 150000, 3, 1, 2),
 ('Souris sans fil', 'PRD-002', 'Produit de démonstration : Souris sans fil.', 12000, 2, 1, 2),
 ('Clavier mécanique', 'PRD-003', 'Produit de démonstration : Clavier mécanique.', 5000, 8, 1, 2),
 ('Écran 24 pouces', 'PRD-004', 'Produit de démonstration : Écran 24 pouces.', 320000, 40, 1, 2),
 ('Clé USB 64 Go', 'PRD-005', 'Produit de démonstration : Clé USB 64 Go.', 12000, 40, 1, 2),
 ('Disque SSD 512 Go', 'PRD-006', 'Produit de démonstration : Disque SSD 512 Go.', 12000, 8, 1, 2),
 ('Chargeur USB-C', 'PRD-008', 'Produit de démonstration : Chargeur USB-C.', 25000, 15, 1, 2),
 ('Hub USB 4 ports', 'PRD-009', 'Produit de démonstration : Hub USB 4 ports.', 12000, 15, 1, 2),
 ('Tapis de souris', 'PRD-010', 'Produit de démonstration : Tapis de souris.', 12000, 8, 1, 2),
 ('Ramette papier A4', 'PRD-011', 'Produit de démonstration : Ramette papier A4.', 12000, 0, 1, 2),
 ('Stylos bleus (boîte)', 'PRD-012', 'Produit de démonstration : Stylos bleus (boîte).', 1200000, 40, 1, 2),
 ('Classeur A4', 'PRD-013', 'Produit de démonstration : Classeur A4.', 1200000, 25, 1, 2),
 ('Agrafeuse', 'PRD-014', 'Produit de démonstration : Agrafeuse.', 25000, 8, 1, 2),
 ('Chaise de bureau', 'PRD-015', 'Produit de démonstration : Chaise de bureau.', 89000, 120, 1, 2),
 ('Lampe de bureau', 'PRD-016', 'Produit de démonstration : Lampe de bureau.', 89000, 2, 1, 2),
 ('Cahier 200 pages', 'PRD-017', 'Produit de démonstration : Cahier 200 pages.', 320000, 3, 1, 2),
 ('Surligneurs (lot)', 'PRD-018', 'Produit de démonstration : Surligneurs (lot).', 1200000, 40, 1, 2),
 ('Tableau blanc', 'PRD-020', 'Produit de démonstration : Tableau blanc.', 1200000, 120, 1, 2),
 ('Câble Ethernet 5 m', 'PRD-021', 'Produit de démonstration : Câble Ethernet 5 m.', 89000, 120, 1, 2),
 ('Routeur Wi-Fi 6', 'PRD-022', 'Produit de démonstration : Routeur Wi-Fi 6.', 5000, 15, 1, 2),
 ('Switch 8 ports', 'PRD-023', 'Produit de démonstration : Switch 8 ports.', 1200000, 15, 1, 2),
 ('Point d''accès Wi-Fi', 'PRD-024', 'Produit de démonstration : Point d''accès Wi-Fi.', 150000, 0, 1, 2),
 ('Câble fibre 10 m', 'PRD-025', 'Produit de démonstration : Câble fibre 10 m.', 25000, 2, 1, 2),
 ('Prise réseau murale', 'PRD-026', 'Produit de démonstration : Prise réseau murale.', 45000, 15, 1, 2),
 ('Testeur de câble', 'PRD-027', 'Produit de démonstration : Testeur de câble.', 320000, 40, 1, 2),
 ('Pince à sertir', 'PRD-028', 'Produit de démonstration : Pince à sertir.', 25000, 120, 1, 2),
 ('Casque audio', 'PRD-029', 'Produit de démonstration : Casque audio.', 89000, 3, 1, 2),
 ('Enceinte Bluetooth', 'PRD-030', 'Produit de démonstration : Enceinte Bluetooth.', 89000, 40, 1, 2),
 ('Barre de son', 'PRD-032', 'Produit de démonstration : Barre de son.', 45000, 8, 1, 2),
 ('Écouteurs filaires', 'PRD-033', 'Produit de démonstration : Écouteurs filaires.', 25000, 15, 1, 2),
 ('Bras de micro', 'PRD-034', 'Produit de démonstration : Bras de micro.', 25000, 40, 1, 2);

-- Clients de démonstration (créés par l'utilisateur démo).
INSERT INTO customers (name, email, phone, owner_id) VALUES
 ('Rakoto Andry', 'rakoto@example.com', '034 12 345 67', 2),
 ('Rasoa Hery', 'rasoa@example.com', '032 98 765 43', 2);
