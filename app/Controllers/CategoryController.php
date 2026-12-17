<?php

namespace App\Controllers;

use App\Models\CategoryModel;

class CategoryController extends BaseController
{
    public function index()
    {
        $categories = db_connect()->table('categories c')
            ->select('c.*, COUNT(a.id) AS asset_count')
            ->join('assets a', 'a.category_id = c.id', 'left')
            ->groupBy('c.id')
            ->orderBy('c.name')
            ->get()->getResultArray();

        return view('categories/index', ['title' => 'Hardware categories', 'categories' => $categories]);
    }

    public function store()
    {
        if (! $this->validate([
            'name' => 'required|max_length[100]|is_unique[categories.name]',
            'description' => 'permit_empty|max_length[255]',
        ])) {
            return redirect()->back()->withInput()->with('error', 'Please check the category details.');
        }

        $data = [
            'name' => trim((string) $this->request->getPost('name')),
            'description' => trim((string) $this->request->getPost('description')) ?: null,
        ];
        if ($similar = $this->similarCategory($data['name'])) {
            return redirect()->back()->withInput()->with('error', 'A category named "' . $similar . '" already exists. Use it instead of adding a second one.');
        }
        $id = (new CategoryModel())->insert($data, true);
        write_audit('CREATE', 'Category', (int) $id, 'Created category ' . $data['name'] . '.', null, $data);

        return redirect()->to('/categories')->with('success', 'Category created.');
    }

    public function edit(int $id)
    {
        $category = (new CategoryModel())->find($id);
        if (! $category) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return view('categories/form', ['title' => 'Edit category', 'category' => $category]);
    }

    public function update(int $id)
    {
        $model = new CategoryModel();
        $old = $model->find($id);
        if (! $old) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        if (! $this->validate([
            'name' => "required|max_length[100]|is_unique[categories.name,id,{$id}]",
            'description' => 'permit_empty|max_length[255]',
        ])) {
            return redirect()->back()->withInput()->with('error', 'Please check the category details.');
        }

        $data = [
            'name' => trim((string) $this->request->getPost('name')),
            'description' => trim((string) $this->request->getPost('description')) ?: null,
        ];
        if ($similar = $this->similarCategory($data['name'], $id)) {
            return redirect()->back()->withInput()->with('error', 'A category named "' . $similar . '" already exists. Choose a different name.');
        }
        $model->update($id, $data);
        write_audit('UPDATE', 'Category', $id, 'Updated category ' . $data['name'] . '.', $old, $data);

        return redirect()->to('/categories')->with('success', 'Category updated.');
    }

    public function delete(int $id)
    {
        $model = new CategoryModel();
        $category = $model->find($id);
        if (! $category) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        if (db_connect()->table('assets')->where('category_id', $id)->countAllResults() > 0) {
            return redirect()->to('/categories')->with('error', 'A category in use cannot be deleted.');
        }

        $model->delete($id);
        write_audit('DELETE', 'Category', $id, 'Deleted category ' . $category['name'] . '.', $category, null);

        return redirect()->to('/categories')->with('success', 'Category deleted.');
    }

    /**
     * The name of an existing category that differs from $name only by case, spacing or a
     * plural "s" (e.g. "Monitor" vs "Monitors"), so near-duplicates are not created.
     */
    private function similarCategory(string $name, ?int $exceptId = null): ?string
    {
        // "es" is only a plural ending after s/x/z/ch/sh (switches, boxes); otherwise drop a final "s".
        $key = static fn (string $value): string => preg_replace('/((?<=[sxz])|(?<=ch)|(?<=sh))es$|s$/', '', preg_replace('/\s+/', ' ', strtolower(trim($value))));
        $builder = (new CategoryModel())->select('id, name');
        if ($exceptId !== null) {
            $builder->where('id !=', $exceptId);
        }
        foreach ($builder->findAll() as $category) {
            if ($key($category['name']) === $key($name)) {
                return $category['name'];
            }
        }

        return null;
    }
}
