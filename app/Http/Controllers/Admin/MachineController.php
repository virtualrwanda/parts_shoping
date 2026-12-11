<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MachineListing;
use App\Support\AdminListing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class MachineController extends Controller
{
    public function index(Request $request)
    {
        return AdminListing::render($request, MachineListing::query(), 'admin.machines.index', 'machines', ['name', 'machine'],
            ['created_at' => 'Published date', 'name' => 'Machine name', 'hourly_rate' => 'Hourly rate', 'daily_rate' => 'Daily rate'],
            ['ID' => fn ($machine) => $machine->id, 'Machine' => fn ($machine) => $machine->name,
                'Type' => fn ($machine) => config('equipment.'.$machine->machine),
                'Hourly rate (RWF)' => fn ($machine) => $machine->hourly_rate,
                'Daily rate (RWF)' => fn ($machine) => $machine->daily_rate],
            ['field' => 'machine', 'label' => 'Equipment type', 'options' => config('equipment')]);
    }

    public function create() { return view('admin.machines.form'); }
    public function show(MachineListing $machine) { return view('admin.machines.show', compact('machine')); }
    public function edit(MachineListing $machine) { return view('admin.machines.form', compact('machine')); }

    public function store(Request $request)
    {
        return $this->save($request, new MachineListing());
    }

    public function update(Request $request, MachineListing $machine)
    {
        return $this->save($request, $machine);
    }

    private function save(Request $request, MachineListing $machine)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255', 'machine' => ['required', Rule::in(array_keys(config('equipment')))],
            'hourly_rate' => 'required|integer|min:1|max:100000000', 'daily_rate' => 'required|integer|min:1|max:100000000',
            'image' => [$machine->exists ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);
        unset($data['image']);
        $image = $request->hasFile('image') ? $request->file('image')->store('machines', 'public') : null;
        abort_if($request->hasFile('image') && !$image, 503, 'The machine photo could not be stored.');
        $oldImage = null;
        try {
            DB::transaction(function () use ($machine, $data, $image, &$oldImage) {
                $record = $machine->exists ? MachineListing::whereKey($machine->id)->lockForUpdate()->firstOrFail() : $machine;
                $oldImage = $record->image;
                $record->fill($data);
                if ($image) $record->image = $image;
                $record->save();
            });
        } catch (\Throwable $error) {
            if ($image) Storage::disk('public')->delete($image);
            throw $error;
        }
        if ($image && $oldImage && $oldImage !== $image) Storage::disk('public')->delete($oldImage);
        return redirect()->route('admin.machines.index')->with('success', 'Rental machine saved. The landing page and booking catalog are updated.');
    }

    public function destroy(MachineListing $machine)
    {
        DB::transaction(function () use ($machine) {
            MachineListing::whereKey($machine->id)->lockForUpdate()->firstOrFail()->delete();
        });
        return redirect()->route('admin.machines.index')->with('success', 'Machine removed from rental listings. Existing bookings are preserved.');
    }
}
