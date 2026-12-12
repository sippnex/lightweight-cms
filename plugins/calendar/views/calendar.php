<?php
$json = static fn (array $data): string => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
$texts = [
    'event' => t('calendar.event'),
    'dayOne' => t('calendar.day_one'),
    'dayMany' => t('calendar.day_many'),
    'prevMonth' => t('calendar.prev_month'),
    'nextMonth' => t('calendar.next_month'),
    'noneOnDay' => t('calendar.none_on_day'),
    'upcoming' => t('calendar.upcoming'),
    'inMonth' => t('calendar.in_month'),
    'noneUpcoming' => t('calendar.none_upcoming'),
    'noneInMonth' => t('calendar.none_in_month'),
    'viewAll' => t('calendar.view_all'),
];
?>
<div
  id="<?= e($widgetId) ?>"
  data-calendar
  data-calendar-events="<?= e($json(plugin_items('calendar', 'events'))) ?>"
  data-calendar-texts="<?= e($json($texts)) ?>"
  <?php if ($settings['compact']): ?>data-calendar-compact<?php endif; ?>
  data-upcoming-limit="<?= (int) $settings['limit'] ?>"
  <?php if ($settings['more_href'] !== ''): ?>data-more-href="<?= e($settings['more_href']) ?>"<?php endif; ?>
></div>
