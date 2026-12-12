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
  '<p>All upcoming events at a glance. Add and edit them in the admin area under <strong>Events</strong>.</p>
<p>[widget calendar]</p>',
  'published',
  'default'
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
  '<p>The section types hero, news, discover and free content are available under <strong>Homepage</strong> in the admin area. Active plugins add widgets, such as the calendar.</p>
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
('News', '/news', 'main', 20, 1, 0, '/post'),
('About us', '/page/about-us', 'main', 30, 1, 0, NULL),
('Events', '/page/events', 'main', 40, 1, 0, NULL),
('Contact', '/page/contact', 'main', 50, 1, 0, NULL),
('Contact', '/page/contact', 'footer', 10, 1, 0, NULL),
('Legal notice', '/page/legal-notice', 'footer', 20, 1, 0, NULL),
('Privacy', '/page/privacy', 'footer', 30, 1, 0, NULL);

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
    'primary_href', '/news',
    'secondary_label', 'About us',
    'secondary_href', '/page/about-us'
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
    'more_href', '/news'
  ),
  20,
  1
),
(
  'widget',
  'Events',
  JSON_OBJECT(
    'widget', 'calendar',
    'subtitle', 'Upcoming events',
    'full_width', false,
    'options', JSON_OBJECT('compact', true, 'limit', 4, 'more_href', '/page/events')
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
      JSON_OBJECT('title', 'About us', 'text', 'Who we are and what we do.', 'href', '/page/about-us'),
      JSON_OBJECT('title', 'Events', 'text', 'All upcoming events in the calendar.', 'href', '/page/events'),
      JSON_OBJECT('title', 'Contact', 'text', 'How to reach us.', 'href', '/page/contact')
    )
  ),
  40,
  1
);

INSERT INTO plugins (slug) VALUES ('calendar');

INSERT INTO plugin_items (plugin, collection, data_json) VALUES
('calendar', 'events', JSON_OBJECT('date', '2027-01-15', 'title', 'Sample event: New Year reception', 'location', 'Sampletown')),
('calendar', 'events', JSON_OBJECT('date', '2027-02-05', 'title', 'Sample event: Info evening', 'location', 'Online')),
('calendar', 'events', JSON_OBJECT('date', '2027-03-12', 'title', 'Sample event: Workshop', 'location', 'Sampletown'));
