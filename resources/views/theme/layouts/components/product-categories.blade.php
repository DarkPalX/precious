@php
    $allCategories = \Illuminate\Support\Facades\Cache::remember('frontend.product_categories.tree', now()->addHours(6), function () {
        return \App\Models\Ecommerce\ProductCategory::where('status', 'PUBLISHED')
            ->orderBy('menu_order_no', 'asc')
            ->get();
    });
    $categoriesByParent = $allCategories->groupBy('parent_id');
    $parentCategories = $categoriesByParent->get(0, collect());
@endphp

<h3>Category</h3>
<div class="side-menu">
	<ul class="mb-0 pb-0">
		@foreach($parentCategories as $parentCategory)
			<li><a href="{{ route(in_array(strtolower($page_type), ['ebook', 'e-book']) ? 'product.front.ebook-list' : 'product.front.list', $parentCategory->slug) }}"><div>{{$parentCategory->name}}</div></a>
				@if($categoriesByParent->has($parentCategory->id))
					@include('theme.layouts.components.product-categories-item', ['subcategories' => $categoriesByParent->get($parentCategory->id), 'categoriesByParent' => $categoriesByParent])
                @endif
			</li>
		@endforeach
	</ul>
</div>
