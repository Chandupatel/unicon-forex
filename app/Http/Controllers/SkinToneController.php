<?php

namespace App\Http\Controllers;

use App\Models\SkinTone;
use App\Http\Requests\SkinToneRequest;
use Illuminate\Http\Request;

class SkinToneController extends Controller
{
    public function index()
    {
        $skinTones = SkinTone::paginate(12);
        return view('skin-tones.index', compact('skinTones'));
    }

    public function create()
    {
        return view('skin-tones.create');
    }

    public function store(SkinToneRequest $request)
    {
        SkinTone::create($request->validated());
        return redirect()->route('skin-tones.index')->with('success', 'Skin tone created successfully!');
    }

    public function show(SkinTone $skinTone)
    {
        return view('skin-tones.show', compact('skinTone'));
    }

    public function edit(SkinTone $skinTone)
    {
        return view('skin-tones.edit', compact('skinTone'));
    }

    public function update(SkinToneRequest $request, SkinTone $skinTone)
    {
        $skinTone->update($request->validated());
        return redirect()->route('skin-tones.index')->with('success', 'Skin tone updated successfully!');
    }

    public function destroy(SkinTone $skinTone)
    {
        $skinTone->delete();
        return redirect()->route('skin-tones.index')->with('success', 'Skin tone deleted successfully!');
    }
}
