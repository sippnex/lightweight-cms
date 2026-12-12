-- Update stored links to the English routes on existing installs (safe to run more than once):
--   /aktuelles => /news, /beitrag/... => /post/..., /seite/... => /page/...
-- Old URLs also redirect, but menu items are only highlighted after this migration.
SET NAMES utf8mb4;

UPDATE nav_items SET href = '/news' WHERE href = '/aktuelles';
UPDATE nav_items SET href = CONCAT('/post/', SUBSTRING(href, 10)) WHERE href LIKE '/beitrag/%';
UPDATE nav_items SET href = CONCAT('/page/', SUBSTRING(href, 8)) WHERE href LIKE '/seite/%';

UPDATE nav_items SET active_prefix = '/news' WHERE active_prefix = '/aktuelles';
UPDATE nav_items SET active_prefix = CONCAT('/post', SUBSTRING(active_prefix, 9))
  WHERE active_prefix = '/beitrag' OR active_prefix LIKE '/beitrag/%';
UPDATE nav_items SET active_prefix = CONCAT('/page', SUBSTRING(active_prefix, 7))
  WHERE active_prefix = '/seite' OR active_prefix LIKE '/seite/%';

UPDATE home_sections SET settings_json =
  REPLACE(REPLACE(REPLACE(CAST(settings_json AS CHAR),
    '"/aktuelles', '"/news'), '"/beitrag/', '"/post/'), '"/seite/', '"/page/');

UPDATE pages SET body_html =
  REPLACE(REPLACE(REPLACE(body_html,
    'href="/aktuelles', 'href="/news'), 'href="/beitrag/', 'href="/post/'), 'href="/seite/', 'href="/page/')
  WHERE body_html LIKE '%href="/aktuelles%' OR body_html LIKE '%href="/beitrag/%' OR body_html LIKE '%href="/seite/%';

UPDATE posts SET body_html =
  REPLACE(REPLACE(REPLACE(body_html,
    'href="/aktuelles', 'href="/news'), 'href="/beitrag/', 'href="/post/'), 'href="/seite/', 'href="/page/')
  WHERE body_html LIKE '%href="/aktuelles%' OR body_html LIKE '%href="/beitrag/%' OR body_html LIKE '%href="/seite/%';
