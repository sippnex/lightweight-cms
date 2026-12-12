<?php
$heroes = array_values(array_filter($sections, static fn ($s) => $s['type'] === 'hero'));
$mid = array_values(array_filter($sections, static fn ($s) => in_array($s['type'], ['news', 'calendar'], true)));
$rest = array_values(array_filter($sections, static fn ($s) => !in_array($s['type'], ['hero', 'news', 'calendar'], true)));
?>

<?php foreach ($heroes as $section): ?>
  <?php $settings = $section['settings'] ?? []; ?>
  <section class="hero" aria-labelledby="hero-heading-<?= (int) $section['id'] ?>">
    <div class="hero-media">
      <img
        src="<?= e($settings['image'] ?? '/images/banner-home.svg') ?>"
        width="1600"
        height="900"
        alt=""
        class="hero-image"
      />
    </div>
    <div class="hero-overlay">
      <?php if (!empty($settings['brand'])): ?>
        <p class="hero-brand"><?= e($settings['brand']) ?></p>
      <?php endif; ?>
      <h1 id="hero-heading-<?= (int) $section['id'] ?>"><?= e($settings['heading'] ?? $section['title']) ?></h1>
      <?php if (!empty($settings['lead'])): ?>
        <p class="hero-lead"><?= e($settings['lead']) ?></p>
      <?php endif; ?>
      <div class="hero-actions">
        <?php if (!empty($settings['primary_label'])): ?>
          <a href="<?= e($settings['primary_href'] ?? '#') ?>" class="btn btn-primary"><?= e($settings['primary_label']) ?></a>
        <?php endif; ?>
        <?php if (!empty($settings['secondary_label'])): ?>
          <a href="<?= e($settings['secondary_href'] ?? '#') ?>" class="btn btn-secondary"><?= e($settings['secondary_label']) ?></a>
        <?php endif; ?>
      </div>
    </div>
  </section>
<?php endforeach; ?>

<?php if ($mid || $rest): ?>
  <div class="content-inner">
    <?php if ($mid): ?>
      <div class="home-split">
        <?php foreach ($mid as $section): ?>
          <?php $settings = $section['settings'] ?? []; ?>
          <?php if ($section['type'] === 'news'): ?>
            <section class="section news-section" aria-labelledby="news-heading-<?= (int) $section['id'] ?>">
              <div class="section-header">
                <h2 id="news-heading-<?= (int) $section['id'] ?>"><?= e($section['title'] ?: t('site.news')) ?></h2>
                <?php if (!empty($settings['subtitle'])): ?>
                  <p><?= e($settings['subtitle']) ?></p>
                <?php endif; ?>
              </div>
              <ul class="news-grid">
                <?php foreach ($newsPosts as $post): ?>
                  <li>
                    <article class="news-card">
                      <a href="/post/<?= e($post['slug']) ?>" class="news-card-link">
                        <?php if (!empty($post['image_path'])): ?>
                          <img
                            class="news-card-image"
                            src="<?= e($post['image_path']) ?>"
                            width="600"
                            height="400"
                            alt="<?= e($post['image_alt'] ?? '') ?>"
                          />
                        <?php endif; ?>
                        <div class="news-card-body">
                          <time datetime="<?= e(substr((string) $post['published_at'], 0, 10)) ?>"><?= e(format_date($post['published_at'])) ?></time>
                          <h3><?= e($post['title']) ?></h3>
                          <p><?= e($post['teaser']) ?></p>
                        </div>
                      </a>
                    </article>
                  </li>
                <?php endforeach; ?>
              </ul>
              <?php if (!empty($settings['more_label'])): ?>
                <p class="section-more">
                  <a href="<?= e($settings['more_href'] ?? '/news') ?>" class="text-link"><?= e($settings['more_label']) ?></a>
                </p>
              <?php endif; ?>
            </section>
          <?php elseif ($section['type'] === 'calendar'): ?>
            <section class="section calendar-section" aria-labelledby="calendar-heading-<?= (int) $section['id'] ?>">
              <div class="section-header">
                <h2 id="calendar-heading-<?= (int) $section['id'] ?>"><?= e($section['title'] ?: t('site.events')) ?></h2>
                <?php if (!empty($settings['subtitle'])): ?>
                  <p><?= e($settings['subtitle']) ?></p>
                <?php endif; ?>
              </div>
              <div
                id="home-calendar"
                data-calendar
                data-calendar-texts="<?= e(calendar_texts()) ?>"
                data-calendar-compact
                data-upcoming-limit="<?= e((string) ($settings['upcoming_limit'] ?? 4)) ?>"
                <?php if (!empty($settings['more_href'])): ?>data-more-href="<?= e($settings['more_href']) ?>"<?php endif; ?>
              ></div>
            </section>
          <?php endif; ?>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php foreach ($rest as $section): ?>
      <?php $settings = $section['settings'] ?? []; ?>
      <?php if ($section['type'] === 'discover'): ?>
        <section class="section discover-section" aria-labelledby="discover-heading-<?= (int) $section['id'] ?>">
          <div class="section-header">
            <h2 id="discover-heading-<?= (int) $section['id'] ?>"><?= e($section['title'] ?: t('site.discover')) ?></h2>
            <?php if (!empty($settings['subtitle'])): ?>
              <p><?= e($settings['subtitle']) ?></p>
            <?php endif; ?>
          </div>
          <ul class="discover-list">
            <?php foreach (($settings['items'] ?? []) as $item): ?>
              <li>
                <a href="<?= e($item['href'] ?? '#') ?>">
                  <span class="discover-title"><?= e($item['title'] ?? '') ?></span>
                  <span class="discover-text"><?= e($item['text'] ?? '') ?></span>
                </a>
              </li>
            <?php endforeach; ?>
          </ul>
        </section>
      <?php elseif ($section['type'] === 'html'): ?>
        <section class="section">
          <div class="prose">
            <?= $settings['html'] ?? '' ?>
          </div>
        </section>
      <?php endif; ?>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
