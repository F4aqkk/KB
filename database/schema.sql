CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL CHECK (length(name) BETWEEN 2 AND 80),
    email TEXT NOT NULL UNIQUE COLLATE NOCASE,
    password_hash TEXT NOT NULL,
    bio TEXT NOT NULL DEFAULT '' CHECK (length(bio) <= 1000),
    skills TEXT NOT NULL DEFAULT '' CHECK (length(skills) <= 300),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS offers (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL REFERENCES users(id),
    title TEXT NOT NULL CHECK (length(title) BETWEEN 3 AND 100),
    description TEXT NOT NULL CHECK (length(description) BETWEEN 1 AND 2000),
    type TEXT NOT NULL CHECK (type IN ('offer', 'seek')),
    category TEXT NOT NULL CHECK (category IN ('programming', 'design', 'math', 'other')),
    status TEXT NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'closed', 'deleted')),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT
);

CREATE TABLE IF NOT EXISTS requests (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    offer_id INTEGER NOT NULL REFERENCES offers(id),
    sender_id INTEGER NOT NULL REFERENCES users(id),
    receiver_id INTEGER NOT NULL REFERENCES users(id),
    message TEXT NOT NULL CHECK (length(message) BETWEEN 1 AND 1000),
    status TEXT NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'accepted', 'rejected', 'cancelled')),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT,
    CHECK (sender_id <> receiver_id),
    UNIQUE (offer_id, sender_id)
);

CREATE INDEX IF NOT EXISTS idx_offers_user ON offers(user_id);
CREATE INDEX IF NOT EXISTS idx_offers_catalog ON offers(status, created_at DESC, id DESC);
CREATE INDEX IF NOT EXISTS idx_requests_sender ON requests(sender_id, id DESC);
CREATE INDEX IF NOT EXISTS idx_requests_receiver ON requests(receiver_id, id DESC);
