-- Per-line customer notes (e.g. River Ready Box color selections).
ALTER TABLE order_items ADD COLUMN line_note TEXT;
