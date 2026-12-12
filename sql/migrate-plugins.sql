-- Add plugins and turn the built-in calendar into a plugin on existing installs (safe to run more than once).
-- Calendar sections and pages with the "calendar" template keep their calendar. Events from the former
-- public/js/events.js are not imported: add them in the admin under "Events".
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS plugins (
  slug VARCHAR(100) NOT NULL PRIMARY KEY,
  activated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS plugin_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  plugin VARCHAR(100) NOT NULL,
  collection VARCHAR(100) NOT NULL,
  data_json JSON NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_plugin_items_collection (plugin, collection)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO plugins (slug) VALUES ('calendar');

ALTER TABLE home_sections MODIFY type ENUM('hero', 'news', 'calendar', 'discover', 'html', 'widget') NOT NULL;
UPDATE home_sections SET
  settings_json = JSON_OBJECT(
    'widget', 'calendar',
    'subtitle', COALESCE(JSON_UNQUOTE(JSON_EXTRACT(settings_json, '$.subtitle')), ''),
    'full_width', false,
    'options', JSON_OBJECT(
      'compact', true,
      'limit', COALESCE(JSON_EXTRACT(settings_json, '$.upcoming_limit'), 4),
      'more_href', COALESCE(JSON_UNQUOTE(JSON_EXTRACT(settings_json, '$.more_href')), '')
    )
  ),
  type = 'widget'
  WHERE type = 'calendar';
ALTER TABLE home_sections MODIFY type ENUM('hero', 'news', 'discover', 'html', 'widget') NOT NULL;

UPDATE pages SET body_html = CONCAT('<p>[widget calendar]</p>', body_html), template = 'default' WHERE template = 'calendar';
ALTER TABLE pages MODIFY template ENUM('default') NOT NULL DEFAULT 'default';
