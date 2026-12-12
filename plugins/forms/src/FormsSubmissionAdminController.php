<?php

declare(strict_types=1);

/** Admin pages to browse submissions. The CMS has already checked the login and the CSRF token. */
final class FormsSubmissionAdminController
{
    private const PER_PAGE = 50;

    private FormsRepository $forms;
    private FormsSubmissionRepository $submissions;

    public function __construct()
    {
        $this->forms = new FormsRepository();
        $this->submissions = new FormsSubmissionRepository();
    }

    public function index(int $formId): void
    {
        $form = $this->forms->find($formId);
        if (!$form) {
            redirect(FormsAdminController::URL);
        }
        $count = (int) ($this->submissions->counts()[$formId] ?? 0);
        $pages = max(1, (int) ceil($count / self::PER_PAGE));
        $page = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
        render('plugins/forms/admin/submissions', [
            'title' => t('forms.submissions_of', ['form' => $form['name']]),
            'form' => $form,
            'submissions' => $this->submissions->page($formId, $page, self::PER_PAGE),
            'count' => $count,
            'page' => $page,
            'pages' => $pages,
            'baseUrl' => FormsAdminController::URL,
            'success' => flash('success'),
        ], 'admin/layouts/admin');
    }

    public function show(int $id): void
    {
        $submission = $this->submissions->find($id);
        $form = $submission ? $this->forms->find((int) $submission['form_id']) : null;
        if (!$form) {
            redirect(FormsAdminController::URL);
        }
        render('plugins/forms/admin/submission', [
            'title' => $form['name'],
            'submission' => $submission,
            'entries' => $this->submissions->entries($id),
            'baseUrl' => FormsAdminController::URL,
        ], 'admin/layouts/admin');
    }

    public function destroy(int $id): void
    {
        $submission = $this->submissions->find($id);
        if (!$submission) {
            redirect(FormsAdminController::URL);
        }
        $this->submissions->delete($id);
        flash('success', t('forms.submission_deleted'));
        redirect(FormsAdminController::URL . '/' . (int) $submission['form_id'] . '/submissions');
    }
}
