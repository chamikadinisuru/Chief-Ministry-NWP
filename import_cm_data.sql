-- Imported content from https://www.cm.nw.gov.lk/chiefmin_nwp/
-- Target database: cmnwp_db
SET NAMES utf8mb4;
USE cmnwp_db;

-- Ensure optional tables exist
CREATE TABLE IF NOT EXISTS leadership (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    designation VARCHAR(255) NOT NULL,
    image VARCHAR(255) DEFAULT '',
    sort_order INT DEFAULT 0,
    status TINYINT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS quick_links (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    title_si VARCHAR(255) DEFAULT '',
    url VARCHAR(500) NOT NULL,
    icon_class VARCHAR(100) DEFAULT 'fas fa-link',
    btn_color VARCHAR(30) DEFAULT '#1a6bb5',
    sort_order INT DEFAULT 0,
    status TINYINT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS custom_pages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title_en VARCHAR(300) NOT NULL,
    title_si VARCHAR(300) DEFAULT '',
    slug VARCHAR(200) NOT NULL UNIQUE,
    content_en LONGTEXT,
    content_si LONGTEXT,
    banner_img VARCHAR(300) DEFAULT '',
    show_in_menu TINYINT DEFAULT 1,
    menu_parent VARCHAR(100) DEFAULT 'none',
    menu_order INT DEFAULT 0,
    menu_icon VARCHAR(100) DEFAULT 'fas fa-file-alt',
    status TINYINT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- 1. SITE SETTINGS (contact, vision/mission, header, footer)
INSERT INTO settings (setting_key, setting_value) VALUES
('site_title', 'Chief Ministry - North Western Province'),
('site_title_si', 'වයඹ පළාත් ප්‍රධාන අමාත්‍යාංශය'),
('site_subtitle', 'North Western Provincial Council'),
('site_subtitle_si', 'වයඹ පළාත් සභාව'),
('address', '1st Floor, Provincial Council Complex, Kurunegala'),
('address_si', 'පළමු මහල, පළාත් සභා සංකීර්ණය, කුරුණෑගල'),
('phone', '037-2225354, 037-2228189'),
('email', 'chiefminnwp@sltnet.lk'),
('facebook', 'https://web.facebook.com/groups/1236673093019601/'),
('chief_minister_name', 'Hon. Tissa Kumarasiri Warnasuriya'),
('chief_minister_name_si', 'ගරු තිස්ස කුමාරසිරි වර්ණසූරිය'),
('cm_photo', 'uploads/leadership/cm_thissa.png'),
('vision_page_title', 'Vision & Mission'),
('vision_page_title_si', 'දැක්ම සහ මෙහෙවර'),
('vision_title', 'Our Vision'),
('vision_title_si', 'අපගේ දැක්ම'),
('vision_text', 'For a prosperity people'),
('vision_text_si', 'සමෘද්ධිමත් ජනතාවක් උදෙසා'),
('mission_title', 'Our Mission'),
('mission_title_si', 'අපගේ මෙහෙවර'),
('mission_text', 'Making and Managing policies nourishing with Wisdom, Cultural Values and Infrastructure Facilities, to generate good governance society within the N.W.P'),
('mission_text_si', 'වයඹ පළාත තුළ යහපාලන සමාජයක් බිහි කිරීම සඳහා ප්‍රඥාව, සංස්කෘතික වටිනාකම් සහ යටිතල පහසුකම් වලින් පෝෂණය වූ ප්‍රතිපත්ති සම්පාදනය හා කළමනාකරණය'),
('footer_text', 'Copyright © Chief Ministry Office - North Western Province'),
('footer_text_si', 'ප්‍රධාන අමාත්‍යාංශ කාර්යාලය - වයඹ පළාත')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);

-- 2. STANDARD PAGES (About & Vision)
INSERT INTO pages (page_key, title, title_si, content, content_si, status) VALUES
(
    'about',
    'About Chief Ministry - North Western Province',
    'වයඹ පළාත් ප්‍රධාන අමාත්‍යාංශය පිළිබඳව',
    '<h4>Subject and Main Activities</h4>
<p>The Chief Ministry of North Western Provincial Council was established under the power of 13th amendment to the constitution to perform its mandatory given responsibilities of Finance and planning, Law and peace, Local Government and Manpower, Education and Cultural Affairs, Land, Transport, Environment, Tourism, Investment Co-ordination, Co-operative and Food Supply Distribution.</p>
<p>The duties and responsibilities of the ministry are making and management of policies to create wisdom society with developed infrastructure in all above mentioned aspects with cultural values within the capacities of North Western Province.</p>
<p>Provincial Department of Education, Local Government, Department of Engineering, Provincial Revenue Department and statutory bodies Wayamba Development Authority, Human Resource Development Authority, Early Childhood Education Development Authority, Provincial Environmental Authority, Machinery and Equipment Authority, Janakala Foundation are established Institutes to facilitate these duties and responsibilities.</p>
<h4>Objectives of Chief Ministry</h4>
<ul>
<li>Quality living standard people in North Western Province through reducing unemployment by optimized formal education.</li>
<li>To protect cultural heritages for forthcoming generation.</li>
<li>Sustainably developed infrastructure facilities in North Western Province in the fields of Education, Cultural, Local Government, Cooperation, Environment, Tourism.</li>
<li>To provide effective and efficient service for people of North Western Province through good governance and improving productivity.</li>
<li>Making and Monitoring policies for Sectors entitled to ministry''s subjects.</li>
<li>Establishment of organizational structure and compare legislative provisions for implementing policies of the province.</li>
<li>Making Development plan, Implementing, Monitoring and Evaluation.</li>
<li>Providing facilities for Investment promotion.</li>
<li>Supporting to the political Authority for solving requirement of people which comes through different lines.</li>
</ul>
<h4>Office Branches</h4>
<ul>
<li><strong>Administration Unit (AD)</strong></li>
<li><strong>Planning Unit (PL)</strong></li>
<li><strong>Accounts Unit (AC)</strong></li>
<li><strong>Education Unit (ED)</strong></li>
</ul>',
    '<h4>විෂය පථය සහ ප්‍රධාන කාර්යයන්</h4>
<p>ආණ්ඩුක්‍රම ව්‍යවස්ථාවේ 13 වන සංශෝධනය යටතේ වයඹ පළාත් සභාවේ ප්‍රධාන අමාත්‍යාංශය ස්ථාපිත කර ඇති අතර මුදල් හා ක්‍රමසම්පාදන, නීතිය හා සාමය, පළාත් පාලන හා මිනිස්බල, අධ්‍යාපන හා සංස්කෘතික කටයුතු, ඉඩම්, ප්‍රවාහන, පරිසර, සංචාරක, ආයෝජන සම්බන්ධීකරණ, සමුපකාර හා ආහාර සැපයුම් බෙදාහැරීම යන විෂයන් යටතේ කටයුතු සිදු කරයි.</p>
<h4>ප්‍රධාන අරමුණු</h4>
<ul>
<li>විධිමත් අධ්‍යාපනය තුළින් විරැකියාව අවම කර වයඹ පළාතේ ජනතාවගේ ජීවන තත්ත්වය උසස් කිරීම.</li>
<li>අනාගත පරපුර සඳහා සංස්කෘතික උරුමයන් ආරක්ෂා කිරීම.</li>
<li>අධ්‍යාපන, සංස්කෘතික, පළාත් පාලන, සමුපකාර, පරිසර හා සංචාරක ක්ෂේත්‍රවල තිරසාර යටිතල පහසුකම් සංවර්ධනය කිරීම.</li>
<li>යහපාලනය හා ඵලදායීතාවය ඉහළ නැංවීම තුළින් කාර්යක්ෂම මහජන සේවාවක් සැපයීම.</li>
</ul>
<h4>කාර්යාල අංශ</h4>
<ul>
<li><strong>පාලන අංශය (AD)</strong></li>
<li><strong>සැලසුම් අංශය (PL)</strong></li>
<li><strong>ගිණුම් අංශය (AC)</strong></li>
<li><strong>අධ්‍යාපන අංශය (ED)</strong></li>
</ul>',
    1
),
(
    'vision',
    'Vision & Mission',
    'දැක්ම සහ මෙහෙවර',
    '<h4>Our Vision</h4><p>For a prosperity people</p><h4>Our Mission</h4><p>Making and Managing policies nourishing with Wisdom, Cultural Values and Infrastructure Facilities, to generate good governance society within the N.W.P</p>',
    '<h4>අපගේ දැක්ම</h4><p>සමෘද්ධිමත් ජනතාවක් උදෙසා</p><h4>අපගේ මෙහෙවර</h4><p>වයඹ පළාත තුළ යහපාලන සමාජයක් බිහි කිරීම සඳහා ප්‍රඥාව, සංස්කෘතික වටිනාකම් සහ යටිතල පහසුකම් වලින් පෝෂණය වූ ප්‍රතිපත්ති සම්පාදනය හා කළමනාකරණය</p>',
    1
)
ON DUPLICATE KEY UPDATE
    title = VALUES(title),
    title_si = VALUES(title_si),
    content = VALUES(content),
    content_si = VALUES(content_si),
    status = VALUES(status);

-- 3. CUSTOM PAGE: Departments & Statutory Institutions
INSERT INTO custom_pages (title_en, title_si, slug, content_en, content_si, show_in_menu, menu_parent, menu_order, menu_icon, status) VALUES
(
    'Departments & Institutions',
    'දෙපාර්තමේන්තු සහ ආයතන',
    'departments',
    '<p>There are 4 Departments and Statutory Institutions under the Chief Ministry of North Western Province.</p>
<h4>Departments</h4>
<ul>
<li><strong>Provincial Department of Education</strong> (<a href="http://www.nwpedu.lk/" target="_blank">nwpedu.lk</a>) — Creating an efficient school, a cadre of skillful teachers and an excellent group of students by utilizing potentialities and resources to the maximum.</li>
<li><strong>Department of Local Government</strong> (<a href="https://dolgnwp.lk/" target="_blank">dolgnwp.lk</a>) — Empowering participatory and democratic development process of local authorities in NWP.</li>
<li><strong>Engineering Department of North Western</strong> (<a href="https://www.engdept.nw.gov.lk/" target="_blank">engdept.nw.gov.lk</a>) — Provision of technical services for sustainable development of civil infrastructure.</li>
<li><strong>Provincial Revenue Department</strong> (<a href="http://www.prorevdept.nw.gov.lk/prorevdept/" target="_blank">prorevdept.nw.gov.lk</a>) — Implementing revenue strategies beneficial for the Wayamba people.</li>
</ul>
<h4>Statutory Institutions</h4>
<ul>
<li><strong>Wayamba Folk Art Foundation</strong> — Preserving and nurturing traditional folk art of North Western artists.</li>
<li><strong>Industrial Services Bureau (ISB)</strong> — Investment Promotion, Industrial and Enterprise Development, Project Management and Consultancy.</li>
<li><strong>Machinery Authority</strong> — Maintaining machinery at an optimum level and providing quality service.</li>
<li><strong>North Western Development Authority</strong> — Developing tourism, animal husbandry, afforestation, investment promotion, marketing and IT.</li>
<li><strong>Provincial Environmental Authority</strong> — Integrating environmental considerations into the provincial development process.</li>
</ul>',
    '<p>වයඹ පළාත් ප්‍රධාන අමාත්‍යාංශය යටතේ පළාත් දෙපාර්තමේන්තු 4ක් සහ ව්‍යවස්ථාපිත ආයතන ක්‍රියාත්මක වේ.</p>
<h4>පළාත් දෙපාර්තමේන්තු</h4>
<ul>
<li><strong>පළාත් අධ්‍යාපන දෙපාර්තමේන්තුව</strong> (<a href="http://www.nwpedu.lk/" target="_blank">nwpedu.lk</a>)</li>
<li><strong>පළාත් පාලන දෙපාර්තමේන්තුව</strong> (<a href="https://dolgnwp.lk/" target="_blank">dolgnwp.lk</a>)</li>
<li><strong>වයඹ පළාත් ඉංජිනේරු දෙපාර්තමේන්තුව</strong> (<a href="https://www.engdept.nw.gov.lk/" target="_blank">engdept.nw.gov.lk</a>)</li>
<li><strong>පළාත් ආදායම් දෙපාර්තමේන්තුව</strong> (<a href="http://www.prorevdept.nw.gov.lk/prorevdept/" target="_blank">prorevdept.nw.gov.lk</a>)</li>
</ul>
<h4>ව්‍යවස්ථාපිත ආයතන</h4>
<ul>
<li><strong>වයඹ ජනකලා පදනම</strong></li>
<li><strong>කාර්මික සේවා කාර්යාංශය (ISB)</strong></li>
<li><strong>යන්ත්‍රෝපකරණ අධිකාරිය</strong></li>
<li><strong>වයඹ සංවර්ධන අධිකාරිය</strong></li>
<li><strong>පළාත් පරිසර අධිකාරිය</strong></li>
</ul>',
    1, 'none', 3, 'fas fa-building', 1
)
ON DUPLICATE KEY UPDATE
    title_en = VALUES(title_en),
    title_si = VALUES(title_si),
    content_en = VALUES(content_en),
    content_si = VALUES(content_si),
    status = 1;

-- 4. LEADERSHIP (replace sample/old entries with live site leadership)
DELETE FROM leadership WHERE image IN ('cm_thissa.png', 'cm_indika.webp', 'cm_wanninayaka.jpg');
INSERT INTO leadership (name, designation, image, sort_order, status) VALUES
('Hon. Tissa Kumarasiri Warnasuriya', 'Hon. Governor of the North Western Province', 'cm_thissa.png', 1, 1),
('Mr. I.M.I. Ilangakoon', 'Chief Secretary of the North Western Province', 'cm_indika.webp', 2, 1),
('Mr. W.M.C.K. Wanninayaka', 'Secretary of the Chief Ministry of the North Western Province', 'cm_wanninayaka.jpg', 3, 1);

-- 5. MINISTRY OFFICIALS (Contact page)
DELETE FROM ministry_officials WHERE email = 'chiefminnwp@sltnet.lk';
INSERT INTO ministry_officials (name, name_si, designation, designation_si, image, office_phone, mobile, fax, email, sort_order, status) VALUES
('Mr. W.M.C.K. Wanninayaka', 'ඩබ්.එම්.සී.කේ. වන්නිනායක මහතා', 'Secretary of the Chief Ministry', 'ප්‍රධාන අමාත්‍යාංශ ලේකම්', 'cm_wanninayaka.jpg', '037-2225354', '037-2228189', '037-2223442', 'chiefminnwp@sltnet.lk', 1, 1);

-- 6. SLIDERS
DELETE FROM sliders WHERE image LIKE 'uploads/slider/cm_slider_%';
INSERT INTO sliders (title, subtitle, image, link, sort_order, status) VALUES
('Chief Ministry - North Western Province', 'Making and Managing policies nourishing with Wisdom, Cultural Values and Infrastructure Facilities', 'uploads/slider/cm_slider_1.jpg', 'pages/about.php', 1, 1),
('North Western Provincial Council', 'For a Prosperity People - Kurunegala', 'uploads/slider/cm_slider_2.webp', 'pages/vision.php', 2, 1),
('Serving the People of Wayamba', 'Public Day Services & Provincial Administration', 'uploads/slider/cm_slider_3.webp', 'pages/contact.php', 3, 1),
('Provincial Departments & Institutions', 'Education, Local Government, Engineering & Revenue', 'uploads/slider/cm_slider_4.webp', 'pages/page-view.php?slug=departments', 4, 1);

-- 7. NEWS & ANNOUNCEMENTS (with downloaded PDF attachments)
DELETE FROM news WHERE attachment LIKE 'cm_%' OR title = 'Award ceremony for appointing graduates in education to the teaching service of Sri Lanka';
INSERT INTO news (title, title_si, content, content_si, attachment, attachment_name, attachment_size, category, status, created_at) VALUES
(
    'Information on vacancies for Principal Grade holders in North Western Provincial Council Schools as of 31.12.2025',
    '2025.12.31 දිනට වයඹ පළාත් සභා පාසල්වල විදුහල්පති ශ්‍රේණිධාරී පුරප්පාඩු පිළිබඳ තොරතුරු',
    '<p>Information on vacancies for Principal Grade holders in North Western Provincial Council Schools as of 31.12.2025. Please refer to the attached official PDF document for complete details.</p>',
    '<p>2025.12.31 දිනට වයඹ පළාත් සභා පාසල්වල විදුහල්පති ශ්‍රේණිධාරී පුරප්පාඩු පිළිබඳ සම්පූර්ණ තොරතුරු අමුණා ඇති PDF ලේඛනයෙන් ලබා ගත හැක.</p>',
    'cm_principal_vacancies_2025.pdf',
    'Principal_Vacancies_2025_12_31.pdf',
    1800222,
    'announcement',
    1,
    '2026-12-01 09:00:00'
),
(
    'Annual Transfers of Sri Lanka Principals Service Officers Working in North Western Provincial Council Schools - 2027',
    'වයඹ පළාත් සභා පාසල්වල සේවයේ නියුතු ශ්‍රී ලංකා විදුහල්පති සේවයේ නිලධාරීන්ගේ වාර්ෂික ස්ථාන මාරුවීම් - 2027',
    '<p>Official circular and cover notice regarding the Annual Transfers of Sri Lanka Principals Service Officers working in North Western Provincial Council Schools for the year 2027.</p>',
    '<p>2027 වර්ෂය සඳහා වයඹ පළාත් සභා පාසල්වල ශ්‍රී ලංකා විදුහල්පති සේවයේ නිලධාරීන්ගේ වාර්ෂික ස්ථාන මාරුවීම් පිළිබඳ නිල නිවේදනය.</p>',
    'cm_principal_transfers_2027_cover.pdf',
    'Principal_Annual_Transfers_2027_Cover.pdf',
    3304329,
    'announcement',
    1,
    '2026-09-05 09:00:00'
),
(
    'Applications are invited for the vacant posts of Zonal Education Director in the North Western Provincial Department of Education',
    'වයඹ පළාත් අධ්‍යාපන දෙපාර්තමේන්තුවේ කලාප අධ්‍යාපන අධ්‍යක්ෂ පුරප්පාඩු සඳහා අයදුම්පත් කැඳවීම',
    '<p>Applications are invited from eligible officers for the vacant posts of Zonal Education Director in the North Western Provincial Department of Education. See attached PDF for eligibility and application instructions.</p>',
    '<p>වයඹ පළාත් අධ්‍යාපන දෙපාර්තමේන්තුවේ පවතින කලාප අධ්‍යාපන අධ්‍යක්ෂ පුරප්පාඩු සඳහා අයදුම්පත් කැඳවනු ලැබේ. වැඩි විස්තර සඳහා අමුණා ඇති PDF ලේඛනය බලන්න.</p>',
    'cm_zonal_director_vacancy.pdf',
    'Zonal_Education_Director_Vacancy.pdf',
    3621962,
    'announcement',
    1,
    '2025-11-15 09:00:00'
),
(
    'Annual Transfers of Sri Lanka Principals Service Officers Working in North Western Provincial Council Schools - 2026',
    'වයඹ පළාත් සභා පාසල්වල ශ්‍රී ලංකා විදුහල්පති සේවයේ නිලධාරීන්ගේ වාර්ෂික ස්ථාන මාරුවීම් - 2026',
    '<p>Annual transfer details and schedule for Sri Lanka Principals Service Officers working in North Western Provincial Council Schools for 2026.</p>',
    '<p>2026 වර්ෂය සඳහා වයඹ පළාත් සභා පාසල්වල ශ්‍රී ලංකා විදුහල්පති සේවයේ නිලධාරීන්ගේ වාර්ෂික ස්ථාන මාරුවීම් විස්තර.</p>',
    'cm_principal_transfers_2026.pdf',
    'Principal_Annual_Transfers_2026.pdf',
    362736,
    'announcement',
    1,
    '2025-11-15 08:30:00'
),
(
    'Award ceremony for appointing graduates in education to the teaching service of Sri Lanka',
    'අධ්‍යාපන උපාධිධාරීන් ශ්‍රී ලංකා ගුරු සේවයට පත් කිරීමේ උත්සවය',
    '<p>Special News: Award ceremony for appointing graduates in education to the teaching service of Sri Lanka held in Kurunegala under the Chief Ministry of North Western Province.</p>',
    '<p>විශේෂ පුවත්: වයඹ පළාත් ප්‍රධාන අමාත්‍යාංශය යටතේ අධ්‍යාපන උපාධිධාරීන් ශ්‍රී ලංකා ගුරු සේවයට පත් කිරීමේ උත්සවය කුරුණෑගලදී පැවැත්විණි.</p>',
    NULL,
    NULL,
    0,
    'news',
    1,
    '2025-10-01 09:00:00'
);

-- 8. DOWNLOADS
DELETE FROM downloads WHERE file_path LIKE 'uploads/downloads/cm_%';
INSERT INTO downloads (title, title_si, file_path, file_type, category, status) VALUES
('Annual Transfers of Sri Lanka Principals Service Officers - 2027 (Notice)', 'ශ්‍රී ලංකා විදුහල්පති සේවයේ වාර්ෂික ස්ථාන මාරුවීම් - 2027', 'uploads/downloads/cm_principal_transfers_2027.pdf', 'PDF', 'Transfers', 1),
('Principal Transfer Notice In', 'විදුහල්පති ස්ථාන මාරු නිවේදනය', 'uploads/downloads/cm_notice_in.pdf', 'PDF', 'Circulars', 1),
('Principal Transfer Covering Letter', 'ආවරණ ලිපිය - ස්ථාන මාරුවීම්', 'uploads/downloads/cm_covering_letter.pdf', 'PDF', 'Circulars', 1),
('Principal Transfer List', 'විදුහල්පති ස්ථාන මාරු නාමලේඛනය', 'uploads/downloads/cm_transfer_list.pdf', 'PDF', 'Transfers', 1);

-- 9. GALLERY
DELETE FROM gallery WHERE image LIKE 'uploads/gallery/cm_%';
INSERT INTO gallery (title, image, album, status) VALUES
('Chief Ministry Front Office', 'uploads/gallery/cm_office2.jpg', 'Office', 1),
('Our Achievements', 'uploads/gallery/cm_cert.png', 'Achievements', 1),
('Annual Alms Giving Ceremony', 'uploads/gallery/cm_prithP.png', 'Events', 1),
('Attitude Development Programme', 'uploads/gallery/cm_bali.png', 'Training', 1),
('Staff Cultural & Attitude Development', 'uploads/gallery/cm_drama.png', 'Training', 1),
('Annual Training Workshop 2019 - Dehippawa', 'uploads/gallery/cm_welfare.jpg', 'Workshops', 1),
('Annual Training Workshop 2018 - Sembuwatta', 'uploads/gallery/cm_sembu.jpg', 'Workshops', 1);

-- 10. QUICK LINKS
DELETE FROM quick_links WHERE url IN (
    'https://cm.nw.gov.lk/trans/',
    'https://cm.nw.gov.lk/cmfund',
    'http://www.governor.nw.gov.lk/',
    'http://www.cs.nw.gov.lk/',
    'http://www.nw.gov.lk/nwp/index.html',
    'http://www.nwpedu.lk/',
    'https://dolgnwp.lk/',
    'https://www.engdept.nw.gov.lk/',
    'http://www.prorevdept.nw.gov.lk/prorevdept/'
);
INSERT INTO quick_links (title, title_si, url, icon_class, btn_color, sort_order, status) VALUES
('Mutual Transferring', 'අන්‍යෝන්‍ය ස්ථාන මාරුවීම්', 'https://cm.nw.gov.lk/trans/', 'fas fa-exchange-alt', '#0a3d6b', 1, 1),
('Chief Minister Fund', 'ප්‍රධාන අමාත්‍ය අරමුදල', 'https://cm.nw.gov.lk/cmfund', 'fas fa-hand-holding-heart', '#1a6bb5', 2, 1),
('Governor Office', 'ආණ්ඩුකාර කාර්යාලය', 'http://www.governor.nw.gov.lk/', 'fas fa-landmark', '#0a3d6b', 3, 1),
('Chief Secretary Office', 'ප්‍රධාන ලේකම් කාර්යාලය', 'http://www.cs.nw.gov.lk/', 'fas fa-user-tie', '#1a6bb5', 4, 1),
('North Western Provincial Council', 'වයඹ පළාත් සභාව', 'http://www.nw.gov.lk/nwp/index.html', 'fas fa-building', '#0a3d6b', 5, 1),
('Provincial Dept. of Education', 'පළාත් අධ්‍යාපන දෙපාර්තමේන්තුව', 'http://www.nwpedu.lk/', 'fas fa-graduation-cap', '#28a745', 6, 1),
('Dept. of Local Government', 'පළාත් පාලන දෙපාර්තමේන්තුව', 'https://dolgnwp.lk/', 'fas fa-city', '#17a2b8', 7, 1),
('Engineering Department NWP', 'වයඹ ඉංජිනේරු දෙපාර්තමේන්තුව', 'https://www.engdept.nw.gov.lk/', 'fas fa-hard-hat', '#fd7e14', 8, 1),
('Provincial Revenue Dept.', 'පළාත් ආදායම් දෙපාර්තමේන්තුව', 'http://www.prorevdept.nw.gov.lk/prorevdept/', 'fas fa-coins', '#6f42c1', 9, 1);
