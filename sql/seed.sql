-- Neutral demo content for a fresh install. Replace or delete it in the admin.
-- Admin user is created/updated by bin/install.php (do not rely on a seeded password here).

INSERT INTO pages (title, slug, meta_description, body_html, status, template) VALUES
(
  'Über uns',
  'ueber-uns',
  'Wer wir sind und was wir tun.',
  '<h2>Wer wir sind</h2>
<p>Dies ist eine Beispielseite. Beschreiben Sie hier, wer Sie sind und was Ihr Angebot ausmacht.</p>
<h2>So bearbeiten Sie diese Seite</h2>
<p>Melden Sie sich im Admin-Bereich an und öffnen Sie <strong>Seiten</strong>. Dort können Sie Titel, Adresse (Slug), Inhalt und Status jeder Seite ändern.</p>',
  'published',
  'default'
),
(
  'Termine',
  'termine',
  'Kommende Termine im Überblick.',
  '<p>Alle kommenden Termine im Überblick. Die Termine werden in <code>public/js/events.js</code> gepflegt.</p>',
  'published',
  'calendar'
),
(
  'Kontakt',
  'kontakt',
  'So erreichen Sie uns.',
  '<p>Beispiel-Organisation<br />Musterstraße 1<br />12345 Musterstadt</p>
<p>E-Mail: <a href="mailto:info@example.org">info@example.org</a></p>',
  'published',
  'default'
),
(
  'Impressum',
  'impressum',
  'Impressum',
  '<p>Bitte ergänzen Sie hier die gesetzlich vorgeschriebenen Angaben zum Anbieter dieser Website.</p>',
  'published',
  'default'
),
(
  'Datenschutz',
  'datenschutz',
  'Datenschutzerklärung',
  '<p>Bitte ergänzen Sie hier Ihre Datenschutzerklärung.</p>',
  'published',
  'default'
)
ON DUPLICATE KEY UPDATE title = VALUES(title);

INSERT INTO posts (title, slug, teaser, body_html, image_path, image_alt, status, published_at) VALUES
(
  'Willkommen bei Lightweight CMS',
  'willkommen',
  'Ihre neue Website ist eingerichtet. Hier erfahren Sie, wie es weitergeht.',
  '<p>Herzlichen Glückwunsch, die Installation war erfolgreich. Alle Inhalte dieser Website sind Beispiele und können im Admin-Bereich unter <code>/admin</code> bearbeitet oder gelöscht werden.</p>
<ul>
<li><strong>Startseite:</strong> Abschnitte anlegen, sortieren und ein- oder ausblenden.</li>
<li><strong>Seiten und Beiträge:</strong> Inhalte mit dem Editor schreiben und veröffentlichen.</li>
<li><strong>Navigation:</strong> Menüeinträge für Kopf- und Fußzeile pflegen.</li>
<li><strong>Mediathek:</strong> Bilder hochladen und in Inhalte einfügen.</li>
</ul>',
  '/images/placeholder.svg',
  '',
  'published',
  '2026-12-01 10:00:00'
),
(
  'Die Startseite gestalten',
  'startseite-gestalten',
  'Die Startseite besteht aus Abschnitten, die Sie frei anordnen können.',
  '<p>Unter <strong>Startseite</strong> im Admin-Bereich stehen fünf Abschnittstypen zur Verfügung: Hero, Neuigkeiten, Kalender, Entdecken und freier Inhalt.</p>
<p>Über die Reihenfolge legen Sie fest, wie die Abschnitte angeordnet werden. Inaktive Abschnitte bleiben gespeichert, werden aber nicht angezeigt.</p>',
  '/images/placeholder.svg',
  '',
  'published',
  '2026-11-24 10:00:00'
),
(
  'Bilder hochladen',
  'bilder-hochladen',
  'Bilder landen in der Mediathek und lassen sich direkt im Editor einfügen.',
  '<p>Laden Sie Bilder in der <strong>Mediathek</strong> hoch oder nutzen Sie die Bild-Schaltfläche im Editor. Vergeben Sie einen aussagekräftigen Alternativtext, damit Ihre Inhalte barrierefrei bleiben.</p>',
  '/images/placeholder.svg',
  '',
  'published',
  '2026-11-17 10:00:00'
)
ON DUPLICATE KEY UPDATE title = VALUES(title);

INSERT INTO nav_items (label, href, location, sort_order, is_active, exact_match, active_prefix) VALUES
('Startseite', '/', 'main', 10, 1, 1, NULL),
('Aktuelles', '/aktuelles', 'main', 20, 1, 0, '/beitrag'),
('Über uns', '/seite/ueber-uns', 'main', 30, 1, 0, NULL),
('Termine', '/seite/termine', 'main', 40, 1, 0, NULL),
('Kontakt', '/seite/kontakt', 'main', 50, 1, 0, NULL),
('Kontakt', '/seite/kontakt', 'footer', 10, 1, 0, NULL),
('Impressum', '/seite/impressum', 'footer', 20, 1, 0, NULL),
('Datenschutz', '/seite/datenschutz', 'footer', 30, 1, 0, NULL);

INSERT INTO home_sections (type, title, settings_json, sort_order, is_active) VALUES
(
  'hero',
  'Hero',
  JSON_OBJECT(
    'brand', 'Lightweight CMS',
    'heading', 'Ihre Website. Einfach gepflegt.',
    'lead', 'Dies ist eine Beispiel-Startseite. Passen Sie Texte, Bilder und Abschnitte im Admin-Bereich an.',
    'image', '/images/banner-home.svg',
    'primary_label', 'Aktuelles',
    'primary_href', '/aktuelles',
    'secondary_label', 'Über uns',
    'secondary_href', '/seite/ueber-uns'
  ),
  10,
  1
),
(
  'news',
  'Aktuelles',
  JSON_OBJECT(
    'subtitle', 'Die neuesten Beiträge',
    'limit', 3,
    'more_label', 'Alle Beiträge ansehen',
    'more_href', '/aktuelles'
  ),
  20,
  1
),
(
  'calendar',
  'Termine',
  JSON_OBJECT(
    'subtitle', 'Kommende Termine',
    'upcoming_limit', 4,
    'more_href', '/seite/termine'
  ),
  30,
  1
),
(
  'discover',
  'Entdecken',
  JSON_OBJECT(
    'subtitle', 'Mehr über uns',
    'items', JSON_ARRAY(
      JSON_OBJECT('title', 'Über uns', 'text', 'Wer wir sind und was wir tun.', 'href', '/seite/ueber-uns'),
      JSON_OBJECT('title', 'Termine', 'text', 'Alle kommenden Termine im Kalender.', 'href', '/seite/termine'),
      JSON_OBJECT('title', 'Kontakt', 'text', 'So erreichen Sie uns.', 'href', '/seite/kontakt')
    )
  ),
  40,
  1
);
