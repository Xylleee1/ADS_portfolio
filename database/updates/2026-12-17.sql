-- Apply once to an existing installation before running bin/setup.php.
-- Article records remain in the database, while the public and CMS article
-- interfaces are retired by the updated application files.
SET NAMES utf8mb4;
START TRANSACTION;

UPDATE site_settings
SET setting_value = 'Bachelor of Science\nIn Computer Science'
WHERE setting_key = 'program';

UPDATE site_settings
SET setting_value = '0'
WHERE setting_key = 'resume_visible';

UPDATE site_settings
SET setting_value = ''
WHERE setting_key = 'resume_id';

UPDATE portfolio_sections
SET visible = 0
WHERE section_key = 'articles';

UPDATE navigation_items
SET visible = 0
WHERE section_key = 'articles';

UPDATE projects
SET name = 'SCC - Syllabus Management System',
    description = 'A course syllabus portal for creation, submission, and approval across departments and colleges.',
    featured = 1,
    published = 1,
    sort_order = 20
WHERE name LIKE 'SCC%Syllabus Management System';

UPDATE projects
SET description = 'A clear daily picture of stock, sales, expenses, debts, and profit.',
    featured = 1,
    published = 1,
    sort_order = 10
WHERE name = 'Cashiko';

UPDATE projects
SET published = 0
WHERE name IN ('Resume Maker', 'Scripture Reader', 'Scriptures Reader');

COMMIT;
