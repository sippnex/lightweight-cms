<?php

declare(strict_types=1);

/** Receives the forms of the website. The CMS has already checked the CSRF token. */
final class FormsController
{
    public function submit(int $id): void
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

        $repository = new FormsRepository();
        $form = $repository->find($id);
        if ($form === null) {
            redirect($page);
        }
        // Visitors do not see the field "website". If it is filled in, the sender is a bot.
        if ($this->text('website') !== '') {
            $this->back($page, $widgetId, ['form' => $id, 'sent' => true]);
        }

        $repeated = $repository->repeated($form);
        $result = FormsValidator::check($form, $repeated, (array) ($_POST['fields'] ?? []));
        // The last input of the form. If it is missing, PHP has cut off the request.
        if ($this->text('complete') !== '1') {
            $result['errors'][''] = t('forms.error_incomplete');
        }
        if ($result['errors']) {
            $this->back($page, $widgetId, ['form' => $id] + $result);
        }
        (new FormsSubmissionRepository())->create($form, $repeated, $result['values'], $page);
        $this->back($page, $widgetId, ['form' => $id, 'sent' => true]);
    }

    /** Called by js/forms.js while a form is open, so that the session does not expire during long entries. */
    public function keepAlive(): void
    {
        json_response(['ok' => true]);
    }

    /** Show the result in the widget (views/forms.php). */
    private function back(string $page, string $widgetId, array $state): never
    {
        flash('forms.' . $widgetId, json_encode($state, JSON_THROW_ON_ERROR));
        redirect($page . '#' . $widgetId);
    }

    private function text(string $key): string
    {
        $value = $_POST[$key] ?? '';
        return is_string($value) ? trim($value) : '';
    }
}
