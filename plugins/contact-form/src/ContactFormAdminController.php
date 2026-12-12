<?php

declare(strict_types=1);

/** Admin page "Messages". The CMS has already checked the login and, for POST, the CSRF token. */
final class ContactFormAdminController
{
    private const URL = '/admin/plugins/contact-form/messages';
    private const PER_PAGE = 50;

    private ContactFormMessageRepository $messages;

    public function __construct()
    {
        $this->messages = new ContactFormMessageRepository();
    }

    public function index(): void
    {
        $pages = max(1, (int) ceil($this->messages->count() / self::PER_PAGE));
        $page = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
        render('plugins/contact-form/admin/index', [
            'title' => t('contact-form.messages'),
            'messages' => $this->messages->page($page, self::PER_PAGE),
            'page' => $page,
            'pages' => $pages,
            'baseUrl' => self::URL,
            'success' => flash('success'),
        ], 'admin/layouts/admin');
    }

    public function show(int $id): void
    {
        $message = $this->messages->find($id);
        if (!$message) {
            redirect(self::URL);
        }
        render('plugins/contact-form/admin/show', [
            'title' => t('contact-form.message_from', ['name' => $message['name']]),
            'message' => $message,
            'baseUrl' => self::URL,
        ], 'admin/layouts/admin');
    }

    public function destroy(int $id): void
    {
        $this->messages->delete($id);
        flash('success', t('contact-form.deleted'));
        redirect(self::URL);
    }
}
