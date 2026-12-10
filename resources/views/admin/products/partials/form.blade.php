@if($errors->any())<div class="alert alert-danger"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="row">
@foreach(['name' => 'Product name', 'sku' => 'SKU'] as $field => $label)
<div class="col-md-6 mb-3"><label for="{{ $field }}" class="form-label">{{ $label }}</label><input id="{{ $field }}" name="{{ $field }}" class="form-control" value="{{ old($field, $product->$field ?? '') }}" required maxlength="255"></div>
@endforeach
</div>
<label for="description" class="form-label">Description</label><textarea id="description" name="description" class="form-control mb-3" rows="5" required maxlength="10000">{{ old('description', $product->description ?? '') }}</textarea>
<div class="row">
@foreach(['price' => 'Price (RWF)', 'sale_price' => 'Sale price (RWF)', 'stock' => 'Stock quantity'] as $field => $label)
<div class="col-md-4 mb-3"><label for="{{ $field }}" class="form-label">{{ $label }}</label><input id="{{ $field }}" name="{{ $field }}" type="number" min="0" step="1" class="form-control" value="{{ old($field, $product->$field ?? ($field === 'stock' ? 0 : '')) }}" @required($field !== 'sale_price')></div>
@endforeach
</div>
<label for="category_type" class="form-label">Product group</label><select id="category_type" name="category_type" class="form-select mb-3" required>@foreach(['vehicle-parts' => 'Vehicle parts', 'construction' => 'Construction'] as $key => $label)<option value="{{ $key }}" @selected(old('category_type', $product->category_type ?? '') === $key)>{{ $label }}</option>@endforeach</select>
<label for="category_id" class="form-label">Category</label><select id="category_id" name="category_id" class="form-select mb-3"><option value="">No category</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id', $product->category_id ?? '') == $category->id)>{{ $category->name }}</option>@endforeach</select>
<label for="images" class="form-label">Two product images</label><input id="images" name="images[]" type="file" multiple accept="image/jpeg,image/png,image/gif" class="form-control" @required(!isset($product) || count($product->images ?? []) !== 2)><p class="text-muted">Select exactly two images, up to 2 MB each. New uploads replace the current pair.</p>
@isset($product)<div class="d-flex gap-3 mb-3">@foreach($product->image_urls as $url)<img src="{{ $url }}" alt="{{ $product->name }} photo {{ $loop->iteration }}" width="120" height="100" style="object-fit:contain">@endforeach</div>@endisset
<input type="hidden" name="is_active" value="0"><label class="d-block mb-2"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active ?? true))> Active in store</label>
<input type="hidden" name="is_featured" value="0"><label class="d-block mb-3"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $product->is_featured ?? false))> Featured</label>
<button type="submit" class="btn btn-primary">Save product</button>
