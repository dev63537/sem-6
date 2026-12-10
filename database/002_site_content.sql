-- Import once after krishna_studio.sql, including on existing Phase 1 installations.
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

ALTER TABLE gallery_albums ADD COLUMN is_sample BOOLEAN NOT NULL DEFAULT FALSE;
ALTER TABLE enquiries ADD COLUMN submission_key CHAR(64) UNIQUE;

INSERT INTO settings (name,value) VALUES
 ('hours_gu','સોમવારથી શનિવાર, સવારે ૮થી રાત્રે ૮ વાગ્યા સુધી'),
 ('locality_gu','અમરેલી, ગુજરાત'),
 ('address_gu','પોઇન્ટ કોમ્પ્લેક્સ, ડી.એલ.બી. સોસાયટી, અમરેલી, ગુજરાત ૩૬૫૬૦૧'),
 ('owner_gu','અલ્પેશ શેલડિયા'),
 ('facebook_url',''),
 ('logo_path',''),
 ('map_query','')
ON DUPLICATE KEY UPDATE value = value;

INSERT INTO packages (name_en,name_gu,description_en,description_gu,price,is_sample,features_en,features_gu) VALUES
 ('Silver','સિલ્વર','Photography for an intimate celebration.','નાનકડા પ્રસંગની ફોટોગ્રાફી.',15000,TRUE,'Event photography\nEdited digital photographs','પ્રસંગની ફોટોગ્રાફી\nસંપાદિત ડિજિટલ ફોટા'),
 ('Gold','ગોલ્ડ','Photo and film coverage for the wedding day.','લગ્નના દિવસની ફોટોગ્રાફી અને ફિલ્મ.',30000,TRUE,'Wedding photography\nCinematic highlights','લગ્નની ફોટોગ્રાફી\nલગ્નની ટૂંકી ફિલ્મ'),
 ('Platinum','પ્લેટિનમ','Coverage spanning several wedding celebrations.','લગ્નના અનેક પ્રસંગોનું કવરેજ.',50000,TRUE,'Multi-event coverage\nCinematic film\nAlbum options','અનેક પ્રસંગોનું કવરેજ\nલગ્નની ફિલ્મ\nઆલ્બમના વિકલ્પો'),
 ('Custom','તમારી પસંદગી','Tell us your dates and what you want covered.','તમારી તારીખો અને પ્રસંગોની વિગતો જણાવો.',NULL,FALSE,NULL,NULL);

UPDATE services SET description_en = CASE slug
 WHEN 'wedding-photography' THEN 'Candid moments, family portraits, and the rituals that make your wedding yours.'
 WHEN 'wedding-cinematography' THEN 'A cinematic record of your vows, celebrations, and the people who were there.'
 WHEN 'pre-wedding' THEN 'A relaxed portrait session for the two of you before the celebrations begin.'
 WHEN 'engagement' THEN 'Portraits, ring details, and celebrations with the people closest to you.'
 WHEN 'haldi' THEN 'The colour, laughter, and movement of your haldi ceremony.'
 WHEN 'mehndi' THEN 'Henna details, portraits, and candid moments with family and friends.'
 WHEN 'reception' THEN 'Portraits, décor, and dance-floor moments from your reception.'
 WHEN 'wedding-albums' THEN 'A printed way to revisit the people and details of your day.'
 WHEN 'maternity-baby' THEN 'Portraits for expecting parents, newborns, and growing families.'
 WHEN 'fashion-portfolio' THEN 'Portrait and editorial photography for personal or professional portfolios.'
 WHEN 'product-corporate' THEN 'Product imagery and photographic coverage of business events.'
 ELSE 'Tell us about the shoot you have in mind so we can plan the coverage together.' END,
 description_gu = CASE slug
 WHEN 'wedding-photography' THEN 'લગ્નની વિધિઓ, સ્વાભાવિક પળો અને પરિવારના પોર્ટ્રેટ.'
 WHEN 'wedding-cinematography' THEN 'લગ્નની વિધિઓ, ઉજવણી અને સ્વજનોને સાચવતી ફિલ્મ.'
 WHEN 'pre-wedding' THEN 'લગ્નની ઉજવણી પહેલાં તમારા બંનેનું હળવું ફોટોશૂટ.'
 WHEN 'engagement' THEN 'વીંટીની આપ-લે, પોર્ટ્રેટ અને પરિવાર સાથેની ઉજવણી.'
 WHEN 'haldi' THEN 'પીઠીની વિધિના રંગો, હાસ્ય અને આનંદભરી પળો.'
 WHEN 'mehndi' THEN 'મહેંદીની ડિઝાઇન, પોર્ટ્રેટ અને સ્વજનો સાથેની પળો.'
 WHEN 'reception' THEN 'રિસેપ્શનના પોર્ટ્રેટ, સજાવટ અને નૃત્યની પળો.'
 WHEN 'wedding-albums' THEN 'લગ્નની યાદો ફરી માણવા માટે છાપેલું ફોટો આલ્બમ.'
 WHEN 'maternity-baby' THEN 'માતૃત્વ, નવજાત શિશુ અને પરિવાર માટે પોર્ટ્રેટ.'
 WHEN 'fashion-portfolio' THEN 'વ્યક્તિગત અને વ્યાવસાયિક પોર્ટફોલિયો માટે પોર્ટ્રેટ અને ફેશન ફોટોગ્રાફી.'
 WHEN 'product-corporate' THEN 'પ્રોડક્ટની તસવીરો અને વ્યાવસાયિક પ્રસંગોની ફોટોગ્રાફી.'
 ELSE 'તમારા ફોટોશૂટનો વિચાર જણાવો જેથી સાથે મળીને આયોજન કરી શકીએ.' END;

INSERT INTO gallery_albums (category_id,slug,title_en,title_gu,description_en,description_gu,is_published,is_sample)
SELECT id,'soft-light','A wedding in soft light','નરમ પ્રકાશમાં લગ્ન','A warm, documentary approach to wedding portraits.','લગ્નના પોર્ટ્રેટમાં સહજ પળો.',TRUE,TRUE FROM gallery_categories WHERE slug='wedding'
UNION ALL SELECT id,'before-the-day','Before the big day','લગ્ન પહેલાંની પળો','Quiet portraits before the celebrations.','ઉજવણી પહેલાંના શાંત પોર્ટ્રેટ.',TRUE,TRUE FROM gallery_categories WHERE slug='pre-wedding'
UNION ALL SELECT id,'henna-and-gold','Henna & gold','મહેંદી અને સોનેરી આભા','Details from the rituals that bring everyone together.','પરિવારને એકત્ર કરતી વિધિઓની ઝલક.',TRUE,TRUE FROM gallery_categories WHERE slug='mehndi';

INSERT INTO gallery_images (album_id,file_path,caption_en,caption_gu,is_cover,sort_order)
SELECT id,'assets/images/story-wedding.webp','Wedding portraits','લગ્નના પોર્ટ્રેટ',TRUE,1 FROM gallery_albums WHERE slug='soft-light'
UNION ALL SELECT id,'assets/images/story-bridal.webp','Bridal details','દુલ્હનની ઝલક',FALSE,2 FROM gallery_albums WHERE slug='soft-light'
UNION ALL SELECT id,'assets/images/story-couple.webp','Couple portrait','યુગલ પોર્ટ્રેટ',TRUE,1 FROM gallery_albums WHERE slug='before-the-day'
UNION ALL SELECT id,'assets/images/story-ritual.webp','Henna and bangles','મહેંદી અને બંગડીઓ',TRUE,1 FROM gallery_albums WHERE slug='henna-and-gold';

UPDATE services SET image_path = CASE slug
 WHEN 'wedding-photography' THEN 'assets/images/story-wedding.webp'
 WHEN 'wedding-cinematography' THEN 'assets/images/wedding-cover.webp'
 WHEN 'pre-wedding' THEN 'assets/images/story-couple.webp'
 ELSE image_path END;
