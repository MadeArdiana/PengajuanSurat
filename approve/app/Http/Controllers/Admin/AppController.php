<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\RecordsAudit;
use App\Http\Controllers\Controller;
use App\Models\App;
use App\Models\Category;
use App\Models\SubApp;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AppController extends Controller
{
    use RecordsAudit;

    public function index()
    {
        $categories = Category::with('apps.subApps')->orderBy('name')->get();

        return view('apps.index', compact('categories'));
    }

    public function create()
    {
        $categories = Category::orderBy('name')->get();

        return view('apps.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $app = App::create($data);

        $this->audit('app.created', $app, ['category_id' => $data['category_id']]);

        return redirect()->route('admin.apps.index')->with('success', 'Aplikasi berhasil ditambahkan.');
    }

    public function edit(App $app)
    {
        $app->load('subApps');
        $categories = Category::orderBy('name')->get();

        return view('apps.edit', compact('app', 'categories'));
    }

    public function update(Request $request, App $app)
    {
        $data = $request->validate([
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $app->update($data);

        $this->audit('app.updated', $app);

        return redirect()->route('admin.apps.index')->with('success', 'Aplikasi berhasil diperbarui.');
    }

    public function destroy(App $app)
    {
        $this->audit('app.deleted', $app);

        $app->delete();

        return redirect()->route('admin.apps.index')->with('success', 'Aplikasi beserta sub-aplikasinya dihapus.');
    }

    public function storeSubApp(Request $request, App $app)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $subApp = $app->subApps()->create($data);

        $this->audit('subapp.created', $subApp, ['app_id' => $app->id]);

        return back()->with('success', 'Sub-aplikasi berhasil ditambahkan.');
    }

    public function destroySubApp(SubApp $subApp)
    {
        $this->audit('subapp.deleted', $subApp);

        $subApp->delete();

        return back()->with('success', 'Sub-aplikasi dihapus.');
    }
}
