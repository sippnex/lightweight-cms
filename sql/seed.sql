-- Neutral demo content for a fresh install. Replace or delete it in the admin.
-- Admin user is created/updated by bin/install.php (do not rely on a seeded password here).

SET NAMES utf8mb4;

INSERT INTO pages (title, slug, meta_description, body_html, status, template) VALUES
(
  'About us',
  'about-us',
  'Who we are and what we do.',
  '<h2>Who we are</h2>
<p>This is a sample page. Use it to describe who you are and what makes your offer special.</p>
<h2>How to edit this page</h2>
<p>Log in to the admin area and open <strong>Pages</strong>. There you can change the title, address (slug), content and status of every page.</p>',
  'published',
  'default'
),
(
  'Events',
  'events',
  'Upcoming events at a glance.',
  '<p>All upcoming events at a glance. The events are maintained in <code>public/js/events.js</code>.</p>',
  'published',
  'calendar'
),
(
  'Contact',
  'contact',
  'How to reach us.',
  '<p>Sample Organization<br />1 Sample Street<br />12345 Sampletown</p>
<p>Email: <a href="mailto:info@example.org">info@example.org</a></p>',
  'published',
  'default'
),
(
  'Legal notice',
  'legal-notice',
  'Legal notice',
  '<p>Please add the legally required information about the provider of this website here.</p>',
  'published',
  'default'
),
(
  'Privacy',
  'privacy',
  'Privacy policy',
  '<p>Please add your privacy policy here.</p>',
  'published',
  'default'
)
ON DUPLICATE KEY UPDATE title = VALUES(title);

INSERT INTO posts (title, slug, teaser, body_html, image_path, image_alt, status, published_at) VALUES
(
  'Welcome to Lightweight CMS',
  'welcome',
  'Your new website is set up. Here is what to do next.',
  '<p>Congratulations, the installation was successful. All content on this website is sample content. You can edit or delete it in the admin area at <code>/admin</code>.</p>
<ul>
<li><strong>Homepage:</strong> create, sort, show and hide sections.</li>
<li><strong>Pages and posts:</strong> write and publish content with the editor.</li>
<li><strong>Navigation:</strong> manage the menu items in the header and footer.</li>
<li><strong>Media library:</strong> upload images and insert them into your content.</li>
</ul>',
  '/images/placeholder.svg',
  '',
  'published',
  '2026-12-01 10:00:00'
),
(
  'Design your homepage',
  'design-your-homepage',
  'The homepage is made up of sections that you can arrange freely.',
  '<p>Five section types are available under <strong>Homepage</strong> in the admin area: hero, news, calendar, discover and free content.</p>
<p>The order number determines how the sections are arranged. Inactive sections are kept but not displayed.</p>',
  '/images/placeholder.svg',
  '',
  'published',
  '2026-11-24 10:00:00'
),
(
  'Upload images',
  'upload-images',
  'Images are stored in the media library and can be inserted directly in the editor.',
  '<p>Upload images in the <strong>Media library</strong> or use the image button in the editor. Add a meaningful alt text to keep your content accessible.</p>',
  '/images/placeholder.svg',
  '',
  'published',
  '2026-11-17 10:00:00'
)
ON DUPLICATE KEY UPDATE title = VALUES(title);

INSERT INTO nav_items (label, href, location, sort_order, is_active, exact_match, active_prefix) VALUES
('Home', '/', 'main', 10, 1, 1, NULL),
('News', '/aktuelles', 'main', 20, 1, 0, '/beitrag'),
('About us', '/seite/about-us', 'main', 30, 1, 0, NULL),
('Events', '/seite/events', 'main', 40, 1, 0, NULL),
('Contact', '/seite/contact', 'main', 50, 1, 0, NULL),
('Contact', '/seite/contact', 'footer', 10, 1, 0, NULL),
('Legal notice', '/seite/legal-notice', 'footer', 20, 1, 0, NULL),
('Privacy', '/seite/privacy', 'footer', 30, 1, 0, NULL);

INSERT INTO home_sections (type, title, settings_json, sort_order, is_active) VALUES
(
  'hero',
  'Hero',
  JSON_OBJECT(
    'brand', 'Lightweight CMS',
    'heading', 'Your website. Easy to maintain.',
    'lead', 'This is a sample homepage. Customize the texts, images and sections in the admin area.',
    'image', '/images/banner-home.svg',
    'primary_label', 'News',
    'primary_href', '/aktuelles',
    'secondary_label', 'About us',
    'secondary_href', '/seite/about-us'
  ),
  10,
  1
),
(
  'news',
  'News',
  JSON_OBJECT(
    'subtitle', 'The latest posts',
    'limit', 3,
    'more_label', 'View all posts',
    'more_href', '/aktuelles'
  ),
  20,
  1
),
(
  'calendar',
  'Events',
  JSON_OBJECT(
    'subtitle', 'Upcoming events',
    'upcoming_limit', 4,
    'more_href', '/seite/events'
  ),
  30,
  1
),
(
  'discover',
  'Discover',
  JSON_OBJECT(
    'subtitle', 'More about us',
    'items', JSON_ARRAY(
      JSON_OBJECT('title', 'About us', 'text', 'Who we are and what we do.', 'href', '/seite/about-us'),
      JSON_OBJECT('title', 'Events', 'text', 'All upcoming events in the calendar.', 'href', '/seite/events'),
      JSON_OBJECT('title', 'Contact', 'text', 'How to reach us.', 'href', '/seite/contact')
    )
  ),
  40,
  1
);
