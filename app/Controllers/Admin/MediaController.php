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
        Auth::requireLogin();
        render('admin/media/index', [
            'title' => 'Mediathek',
            'items' => $this->media->all(),
            'maxBytes' => $this->uploader->maxBytes(),
            'success' => flash('success'),
            'error' => flash('error'),
        ], 'layouts/admin');
    }

    public function upload(): void
    {
        Auth::requireLogin();
        verify_csrf();

        $wantsJson = str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')
            || ($_POST['response'] ?? '') === 'json';

        try {
            if (!isset($_FILES['file']) || !is_array($_FILES['file'])) {
                throw new RuntimeException('Keine Datei ausgewählt.');
            }
            $alt = isset($_POST['alt']) ? trim((string) $_POST['alt']) : null;
            $stored = $this->uploader->store($_FILES['file'], $alt);
            $id = $this->media->create($stored);

            if ($wantsJson) {
                $this->json([
                    'ok' => true,
                    'id' => $id,
                    'url' => $stored['path'],
                    'alt' => $stored['alt'] ?? '',
                ]);
            }

            flash('success', 'Datei hochgeladen.');
            redirect('/admin/media');
        } catch (Throwable $e) {
            if ($wantsJson) {
                http_response_code(422);
                $this->json(['ok' => false, 'error' => $e->getMessage()]);
            }
            flash('error', $e->getMessage());
            redirect('/admin/media');
        }
    }

    public function update(int $id): void
    {
        Auth::requireLogin();
        verify_csrf();
        $item = $this->media->find($id);
        if (!$item) {
            flash('error', 'Datei nicht gefunden.');
            redirect('/admin/media');
        }
        $alt = trim((string) ($_POST['alt'] ?? ''));
        $this->media->updateAlt($id, $alt !== '' ? $alt : null);
        flash('success', 'Alternativtext gespeichert.');
        redirect('/admin/media');
    }

    public function destroy(int $id): void
    {
        Auth::requireLogin();
        verify_csrf();
        $item = $this->media->find($id);
        if ($item) {
            $this->uploader->deleteFile((string) $item['path']);
            $this->media->delete($id);
            flash('success', 'Datei gelöscht.');
        }
        redirect('/admin/media');
    }

    /** @param array<string, mixed> $payload */
    private function json(array $payload): never
    {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
