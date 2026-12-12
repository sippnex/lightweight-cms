<?php

declare(strict_types=1);

/** Receives the form (views/contact-form.php). The CMS has already checked the CSRF token. */
final class ContactFormController
{
    public function submit(): void
    {
        $page = $this->text('page');
        // Only paths of this site, so that the form cannot redirect visitors to other websites.
        if (preg_match('~^/(?![/\\\\])[^\s\\\\]{0,254}$~uD', $page) !== 1) {
            $page = '/';
        }
        $widgetId = $this->text('widget');
        if (preg_match('/^widget-\d{1,4}$/D', $widgetId) !== 1) {
            $widgetId = 'widget-1';
        }

        $data = [
            'name' => $this->text('name'),
            'email' => $this->text('email'),
            'message' => str_replace("\r\n", "\n", $this->text('message')),
        ];
        // Visitors do not see the field "website". If it is filled in, the sender is a bot.
        $isSpam = $this->text('website') !== '';
        if (!$isSpam && !$this->isValid($data)) {
            $this->back($page, $widgetId, ['error' => true, 'values' => $data]);
        }
        if (!$isSpam) {
            (new ContactFormMessageRepository())->create($data + ['page' => $page]);
        }
        $this->back($page, $widgetId, ['sent' => true]);
    }

    private function isValid(array $data): bool
    {
        return preg_match('/^.{1,120}$/u', $data['name']) === 1
            && strlen($data['email']) <= 190
            && filter_var($data['email'], FILTER_VALIDATE_EMAIL) !== false
            && preg_match('/^.{1,5000}$/su', $data['message']) === 1;
    }

    private function back(string $page, string $widgetId, array $state): never
    {
        flash('contact-form.' . $widgetId, (string) json_encode($state, JSON_INVALID_UTF8_SUBSTITUTE));
        redirect($page . '#' . $widgetId);
    }

    private function text(string $key): string
    {
        $value = $_POST[$key] ?? '';
        return is_string($value) ? trim($value) : '';
    }
}
