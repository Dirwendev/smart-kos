<?php

namespace App\Http\Controllers;

use App\Models\Camera;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CameraController extends Controller
{
    public function index()
    {
        return view('cameras.index', ['cameras' => Camera::withCount('events')->orderBy('sort_order')->orderBy('name')->get()]);
    }

    public function create()
    {
        return view('cameras.form', ['camera' => new Camera(['stream_type' => 'snapshot', 'is_active' => true])]);
    }

    public function store(Request $request)
    {
        Camera::create($this->validated($request));

        return redirect()->route('cameras.index')->with('success', 'Kamera ditambahkan.');
    }

    public function edit(Camera $camera)
    {
        return view('cameras.form', compact('camera'));
    }

    public function update(Request $request, Camera $camera)
    {
        $data = $this->validated($request, $camera);
        // Password kosong = tidak diubah
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }
        $camera->update($data);

        return redirect()->route('cameras.index')->with('success', 'Kamera diperbarui.');
    }

    public function destroy(Camera $camera)
    {
        $camera->delete();

        return redirect()->route('cameras.index')->with('success', 'Kamera dihapus.');
    }

    protected function validated(Request $request, ?Camera $camera = null): array
    {
        $request->merge(['code' => Str::slug($request->input('code') ?: $request->input('name'))]);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', Rule::unique('cameras')->ignore($camera)],
            'name' => ['required', 'string', 'max:100'],
            'location' => ['nullable', 'string', 'max:100'],
            'stream_type' => ['required', Rule::in(array_keys(Camera::STREAM_TYPES))],
            'stream_url' => ['nullable', 'url:http,https', 'max:1000'],
            'snapshot_url' => ['nullable', 'url:http,https', 'max:1000'],
            'username' => ['nullable', 'string', 'max:100'],
            'password' => ['nullable', 'string', 'max:100'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        $data['insecure_tls'] = $request->boolean('insecure_tls');
        $data['sort_order'] = $data['sort_order'] ?? 0;

        return $data;
    }
}
