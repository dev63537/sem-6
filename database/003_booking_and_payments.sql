-- Import once after 002_site_content.sql.
ALTER TABLE bookings
    ADD COLUMN contact_name VARCHAR(150),
    ADD COLUMN contact_email VARCHAR(254);
ALTER TABLE payments ADD COLUMN submission_key CHAR(64) UNIQUE;
INSERT INTO settings (name,value) VALUES ('hero_image','assets/images/wedding-cover.webp'), ('hero_is_sample','1');
