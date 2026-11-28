<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\City;
use App\Models\Guide;
use App\Models\Image;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class GuideController extends Controller
{
    // Listagem de guias no painel de administração (CMS)
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Guide::class);

        $user = Auth::user();
        $search = $request->query('search');
        $status = $request->query('status');
        $categoryId = $request->query('category_id');

        $query = Guide::query()
            ->with(['category', 'author', 'image'])
            ->latest();

        // Se for editor, visualiza apenas os seus próprios guias
        if (! $user->isAdmin()) {
            $query->where('author_id', $user->id);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('summary', 'like', "%{$search}%");
            });
        }

        if ($status && in_array($status, ['draft', 'published'], true)) {
            $query->where('status', $status);
        }

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        $guides = $query->paginate(10)->withQueryString();
        $categories = Category::all();

        return view('admin.guides.index', compact('guides', 'categories', 'search', 'status', 'categoryId'));
    }

    // Formulário de criação de um novo guia
    public function create(): View
    {
        Gate::authorize('create', Guide::class);

        $categories = Category::all();
        $cities = City::with('country')->orderBy('name')->get();

        return view('admin.guides.create', compact('categories', 'cities'));
    }

    // Grava um novo guia com validação, sanitização de HTML e transação
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Guide::class);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'summary' => ['required', 'string', 'max:500'],
            'content' => ['required', 'string'],
            'category_id' => ['required', 'exists:categories,id'],
            'city_id' => ['nullable', 'exists:cities,id'],
            'status' => ['required', 'in:draft,published'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'alt_text' => ['nullable', 'string', 'max:255'],
        ]);

        $selectedCity = !empty($validated['city_id']) ? City::find($validated['city_id']) : null;
        if (! $selectedCity && !empty($validated['title'])) {
            foreach (['Lisboa', 'Porto', 'Coimbra', 'Braga', 'Madrid', 'Barcelona', 'Valencia', 'Paris', 'Lyon', 'Roma', 'Bolonha', 'Berlim', 'Munique', 'Zagreb', 'Split', 'Dubrovnik', 'Praga'] as $c) {
                if (Str::contains(strtolower($validated['title']), strtolower($c))) {
                    $selectedCity = City::where('name', $c)->first();
                    break;
                }
            }
        }

        // Limpeza e sanitização de HTML para proteção contra ataques XSS
        $cleanContent = strip_tags($validated['content'], '<p><br><strong><em><b><i><u><h2><h3><h4><ul><ol><li><a><blockquote>');

        // Geração de slug único para o URL amigável
        $baseSlug = Str::slug($validated['title']);
        $slug = $baseSlug;
        $counter = 1;
        while (Guide::where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        // Transação de base de dados para garantir integridade entre o guia e a imagem
        DB::transaction(function () use ($validated, $slug, $cleanContent, $request, $selectedCity) {
            $guide = Guide::forceCreate([
                'title' => $validated['title'],
                'slug' => $slug,
                'summary' => $validated['summary'],
                'content' => $cleanContent,
                'category_id' => $validated['category_id'],
                'author_id' => Auth::id(),
                'city_id' => $selectedCity?->id,
                'city' => $selectedCity?->name,
                'status' => $validated['status'],
                'published_at' => $validated['status'] === 'published' ? now() : null,
            ]);

            if ($request->hasFile('image')) {
                $file = $request->file('image');
                $path = $file->store('guides', 'public');

                Image::create([
                    'guide_id' => $guide->id,
                    'path' => $path,
                    'mime_type' => $file->getClientMimeType(),
                    'size' => $file->getSize(),
                    'alt_text' => $validated['alt_text'] ?? $guide->title,
                ]);
            }
        });

        return redirect()->route('admin.guides.index')
            ->with('status', __('Guide created successfully.'));
    }

    // Redireciona a visualização para a rota pública do guia
    public function show(Guide $guide): RedirectResponse
    {
        Gate::authorize('update', $guide);

        return redirect()->route('guides.show', $guide->slug);
    }

    // Formulário de edição de um guia existente
    public function edit(Guide $guide): View
    {
        Gate::authorize('update', $guide);

        $categories = Category::all();
        $cities = City::with('country')->orderBy('name')->get();

        return view('admin.guides.edit', compact('guide', 'categories', 'cities'));
    }

    // Atualização de um guia existente
    public function update(Request $request, Guide $guide): RedirectResponse
    {
        Gate::authorize('update', $guide);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'summary' => ['required', 'string', 'max:500'],
            'content' => ['required', 'string'],
            'category_id' => ['required', 'exists:categories,id'],
            'city_id' => ['nullable', 'exists:cities,id'],
            'status' => ['required', 'in:draft,published'],
            'remove_image' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'alt_text' => ['nullable', 'string', 'max:255'],
        ]);

        $selectedCity = !empty($validated['city_id']) ? City::find($validated['city_id']) : null;
        if (! $selectedCity && !empty($validated['title'])) {
            foreach (['Lisboa', 'Porto', 'Coimbra', 'Braga', 'Madrid', 'Barcelona', 'Valencia', 'Paris', 'Lyon', 'Roma', 'Bolonha', 'Berlim', 'Munique', 'Zagreb', 'Split', 'Dubrovnik', 'Praga'] as $c) {
                if (Str::contains(strtolower($validated['title']), strtolower($c))) {
                    $selectedCity = City::where('name', $c)->first();
                    break;
                }
            }
        }
        $cleanContent = strip_tags($validated['content'], '<p><br><strong><em><b><i><u><h2><h3><h4><ul><ol><li><a><blockquote>');

        DB::transaction(function () use ($validated, $guide, $cleanContent, $request, $selectedCity) {
            // Regista a data de publicação caso mude para publicado pela primeira vez
            $publishedAt = $guide->published_at;
            if ($validated['status'] === 'published' && ! $publishedAt) {
                $publishedAt = now();
            } elseif ($validated['status'] === 'draft') {
                $publishedAt = null;
            }

            $guide->update([
                'title' => $validated['title'],
                'summary' => $validated['summary'],
                'content' => $cleanContent,
                'category_id' => $validated['category_id'],
                'city_id' => $selectedCity?->id,
                'city' => $selectedCity?->name,
                'status' => $validated['status'],
                'published_at' => $publishedAt,
            ]);

            // Remoção de imagem existente solicitada pelo utilizador
            if ($request->boolean('remove_image') && $guide->image) {
                Storage::disk('public')->delete($guide->image->path);
                $guide->image->delete();
            }

            // Upload e substituição da nova imagem
            if ($request->hasFile('image')) {
                if ($guide->image) {
                    Storage::disk('public')->delete($guide->image->path);
                    $guide->image->delete();
                }

                $file = $request->file('image');
                $path = $file->store('guides', 'public');

                Image::create([
                    'guide_id' => $guide->id,
                    'path' => $path,
                    'mime_type' => $file->getClientMimeType(),
                    'size' => $file->getSize(),
                    'alt_text' => $validated['alt_text'] ?? $guide->title,
                ]);
            }
        });

        return redirect()->route('admin.guides.index')
            ->with('status', __('Guide updated successfully.'));
    }

    // Elimina o guia e o ficheiro da imagem associada
    public function destroy(Guide $guide): RedirectResponse
    {
        Gate::authorize('delete', $guide);

        DB::transaction(function () use ($guide) {
            if ($guide->image) {
                Storage::disk('public')->delete($guide->image->path);
                $guide->image->delete();
            }
            $guide->delete();
        });

        return redirect()->route('admin.guides.index')
            ->with('status', __('Guide deleted successfully.'));
    }
}
