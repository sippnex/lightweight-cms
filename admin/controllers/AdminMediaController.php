<?php

declare(strict_types=1);

final class AdminMediaController
{
    private MediaRepository $media;
    private MediaUploader $uploader;

    public function __construct()
    {
        $this->media = new MediaRepository();
        $this->uploader = new MediaUploader();
    }

    public function index(): void
    {
        render('admin/media/index', [
            'title' => t('media.title'),
            'items' => $this->media->all(),
            'maxBytes' => $this->uploader->maxBytes(),
            'success' => flash('success'),
            'error' => flash('error'),
        ], 'admin/layouts/admin');
    }

    public function upload(): void
    {
        verify_csrf();

        $wantsJson = str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')
            || ($_POST['response'] ?? '') === 'json';

        try {
            if (!isset($_FILES['file']) || !is_array($_FILES['file'])) {
                throw new RuntimeException(t('upload.no_file'));
            }
            $alt = isset($_POST['alt']) ? trim((string) $_POST['alt']) : null;
            $stored = $this->uploader->store($_FILES['file'], $alt);
            $id = $this->media->create($stored);

            if ($wantsJson) {
                json_response([
                    'ok' => true,
                    'id' => $id,
                    'url' => $stored['path'],
                    'alt' => $stored['alt'] ?? '',
                ]);
            }

            flash('success', t('media.uploaded'));
            redirect('/admin/media');
        } catch (Throwable $e) {
            if ($wantsJson) {
                json_response(['ok' => false, 'error' => $e->getMessage()], 422);
            }
            flash('error', $e->getMessage());
            redirect('/admin/media');
        }
    }

    public function update(int $id): void
    {
        verify_csrf();
        $item = $this->media->find($id);
        if (!$item) {
            flash('error', t('media.not_found'));
            redirect('/admin/media');
        }
        $alt = trim((string) ($_POST['alt'] ?? ''));
        $this->media->updateAlt($id, $alt !== '' ? $alt : null);
        flash('success', t('media.alt_saved'));
        redirect('/admin/media');
    }

    public function destroy(int $id): void
    {
        verify_csrf();
        $item = $this->media->find($id);
        if ($item) {
            $this->uploader->deleteFile((string) $item['path']);
            $this->media->delete($id);
            flash('success', t('media.deleted'));
        }
        redirect('/admin/media');
    }
}
