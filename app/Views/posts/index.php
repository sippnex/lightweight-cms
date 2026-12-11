<div class="content-inner">
  <header class="list-header">
    <h1>Aktuelles</h1>
    <p>Alle Neuigkeiten im Überblick</p>
  </header>

  <ul class="posts">
    <?php foreach ($posts as $post): ?>
      <li>
        <article>
          <a href="/beitrag/<?= e($post['slug']) ?>" class="post-teaser-link">
            <?php if (!empty($post['image_path'])): ?>
              <img
                class="post-teaser-image"
                src="<?= e($post['image_path']) ?>"
                width="600"
                height="400"
                alt="<?= e($post['image_alt'] ?? '') ?>"
              />
            <?php endif; ?>
            <div class="post-teaser-body">
              <time datetime="<?= e(substr((string) $post['published_at'], 0, 10)) ?>"><?= e(format_date_de($post['published_at'])) ?></time>
              <h2><?= e($post['title']) ?></h2>
              <p><?= e($post['teaser']) ?></p>
              <span class="read-more">Weiterlesen</span>
            </div>
          </a>
        </article>
      </li>
    <?php endforeach; ?>
  </ul>
</div>
