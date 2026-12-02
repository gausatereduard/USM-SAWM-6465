CREATE TABLE users (
    id INTEGER PRIMARY KEY,
    email TEXT NOT NULL COLLATE NOCASE UNIQUE,
    password_hash TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'user' CHECK (role IN ('admin', 'user')),
    account_type TEXT NOT NULL CHECK (account_type IN ('person', 'business')),
    idno TEXT UNIQUE,
    CHECK ((account_type = 'person' AND idno IS NULL) OR
           (account_type = 'business' AND idno IS NOT NULL AND
            length(idno) = 13 AND idno NOT GLOB '*[^0-9]*'))
) STRICT;

CREATE TABLE categories (
    id INTEGER PRIMARY KEY,
    name TEXT NOT NULL UNIQUE CHECK (length(trim(name)) > 0)
) STRICT;

CREATE TABLE listings (
    id INTEGER PRIMARY KEY,
    seller_id INTEGER NOT NULL REFERENCES users(id),
    category_id INTEGER NOT NULL REFERENCES categories(id) ON DELETE RESTRICT,
    make TEXT NOT NULL CHECK (length(trim(make)) > 0),
    model TEXT NOT NULL CHECK (length(trim(model)) > 0),
    year INTEGER NOT NULL CHECK (year BETWEEN 1886 AND 9999),
    seats INTEGER NOT NULL CHECK (seats > 0),
    description TEXT NOT NULL,
    price_bani INTEGER NOT NULL CHECK (price_bani > 0),
    status TEXT NOT NULL DEFAULT 'available' CHECK (status IN ('available', 'sold'))
) STRICT;

CREATE INDEX listings_by_category ON listings(category_id);
CREATE INDEX listings_by_seller ON listings(seller_id);

CREATE TABLE inquiries (
    id INTEGER PRIMARY KEY,
    listing_id INTEGER NOT NULL REFERENCES listings(id),
    buyer_id INTEGER REFERENCES users(id),
    contact_email TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
) STRICT;

CREATE INDEX inquiries_by_listing ON inquiries(listing_id);
CREATE INDEX inquiries_by_buyer ON inquiries(buyer_id);

CREATE TRIGGER require_available_listing BEFORE INSERT ON inquiries
WHEN (SELECT status FROM listings WHERE id = NEW.listing_id) = 'sold'
BEGIN
    SELECT RAISE(ABORT, 'listing_sold');
END;
