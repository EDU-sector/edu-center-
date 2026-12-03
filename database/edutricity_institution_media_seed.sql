-- EduTricity: direct image URL seed for the existing institution_media table
-- This script stores remote image URLs; it does not download image binaries.
-- Each record is matched by institution name + city, not by assumed numeric IDs.
-- Re-runnable: an identical media_url for the same institution is not inserted twice.
-- Run after selecting the `edutricity` database in phpMyAdmin.

USE `edutricity`;

START TRANSACTION;

-- Amity University Punjab (Mohali)
INSERT INTO `institution_media`
  (`institution_id`, `media_url`, `source_url`, `alt_text`, `is_primary`, `display_order`) 
SELECT i.`id`,
  'https://mohali.amity.edu/category/campus/1.jpg',
  'https://mohali.amity.edu/campus-infrastructure.aspx',
  'Exterior of the Amity University Punjab academic building at Mohali.',
  CASE WHEN EXISTS (
    SELECT 1 FROM `institution_media` m
    WHERE m.`institution_id` = i.`id` AND m.`is_primary` = 1
  ) THEN 0 ELSE 1 END,
  COALESCE((SELECT MAX(m2.`display_order`) + 1 FROM `institution_media` m2 WHERE m2.`institution_id` = i.`id`), 1)
FROM `institutions` i
JOIN `locations` l ON l.`id` = i.`city_id`
WHERE i.`name` = 'Amity University Punjab' AND l.`city` = 'Mohali'
  AND NOT EXISTS (
    SELECT 1 FROM `institution_media` existing_media
    WHERE existing_media.`institution_id` = i.`id` AND existing_media.`media_url` = 'https://mohali.amity.edu/category/campus/1.jpg'
  )
LIMIT 1;

-- CCET (Degree Wing) (Chandigarh)
INSERT INTO `institution_media`
  (`institution_id`, `media_url`, `source_url`, `alt_text`, `is_primary`, `display_order`) 
SELECT i.`id`,
  'https://image-static.collegedunia.com/public/college_data/images/campusimage/1449832223cc5.JPG',
  'https://collegedunia.com/university/5553-chandigarh-college-of-engineering-and-technology-ccet-chandigarh/gallery',
  'Triangular red-and-white entrance canopy at Chandigarh College of Engineering and Technology.',
  CASE WHEN EXISTS (
    SELECT 1 FROM `institution_media` m
    WHERE m.`institution_id` = i.`id` AND m.`is_primary` = 1
  ) THEN 0 ELSE 1 END,
  COALESCE((SELECT MAX(m2.`display_order`) + 1 FROM `institution_media` m2 WHERE m2.`institution_id` = i.`id`), 1)
FROM `institutions` i
JOIN `locations` l ON l.`id` = i.`city_id`
WHERE i.`name` = 'CCET (Degree Wing)' AND l.`city` = 'Chandigarh'
  AND NOT EXISTS (
    SELECT 1 FROM `institution_media` existing_media
    WHERE existing_media.`institution_id` = i.`id` AND existing_media.`media_url` = 'https://image-static.collegedunia.com/public/college_data/images/campusimage/1449832223cc5.JPG'
  )
LIMIT 1;

-- CEC / CGC College of Engineering, CGC Landran (Mohali)
INSERT INTO `institution_media`
  (`institution_id`, `media_url`, `source_url`, `alt_text`, `is_primary`, `display_order`) 
SELECT i.`id`,
  'https://files.yappe.in/place/full/cgc-college-of-mark-zuckerberg-block-11-8195429.webp',
  'https://yappe.in/punjab/sahibzada-ajit-singh-nagar/cgc-college-of-mark-zuckerberg-block-11/956377',
  'Aerial view of the CGC College of Engineering campus at Landran, Mohali.',
  CASE WHEN EXISTS (
    SELECT 1 FROM `institution_media` m
    WHERE m.`institution_id` = i.`id` AND m.`is_primary` = 1
  ) THEN 0 ELSE 1 END,
  COALESCE((SELECT MAX(m2.`display_order`) + 1 FROM `institution_media` m2 WHERE m2.`institution_id` = i.`id`), 1)
FROM `institutions` i
JOIN `locations` l ON l.`id` = i.`city_id`
WHERE i.`name` = 'CEC / CGC College of Engineering, CGC Landran' AND l.`city` = 'Mohali'
  AND NOT EXISTS (
    SELECT 1 FROM `institution_media` existing_media
    WHERE existing_media.`institution_id` = i.`id` AND existing_media.`media_url` = 'https://files.yappe.in/place/full/cgc-college-of-mark-zuckerberg-block-11-8195429.webp'
  )
LIMIT 1;

-- CGC Jhanjeri (Mohali)
INSERT INTO `institution_media`
  (`institution_id`, `media_url`, `source_url`, `alt_text`, `is_primary`, `display_order`) 
SELECT i.`id`,
  'https://media.licdn.com/dms/image/v2/D5605AQH3p-ZdbKGLvg/videocover-high/videocover-high/0/1731301251607?e=2147483647&t=Qq3sukqTpkR5Ski6JUXNjOr1VoFi-yRypEiNhw_bgs8&v=beta',
  'https://www.linkedin.com/posts/cgc-jhanjeri_cgcjhanjeri-maldives-academicexchange-activity-7261603871632818177-7v0-',
  'Aerial photograph of the Chandigarh Group of Colleges Jhanjeri campus.',
  CASE WHEN EXISTS (
    SELECT 1 FROM `institution_media` m
    WHERE m.`institution_id` = i.`id` AND m.`is_primary` = 1
  ) THEN 0 ELSE 1 END,
  COALESCE((SELECT MAX(m2.`display_order`) + 1 FROM `institution_media` m2 WHERE m2.`institution_id` = i.`id`), 1)
FROM `institutions` i
JOIN `locations` l ON l.`id` = i.`city_id`
WHERE i.`name` = 'CGC Jhanjeri' AND l.`city` = 'Mohali'
  AND NOT EXISTS (
    SELECT 1 FROM `institution_media` existing_media
    WHERE existing_media.`institution_id` = i.`id` AND existing_media.`media_url` = 'https://media.licdn.com/dms/image/v2/D5605AQH3p-ZdbKGLvg/videocover-high/videocover-high/0/1731301251607?e=2147483647&t=Qq3sukqTpkR5Ski6JUXNjOr1VoFi-yRypEiNhw_bgs8&v=beta'
  )
LIMIT 1;

-- Chandigarh University (Mohali)
INSERT INTO `institution_media`
  (`institution_id`, `media_url`, `source_url`, `alt_text`, `is_primary`, `display_order`) 
SELECT i.`id`,
  'https://images.indianexpress.com/2025/09/CU.jpg?w=1200',
  'https://indianexpress.com/article/cities/chandigarh/nirf-2025-chandigarh-university-again-bags-overall-top-rank-from-punjab-10230847/',
  'Red-brick campus entrance building at Chandigarh University, Gharuan, Mohali.',
  CASE WHEN EXISTS (
    SELECT 1 FROM `institution_media` m
    WHERE m.`institution_id` = i.`id` AND m.`is_primary` = 1
  ) THEN 0 ELSE 1 END,
  COALESCE((SELECT MAX(m2.`display_order`) + 1 FROM `institution_media` m2 WHERE m2.`institution_id` = i.`id`), 1)
FROM `institutions` i
JOIN `locations` l ON l.`id` = i.`city_id`
WHERE i.`name` = 'Chandigarh University' AND l.`city` = 'Mohali'
  AND NOT EXISTS (
    SELECT 1 FROM `institution_media` existing_media
    WHERE existing_media.`institution_id` = i.`id` AND existing_media.`media_url` = 'https://images.indianexpress.com/2025/09/CU.jpg?w=1200'
  )
LIMIT 1;

-- Chitkara University (Rajpura)
INSERT INTO `institution_media`
  (`institution_id`, `media_url`, `source_url`, `alt_text`, `is_primary`, `display_order`) 
SELECT i.`id`,
  'https://images.mindtrip.ai/attractions/d886/b971/07b6/6547/069b/007f/8709/6725',
  'https://mindtrip.ai/attraction/rajpura-punjab/chitkara-university/at-JSzTsE2r',
  'Front entrance of Chitkara University with Fleming Block signage.',
  CASE WHEN EXISTS (
    SELECT 1 FROM `institution_media` m
    WHERE m.`institution_id` = i.`id` AND m.`is_primary` = 1
  ) THEN 0 ELSE 1 END,
  COALESCE((SELECT MAX(m2.`display_order`) + 1 FROM `institution_media` m2 WHERE m2.`institution_id` = i.`id`), 1)
FROM `institutions` i
JOIN `locations` l ON l.`id` = i.`city_id`
WHERE i.`name` = 'Chitkara University' AND l.`city` = 'Rajpura'
  AND NOT EXISTS (
    SELECT 1 FROM `institution_media` existing_media
    WHERE existing_media.`institution_id` = i.`id` AND existing_media.`media_url` = 'https://images.mindtrip.ai/attractions/d886/b971/07b6/6547/069b/007f/8709/6725'
  )
LIMIT 1;

-- DAV College, Sector 10 (Chandigarh)
INSERT INTO `institution_media`
  (`institution_id`, `media_url`, `source_url`, `alt_text`, `is_primary`, `display_order`) 
SELECT i.`id`,
  'https://assets.collegedunia.com/public/college_data/images/appImage/891_Davcover.jpg?h=175&mode=stretch&w=311',
  'https://collegedunia.com/college-compare/dav-college-chandigarh-vs-mcm-dav-3695-3695',
  'Gated main entrance of DAV College, Sector 10, Chandigarh.',
  CASE WHEN EXISTS (
    SELECT 1 FROM `institution_media` m
    WHERE m.`institution_id` = i.`id` AND m.`is_primary` = 1
  ) THEN 0 ELSE 1 END,
  COALESCE((SELECT MAX(m2.`display_order`) + 1 FROM `institution_media` m2 WHERE m2.`institution_id` = i.`id`), 1)
FROM `institutions` i
JOIN `locations` l ON l.`id` = i.`city_id`
WHERE i.`name` = 'DAV College, Sector 10' AND l.`city` = 'Chandigarh'
  AND NOT EXISTS (
    SELECT 1 FROM `institution_media` existing_media
    WHERE existing_media.`institution_id` = i.`id` AND existing_media.`media_url` = 'https://assets.collegedunia.com/public/college_data/images/appImage/891_Davcover.jpg?h=175&mode=stretch&w=311'
  )
LIMIT 1;

-- GGDSD College, Sector 32 (Chandigarh)
INSERT INTO `institution_media`
  (`institution_id`, `media_url`, `source_url`, `alt_text`, `is_primary`, `display_order`) 
SELECT i.`id`,
  'https://cache.careers360.mobi/media/colleges/reviews/2023/8/18/210904/2021-03-11.jpg',
  'https://www.careers360.com/colleges/goswami-ganesh-dutta-sanatan-dharma-college-chandigarh/reviews?page=2',
  'Academic blocks and courtyard at Goswami Ganesh Dutta Sanatan Dharma College, Sector 32, Chandigarh.',
  CASE WHEN EXISTS (
    SELECT 1 FROM `institution_media` m
    WHERE m.`institution_id` = i.`id` AND m.`is_primary` = 1
  ) THEN 0 ELSE 1 END,
  COALESCE((SELECT MAX(m2.`display_order`) + 1 FROM `institution_media` m2 WHERE m2.`institution_id` = i.`id`), 1)
FROM `institutions` i
JOIN `locations` l ON l.`id` = i.`city_id`
WHERE i.`name` = 'GGDSD College, Sector 32' AND l.`city` = 'Chandigarh'
  AND NOT EXISTS (
    SELECT 1 FROM `institution_media` existing_media
    WHERE existing_media.`institution_id` = i.`id` AND existing_media.`media_url` = 'https://cache.careers360.mobi/media/colleges/reviews/2023/8/18/210904/2021-03-11.jpg'
  )
LIMIT 1;

-- Government Home Science College, Sector 10 (Chandigarh)
INSERT INTO `institution_media`
  (`institution_id`, `media_url`, `source_url`, `alt_text`, `is_primary`, `display_order`) 
SELECT i.`id`,
  'https://upload.wikimedia.org/wikipedia/commons/f/fd/Government_Home_Science_College.jpg',
  'https://commons.wikimedia.org/wiki/File:Government_Home_Science_College.jpg',
  'Red-brick multi-storey building of Government Home Science College, Sector 10, Chandigarh.',
  CASE WHEN EXISTS (
    SELECT 1 FROM `institution_media` m
    WHERE m.`institution_id` = i.`id` AND m.`is_primary` = 1
  ) THEN 0 ELSE 1 END,
  COALESCE((SELECT MAX(m2.`display_order`) + 1 FROM `institution_media` m2 WHERE m2.`institution_id` = i.`id`), 1)
FROM `institutions` i
JOIN `locations` l ON l.`id` = i.`city_id`
WHERE i.`name` = 'Government Home Science College, Sector 10' AND l.`city` = 'Chandigarh'
  AND NOT EXISTS (
    SELECT 1 FROM `institution_media` existing_media
    WHERE existing_media.`institution_id` = i.`id` AND existing_media.`media_url` = 'https://upload.wikimedia.org/wikipedia/commons/f/fd/Government_Home_Science_College.jpg'
  )
LIMIT 1;

-- Government Medical College & Hospital (GMCH-32) (Chandigarh)
INSERT INTO `institution_media`
  (`institution_id`, `media_url`, `source_url`, `alt_text`, `is_primary`, `display_order`) 
SELECT i.`id`,
  'https://media.edexlive.com/edexlive/2025-03-25/wme9z7y3/GMCH-32?ar=40%3A21&auto=format%2Ccompress&enlarge=true&mode=crop&ogImage=true&overlay=false&overlay_position=bottom&overlay_width=100&w=1200',
  'https://www.edexlive.com/news/supreme-court-clarifies-verdict-orders-gmch-32-to-proceed-with-neet-pg-counselling',
  'Exterior of Government Medical College and Hospital, Sector 32, Chandigarh.',
  CASE WHEN EXISTS (
    SELECT 1 FROM `institution_media` m
    WHERE m.`institution_id` = i.`id` AND m.`is_primary` = 1
  ) THEN 0 ELSE 1 END,
  COALESCE((SELECT MAX(m2.`display_order`) + 1 FROM `institution_media` m2 WHERE m2.`institution_id` = i.`id`), 1)
FROM `institutions` i
JOIN `locations` l ON l.`id` = i.`city_id`
WHERE i.`name` = 'Government Medical College & Hospital (GMCH-32)' AND l.`city` = 'Chandigarh'
  AND NOT EXISTS (
    SELECT 1 FROM `institution_media` existing_media
    WHERE existing_media.`institution_id` = i.`id` AND existing_media.`media_url` = 'https://media.edexlive.com/edexlive/2025-03-25/wme9z7y3/GMCH-32?ar=40%3A21&auto=format%2Ccompress&enlarge=true&mode=crop&ogImage=true&overlay=false&overlay_position=bottom&overlay_width=100&w=1200'
  )
LIMIT 1;

-- IISER Mohali (Mohali)
INSERT INTO `institution_media`
  (`institution_id`, `media_url`, `source_url`, `alt_text`, `is_primary`, `display_order`) 
SELECT i.`id`,
  'https://images.indianexpress.com/2019/11/iiser-759-1.jpg?w=1200',
  'https://indianexpress.com/article/cities/chandigarh/science-and-sensibility-iiser-mohali-6116473/lite/',
  'Main entrance arch of the Indian Institute of Science Education and Research, Mohali.',
  CASE WHEN EXISTS (
    SELECT 1 FROM `institution_media` m
    WHERE m.`institution_id` = i.`id` AND m.`is_primary` = 1
  ) THEN 0 ELSE 1 END,
  COALESCE((SELECT MAX(m2.`display_order`) + 1 FROM `institution_media` m2 WHERE m2.`institution_id` = i.`id`), 1)
FROM `institutions` i
JOIN `locations` l ON l.`id` = i.`city_id`
WHERE i.`name` = 'IISER Mohali' AND l.`city` = 'Mohali'
  AND NOT EXISTS (
    SELECT 1 FROM `institution_media` existing_media
    WHERE existing_media.`institution_id` = i.`id` AND existing_media.`media_url` = 'https://images.indianexpress.com/2019/11/iiser-759-1.jpg?w=1200'
  )
LIMIT 1;

-- IIT Ropar (Rupnagar)
INSERT INTO `institution_media`
  (`institution_id`, `media_url`, `source_url`, `alt_text`, `is_primary`, `display_order`) 
SELECT i.`id`,
  'https://www.iitrpr.ac.in/chemistry/images/cy2.jpg',
  'https://www.iitrpr.ac.in/chemistry/about.html',
  'S. S. Bhatnagar academic block at the Indian Institute of Technology Ropar.',
  CASE WHEN EXISTS (
    SELECT 1 FROM `institution_media` m
    WHERE m.`institution_id` = i.`id` AND m.`is_primary` = 1
  ) THEN 0 ELSE 1 END,
  COALESCE((SELECT MAX(m2.`display_order`) + 1 FROM `institution_media` m2 WHERE m2.`institution_id` = i.`id`), 1)
FROM `institutions` i
JOIN `locations` l ON l.`id` = i.`city_id`
WHERE i.`name` = 'IIT Ropar' AND l.`city` = 'Rupnagar'
  AND NOT EXISTS (
    SELECT 1 FROM `institution_media` existing_media
    WHERE existing_media.`institution_id` = i.`id` AND existing_media.`media_url` = 'https://www.iitrpr.ac.in/chemistry/images/cy2.jpg'
  )
LIMIT 1;

-- MCM DAV College for Women, Sector 36 (Chandigarh)
INSERT INTO `institution_media`
  (`institution_id`, `media_url`, `source_url`, `alt_text`, `is_primary`, `display_order`) 
SELECT i.`id`,
  'https://assets.allegiance-educare.com/colleges/1685008449JAS_1390%20%282%29.JPG',
  'https://careergalaxy.allegiance-educare.in/college/mehr-chand-mahajan-dayanand-anglo-vedic-college-for-women-mcm-dav',
  'Entrance sign and main gate of Mehr Chand Mahajan DAV College for Women, Chandigarh.',
  CASE WHEN EXISTS (
    SELECT 1 FROM `institution_media` m
    WHERE m.`institution_id` = i.`id` AND m.`is_primary` = 1
  ) THEN 0 ELSE 1 END,
  COALESCE((SELECT MAX(m2.`display_order`) + 1 FROM `institution_media` m2 WHERE m2.`institution_id` = i.`id`), 1)
FROM `institutions` i
JOIN `locations` l ON l.`id` = i.`city_id`
WHERE i.`name` = 'MCM DAV College for Women, Sector 36' AND l.`city` = 'Chandigarh'
  AND NOT EXISTS (
    SELECT 1 FROM `institution_media` existing_media
    WHERE existing_media.`institution_id` = i.`id` AND existing_media.`media_url` = 'https://assets.allegiance-educare.com/colleges/1685008449JAS_1390%20%282%29.JPG'
  )
LIMIT 1;

-- NIPER Mohali (Mohali)
INSERT INTO `institution_media`
  (`institution_id`, `media_url`, `source_url`, `alt_text`, `is_primary`, `display_order`) 
SELECT i.`id`,
  'https://image-static.collegedunia.com/public/college_data/images/campusimage/9729_campus%20%281%29.webp',
  'https://collegedunia.com/college/9729-national-institute-of-pharmaceutical-education-and-research-niper-mohali/gallery',
  'Entrance building of the National Institute of Pharmaceutical Education and Research, Mohali.',
  CASE WHEN EXISTS (
    SELECT 1 FROM `institution_media` m
    WHERE m.`institution_id` = i.`id` AND m.`is_primary` = 1
  ) THEN 0 ELSE 1 END,
  COALESCE((SELECT MAX(m2.`display_order`) + 1 FROM `institution_media` m2 WHERE m2.`institution_id` = i.`id`), 1)
FROM `institutions` i
JOIN `locations` l ON l.`id` = i.`city_id`
WHERE i.`name` = 'NIPER Mohali' AND l.`city` = 'Mohali'
  AND NOT EXISTS (
    SELECT 1 FROM `institution_media` existing_media
    WHERE existing_media.`institution_id` = i.`id` AND existing_media.`media_url` = 'https://image-static.collegedunia.com/public/college_data/images/campusimage/9729_campus%20%281%29.webp'
  )
LIMIT 1;

-- Panjab University (Chandigarh)
INSERT INTO `institution_media`
  (`institution_id`, `media_url`, `source_url`, `alt_text`, `is_primary`, `display_order`) 
SELECT i.`id`,
  'https://upload.wikimedia.org/wikipedia/commons/7/7d/Administrative_building%2C_Panjab_University%2C_Chandigarh.jpg',
  'https://commons.wikimedia.org/wiki/File:Administrative_building,_Panjab_University,_Chandigarh.jpg',
  'Administrative building of Panjab University, Chandigarh.',
  CASE WHEN EXISTS (
    SELECT 1 FROM `institution_media` m
    WHERE m.`institution_id` = i.`id` AND m.`is_primary` = 1
  ) THEN 0 ELSE 1 END,
  COALESCE((SELECT MAX(m2.`display_order`) + 1 FROM `institution_media` m2 WHERE m2.`institution_id` = i.`id`), 1)
FROM `institutions` i
JOIN `locations` l ON l.`id` = i.`city_id`
WHERE i.`name` = 'Panjab University' AND l.`city` = 'Chandigarh'
  AND NOT EXISTS (
    SELECT 1 FROM `institution_media` existing_media
    WHERE existing_media.`institution_id` = i.`id` AND existing_media.`media_url` = 'https://upload.wikimedia.org/wikipedia/commons/7/7d/Administrative_building%2C_Panjab_University%2C_Chandigarh.jpg'
  )
LIMIT 1;

-- PGIMER (Chandigarh)
INSERT INTO `institution_media`
  (`institution_id`, `media_url`, `source_url`, `alt_text`, `is_primary`, `display_order`) 
SELECT i.`id`,
  'https://www.hindustantimes.com/ht-img/img/2025/02/01/original/Dr-Vivek-Lal--director--PGIMER--expressed-his-sati_1738438798946.jpg',
  'https://www.hindustantimes.com/cities/chandigarh-news/chandigarhpgimerreceives-2-400-crore-boost-in-union-budget-2025-101738438807284.html',
  'PGIMER Chandigarh entrance monument and institute sign.',
  CASE WHEN EXISTS (
    SELECT 1 FROM `institution_media` m
    WHERE m.`institution_id` = i.`id` AND m.`is_primary` = 1
  ) THEN 0 ELSE 1 END,
  COALESCE((SELECT MAX(m2.`display_order`) + 1 FROM `institution_media` m2 WHERE m2.`institution_id` = i.`id`), 1)
FROM `institutions` i
JOIN `locations` l ON l.`id` = i.`city_id`
WHERE i.`name` = 'PGIMER' AND l.`city` = 'Chandigarh'
  AND NOT EXISTS (
    SELECT 1 FROM `institution_media` existing_media
    WHERE existing_media.`institution_id` = i.`id` AND existing_media.`media_url` = 'https://www.hindustantimes.com/ht-img/img/2025/02/01/original/Dr-Vivek-Lal--director--PGIMER--expressed-his-sati_1738438798946.jpg'
  )
LIMIT 1;

-- Plaksha University (Mohali)
INSERT INTO `institution_media`
  (`institution_id`, `media_url`, `source_url`, `alt_text`, `is_primary`, `display_order`) 
SELECT i.`id`,
  'https://www.collegebatch.com/static/clg-gallery/plaksha-university-mohali-312387.webp',
  'https://www.collegebatch.com/16241-plaksha-university-campus-tour-mohali',
  'Modern academic buildings at Plaksha University, Mohali.',
  CASE WHEN EXISTS (
    SELECT 1 FROM `institution_media` m
    WHERE m.`institution_id` = i.`id` AND m.`is_primary` = 1
  ) THEN 0 ELSE 1 END,
  COALESCE((SELECT MAX(m2.`display_order`) + 1 FROM `institution_media` m2 WHERE m2.`institution_id` = i.`id`), 1)
FROM `institutions` i
JOIN `locations` l ON l.`id` = i.`city_id`
WHERE i.`name` = 'Plaksha University' AND l.`city` = 'Mohali'
  AND NOT EXISTS (
    SELECT 1 FROM `institution_media` existing_media
    WHERE existing_media.`institution_id` = i.`id` AND existing_media.`media_url` = 'https://www.collegebatch.com/static/clg-gallery/plaksha-university-mohali-312387.webp'
  )
LIMIT 1;

-- Post Graduate Government College for Girls, Sector 11 (Chandigarh)
INSERT INTO `institution_media`
  (`institution_id`, `media_url`, `source_url`, `alt_text`, `is_primary`, `display_order`) 
SELECT i.`id`,
  'https://assets.findmycollege.com/FMC_IMAGES/603/assets/1539664673php1IbNrX.jpeg',
  'https://findmycollege.com/colleges/post-graduate-government-college-for-girls-sector11-gcg11-chandigarh-598',
  'Main entrance gate of Post Graduate Government College for Girls, Sector 11, Chandigarh.',
  CASE WHEN EXISTS (
    SELECT 1 FROM `institution_media` m
    WHERE m.`institution_id` = i.`id` AND m.`is_primary` = 1
  ) THEN 0 ELSE 1 END,
  COALESCE((SELECT MAX(m2.`display_order`) + 1 FROM `institution_media` m2 WHERE m2.`institution_id` = i.`id`), 1)
FROM `institutions` i
JOIN `locations` l ON l.`id` = i.`city_id`
WHERE i.`name` = 'Post Graduate Government College for Girls, Sector 11' AND l.`city` = 'Chandigarh'
  AND NOT EXISTS (
    SELECT 1 FROM `institution_media` existing_media
    WHERE existing_media.`institution_id` = i.`id` AND existing_media.`media_url` = 'https://assets.findmycollege.com/FMC_IMAGES/603/assets/1539664673php1IbNrX.jpeg'
  )
LIMIT 1;

-- Punjab Engineering College (PEC) (Chandigarh)
INSERT INTO `institution_media`
  (`institution_id`, `media_url`, `source_url`, `alt_text`, `is_primary`, `display_order`) 
SELECT i.`id`,
  'https://upload.wikimedia.org/wikipedia/commons/5/5a/Main_Entrance_of_PEC_Chandigarh.jpg',
  'https://commons.wikimedia.org/wiki/File:Main_Entrance_of_PEC_Chandigarh.jpg',
  'Centenary gate at Punjab Engineering College, Chandigarh.',
  CASE WHEN EXISTS (
    SELECT 1 FROM `institution_media` m
    WHERE m.`institution_id` = i.`id` AND m.`is_primary` = 1
  ) THEN 0 ELSE 1 END,
  COALESCE((SELECT MAX(m2.`display_order`) + 1 FROM `institution_media` m2 WHERE m2.`institution_id` = i.`id`), 1)
FROM `institutions` i
JOIN `locations` l ON l.`id` = i.`city_id`
WHERE i.`name` = 'Punjab Engineering College (PEC)' AND l.`city` = 'Chandigarh'
  AND NOT EXISTS (
    SELECT 1 FROM `institution_media` existing_media
    WHERE existing_media.`institution_id` = i.`id` AND existing_media.`media_url` = 'https://upload.wikimedia.org/wikipedia/commons/5/5a/Main_Entrance_of_PEC_Chandigarh.jpg'
  )
LIMIT 1;

-- Rayat Bahra University (Mohali)
INSERT INTO `institution_media`
  (`institution_id`, `media_url`, `source_url`, `alt_text`, `is_primary`, `display_order`) 
SELECT i.`id`,
  'https://assets.kollegeapply.com/images/1751569474508-1622525571phpJ64TSH.jpeg',
  'https://www.kollegeapply.com/college/rayat-bahra-university-mohali-gallery',
  'Main academic building and sign at Rayat Bahra University, Mohali.',
  CASE WHEN EXISTS (
    SELECT 1 FROM `institution_media` m
    WHERE m.`institution_id` = i.`id` AND m.`is_primary` = 1
  ) THEN 0 ELSE 1 END,
  COALESCE((SELECT MAX(m2.`display_order`) + 1 FROM `institution_media` m2 WHERE m2.`institution_id` = i.`id`), 1)
FROM `institutions` i
JOIN `locations` l ON l.`id` = i.`city_id`
WHERE i.`name` = 'Rayat Bahra University' AND l.`city` = 'Mohali'
  AND NOT EXISTS (
    SELECT 1 FROM `institution_media` existing_media
    WHERE existing_media.`institution_id` = i.`id` AND existing_media.`media_url` = 'https://assets.kollegeapply.com/images/1751569474508-1622525571phpJ64TSH.jpeg'
  )
LIMIT 1;

-- SLIET Longowal (Sangrur)
INSERT INTO `institution_media`
  (`institution_id`, `media_url`, `source_url`, `alt_text`, `is_primary`, `display_order`) 
SELECT i.`id`,
  'https://media.getmyuni.com/azure/college-images-test/sant-longowal-institute-of-engineering-and-technology-sliet-sangrur/e52c2ae8e67048728dbc159611453b30.jpeg',
  'https://www.getmyuni.com/college/sant-longowal-institute-of-engineering-and-technology-sliet-sangrur',
  'Main entrance arch of Sant Longowal Institute of Engineering and Technology.',
  CASE WHEN EXISTS (
    SELECT 1 FROM `institution_media` m
    WHERE m.`institution_id` = i.`id` AND m.`is_primary` = 1
  ) THEN 0 ELSE 1 END,
  COALESCE((SELECT MAX(m2.`display_order`) + 1 FROM `institution_media` m2 WHERE m2.`institution_id` = i.`id`), 1)
FROM `institutions` i
JOIN `locations` l ON l.`id` = i.`city_id`
WHERE i.`name` = 'SLIET Longowal' AND l.`city` = 'Sangrur'
  AND NOT EXISTS (
    SELECT 1 FROM `institution_media` existing_media
    WHERE existing_media.`institution_id` = i.`id` AND existing_media.`media_url` = 'https://media.getmyuni.com/azure/college-images-test/sant-longowal-institute-of-engineering-and-technology-sliet-sangrur/e52c2ae8e67048728dbc159611453b30.jpeg'
  )
LIMIT 1;

-- Thapar Institute of Engineering & Technology (Patiala)
INSERT INTO `institution_media`
  (`institution_id`, `media_url`, `source_url`, `alt_text`, `is_primary`, `display_order`) 
SELECT i.`id`,
  'https://akm-img-a-in.tosshub.com/sites/resources/campus/prod/img/campusview/2024/3/40b4e67ee0dc71016238584854.jpg',
  'https://www.aajtakcampus.in/college/thapar-institute-of-engineering-and-technology',
  'Main entrance building of Thapar Institute of Engineering and Technology, Patiala.',
  CASE WHEN EXISTS (
    SELECT 1 FROM `institution_media` m
    WHERE m.`institution_id` = i.`id` AND m.`is_primary` = 1
  ) THEN 0 ELSE 1 END,
  COALESCE((SELECT MAX(m2.`display_order`) + 1 FROM `institution_media` m2 WHERE m2.`institution_id` = i.`id`), 1)
FROM `institutions` i
JOIN `locations` l ON l.`id` = i.`city_id`
WHERE i.`name` = 'Thapar Institute of Engineering & Technology' AND l.`city` = 'Patiala'
  AND NOT EXISTS (
    SELECT 1 FROM `institution_media` existing_media
    WHERE existing_media.`institution_id` = i.`id` AND existing_media.`media_url` = 'https://akm-img-a-in.tosshub.com/sites/resources/campus/prod/img/campusview/2024/3/40b4e67ee0dc71016238584854.jpg'
  )
LIMIT 1;

-- UIET, Panjab University (Chandigarh)
INSERT INTO `institution_media`
  (`institution_id`, `media_url`, `source_url`, `alt_text`, `is_primary`, `display_order`) 
SELECT i.`id`,
  'https://www.hindustantimes.com/ht-img/img/2023/08/11/original/This-would-make-UIET-one-of-the-varsity-s-first-de_1691795040126.jpg',
  'https://www.hindustantimes.com/cities/chandigarh-news/panjab-university-s-uiet-introduces-minor-degree-option-for-mechanical-engineering-students-under-nep-guidelines-101691795044401.html',
  'Academic Block II of the University Institute of Engineering and Technology, Panjab University, Chandigarh.',
  CASE WHEN EXISTS (
    SELECT 1 FROM `institution_media` m
    WHERE m.`institution_id` = i.`id` AND m.`is_primary` = 1
  ) THEN 0 ELSE 1 END,
  COALESCE((SELECT MAX(m2.`display_order`) + 1 FROM `institution_media` m2 WHERE m2.`institution_id` = i.`id`), 1)
FROM `institutions` i
JOIN `locations` l ON l.`id` = i.`city_id`
WHERE i.`name` = 'UIET, Panjab University' AND l.`city` = 'Chandigarh'
  AND NOT EXISTS (
    SELECT 1 FROM `institution_media` existing_media
    WHERE existing_media.`institution_id` = i.`id` AND existing_media.`media_url` = 'https://www.hindustantimes.com/ht-img/img/2023/08/11/original/This-would-make-UIET-one-of-the-varsity-s-first-de_1691795040126.jpg'
  )
LIMIT 1;

COMMIT;

-- Verification: expect one media record per matched institution (unless that image URL already existed).
SELECT COUNT(DISTINCT `institution_id`) AS institutions_with_image, COUNT(*) AS total_image_records
FROM `institution_media`;

-- Inspect the inserted image links alongside institution names and cities.
SELECT i.`id` AS institution_id, i.`name`, l.`city`, m.`media_url`, m.`is_primary`, m.`display_order`
FROM `institution_media` m
JOIN `institutions` i ON i.`id` = m.`institution_id`
JOIN `locations` l ON l.`id` = i.`city_id`
ORDER BY i.`name`, m.`display_order`;
