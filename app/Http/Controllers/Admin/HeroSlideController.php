<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{ActivityLog, HeroSlide};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class HeroSlideController extends Controller
{
    public function index()
    {
        return view('admin.hero.index', ['slides' => HeroSlide::orderBy('sort_order')->orderBy('id')->paginate(10),
            'settings' => DB::table('hero_settings')->find(1)]);
    }
    public function create() { return view('admin.hero.form'); }
    public function edit(HeroSlide $hero_slide) { return view('admin.hero.form', ['slide' => $hero_slide]); }
    public function show(HeroSlide $hero_slide)
    {
        return view('shop.hero-preview', ['heroSlides' => collect([$hero_slide]), 'heroSettings' => (object) ['autoplay' => false, 'interval_seconds' => 7]]);
    }
    public function store(Request $request) { return $this->save($request, new HeroSlide()); }
    public function update(Request $request, HeroSlide $hero_slide) { return $this->save($request, $hero_slide); }

    private function save(Request $request, HeroSlide $slide)
    {
        $data = $request->validate([
            'eyebrow' => 'nullable|string|max:100', 'headline' => 'required|string|max:160', 'accent' => 'nullable|string|max:100',
            'description' => 'nullable|string|max:1000', 'caption' => 'nullable|string|max:160',
            'template' => ['required', Rule::in(array_keys(HeroSlide::TEMPLATES))],
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096', 'image_alt' => 'nullable|string|max:255',
            'primary_label' => 'required|string|max:60', 'primary_target' => ['required', Rule::in(array_keys(HeroSlide::TARGETS))],
            'secondary_label' => 'nullable|string|max:60', 'secondary_target' => ['nullable', 'required_with:secondary_label', Rule::in(array_keys(HeroSlide::TARGETS))],
            'is_active' => 'required|boolean', 'sort_order' => 'required|integer|between:0,10000',
        ]);
        if (in_array($data['template'], ['split', 'banner'], true) && !$request->hasFile('image') && !$slide->image) {
            throw ValidationException::withMessages(['image' => 'Upload a banner image for this template.']);
        }
        if (($request->hasFile('image') || $slide->image) && blank($data['image_alt'] ?? null)) {
            throw ValidationException::withMessages(['image_alt' => 'Describe the image for visitors using screen readers.']);
        }
        unset($data['image']);
        if (blank($data['secondary_label'] ?? null)) $data['secondary_target'] = null;
        $image = $request->hasFile('image') ? $request->file('image')->store('banners', 'public') : null;
        abort_if($request->hasFile('image') && !$image, 503, 'The image could not be stored.');
        $oldImage = null;
        try {
            DB::transaction(function () use ($slide, $data, $image, &$oldImage) {
                $record = $slide->exists ? HeroSlide::whereKey($slide->id)->lockForUpdate()->firstOrFail() : $slide;
                $oldImage = $record->image;
                $record->fill($data);
                if ($image) $record->image = $image;
                $record->save();
            });
        } catch (\Throwable $error) { if ($image) Storage::disk('public')->delete($image); throw $error; }
        if ($image && $oldImage && $oldImage !== $image) Storage::disk('public')->delete($oldImage);
        return redirect()->route('admin.hero-slides.index')->with('success', 'Hero slide saved. Published slides appear on the landing page.');
    }
    public function destroy(HeroSlide $hero_slide)
    {
        $image = DB::transaction(function () use ($hero_slide) {
            $record = HeroSlide::whereKey($hero_slide->id)->lockForUpdate()->firstOrFail();
            $image = $record->image;
            $record->delete();
            return $image;
        });
        if ($image) Storage::disk('public')->delete($image);
        return redirect()->route('admin.hero-slides.index')->with('success', 'Hero slide deleted.');
    }
    public function settings(Request $request)
    {
        $data = $request->validate(['autoplay' => 'required|boolean', 'interval_seconds' => 'required|integer|between:5,20']);
        DB::transaction(function () use ($request, $data) {
            DB::table('hero_settings')->where('id', 1)->update($data + ['updated_at' => now()]);
            ActivityLog::create(['user_id' => $request->user()->id, 'action' => 'updated', 'model_type' => 'HeroSettings', 'model_id' => 1, 'description' => 'Updated hero slideshow settings.']);
        });
        return back()->with('success', 'Slideshow settings saved.');
    }
}
