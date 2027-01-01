USE quickprint_queue;

INSERT IGNORE INTO settings (name, value) VALUES ('down_payment_copies', '20');
INSERT IGNORE INTO users (name, email, password_hash, role) VALUES ('Print Shop Staff', 'staff@quickprint.local', '$2y$10$FVzw.Vu8X7fv/VN3xY619ezXmRHu0dgShtC79uybNSx8pOoXdeeYu', 'staff');