<?php

declare(strict_types=1);

/** Create, edit and delete the entries of one plugin collection. The plugin only declares the fields. */
final class AdminPluginItemController
{
    private PluginItemRepository $items;
    private array $definition;
    private string $baseUrl;

    public function __construct(private string $plugin, private string $collection)
    {
        $definition = Plugins::collection($plugin, $collection);
        if ($definition === null) {
            flash('error', t('plugins.not_found'));
            redirect('/admin/plugins');
        }
        $this->definition = $definition;
        $this->items = new PluginItemRepository();
        $this->baseUrl = '/admin/plugins/' . $plugin . '/' . $collection;
    }

    public function index(): void
    {
        render('admin/plugin-items/index', [
            'title' => $this->definition['label'],
            'fields' => $this->definition['fields'],
            'items' => Plugins::items($this->plugin, $this->collection),
            'baseUrl' => $this->baseUrl,
            'success' => flash('success'),
        ], 'admin/layouts/admin');
    }

    public function create(): void
    {
        $this->form(null);
    }

    public function store(): void
    {
        verify_csrf();
        $data = $this->validated();
        if ($data === null) {
            redirect($this->baseUrl . '/create');
        }
        $this->items->create($this->plugin, $this->collection, $data);
        flash('success', t('plugins.item_saved'));
        redirect($this->baseUrl);
    }

    public function edit(int $id): void
    {
        $item = $this->items->find($this->plugin, $this->collection, $id);
        if (!$item) {
            redirect($this->baseUrl);
        }
        $this->form($item);
    }

    public function update(int $id): void
    {
        verify_csrf();
        if (!$this->items->find($this->plugin, $this->collection, $id)) {
            redirect($this->baseUrl);
        }
        $data = $this->validated();
        if ($data === null) {
            redirect($this->baseUrl . '/' . $id . '/edit');
        }
        $this->items->update($this->plugin, $this->collection, $id, $data);
        flash('success', t('plugins.item_saved'));
        redirect($this->baseUrl);
    }

    public function destroy(int $id): void
    {
        verify_csrf();
        $this->items->delete($this->plugin, $this->collection, $id);
        flash('success', t('plugins.item_deleted'));
        redirect($this->baseUrl);
    }

    private function form(?array $item): void
    {
        render('admin/plugin-items/form', [
            'title' => $this->definition['label'] . ' – ' . ($item ? t('action.edit') : t('action.create')),
            'fields' => $this->definition['fields'],
            'item' => $item,
            'baseUrl' => $this->baseUrl,
            'error' => flash('error'),
        ], 'admin/layouts/admin');
    }

    private function validated(): ?array
    {
        $input = (array) ($_POST['fields'] ?? []);
        $invalid = PluginFields::firstInvalid($this->definition['fields'], $input);
        if ($invalid !== null) {
            flash('error', t('plugins.field_invalid', ['field' => $invalid]));
            return null;
        }
        return PluginFields::clean($this->definition['fields'], $input);
    }
}
