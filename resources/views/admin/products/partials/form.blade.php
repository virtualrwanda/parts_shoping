@if($errors->any())<div class="ui-alert ui-alert-danger"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="ui-grid">
@foreach(['name' => 'Product name', 'sku' => 'SKU'] as $field => $label)
<div class="md:col-span-6 mb-3"><label for="{{ $field }}" class="ui-label">{{ $label }}</label><input id="{{ $field }}" name="{{ $field }}" class="ui-input" value="{{ old($field, $product->$field ?? '') }}" required maxlength="255"></div>
@endforeach
</div>
<label for="description" class="ui-label">Description</label><textarea id="description" name="description" class="ui-input mb-3" rows="5" required maxlength="10000">{{ old('description', $product->description ?? '') }}</textarea>
<div class="ui-grid">
@foreach(['price' => 'Price (RWF)', 'sale_price' => 'Sale price (RWF)', 'stock' => 'Stock quantity'] as $field => $label)
<div class="md:col-span-4 mb-3"><label for="{{ $field }}" class="ui-label">{{ $label }}</label><input id="{{ $field }}" name="{{ $field }}" type="number" min="0" step="1" class="ui-input" value="{{ old($field, $product->$field ?? ($field === 'stock' ? 0 : '')) }}" @required($field !== 'sale_price')></div>
@endforeach
</div>
<label for="category_type" class="ui-label">Product group</label><select id="category_type" name="category_type" class="ui-input mb-3" required>@foreach(['vehicle-parts' => 'Vehicle parts', 'construction' => 'Construction'] as $key => $label)<option value="{{ $key }}" @selected(old('category_type', $product->category_type ?? '') === $key)>{{ $label }}</option>@endforeach</select>
<label for="category_id" class="ui-label">Category</label><select id="category_id" name="category_id" class="ui-input mb-3"><option value="">No category</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id', $product->category_id ?? '') == $category->id)>{{ $category->name }}</option>@endforeach</select>
<label for="images" class="ui-label">Two product images</label><input id="images" name="images[]" type="file" multiple accept="image/jpeg,image/png,image/gif" class="ui-input" @required(!isset($product) || count($product->images ?? []) !== 2)><p class="text-slate-600">Select exactly two images, up to 2 MB each. New uploads replace the current pair.</p>
@isset($product)<div class="flex flex-wrap gap-3 gap-3 mb-3">@foreach($product->image_urls as $url)<img src="{{ $url }}" alt="{{ $product->name }} photo {{ $loop->iteration }}" width="120" height="100" style="object-fit:contain">@endforeach</div>@endisset
<input type="hidden" name="is_active" value="0"><label class="block mb-2"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active ?? true))> Active in store</label>
<input type="hidden" name="is_featured" value="0"><label class="block mb-3"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $product->is_featured ?? false))> Featured</label>
<button type="submit" class="ui-button ui-primary">Save product</button>
