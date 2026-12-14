<?php

namespace App\Http\Controllers;

use App\Models\ServiceCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ServiceCatalogController extends Controller
{
    public function index(): View
    {
        $catalog = ServiceCatalog::query()
            ->withCount('serviceRecords')
            ->orderBy('category')
            ->orderBy('name')
            ->get();

        return view('services.catalog', compact('catalog'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:service_catalog,name'],
            'category' => ['nullable', 'string', 'max:100'],
        ]);

        ServiceCatalog::create($data);

        return back()->with('success', 'Voce aggiunta al catalogo servizi.');
    }

    public function update(Request $request, ServiceCatalog $serviceCatalog): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('service_catalog', 'name')->ignore($serviceCatalog->id)],
            'category' => ['nullable', 'string', 'max:100'],
        ]);

        $serviceCatalog->update($data);

        return back()->with('success', 'Voce di catalogo aggiornata. Le schede collegate mostrano subito il nuovo nome.');
    }

    public function toggle(ServiceCatalog $serviceCatalog): RedirectResponse
    {
        $serviceCatalog->update(['is_active' => ! $serviceCatalog->is_active]);

        return back()->with('success', $serviceCatalog->is_active ? 'Voce riattivata.' : 'Voce archiviata; i collegamenti esistenti sono conservati.');
    }
}
