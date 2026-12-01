

<ul>
	@foreach($subcategories as $subcategory)
		<li><a href="{{ route('product.front.list', $subcategory->slug) }}"><div>{{$subcategory->name}}</div></a>
		@if($categoriesByParent->has($subcategory->id))
			@include('theme.layouts.components.product-categories-item', ['subcategories' => $categoriesByParent->get($subcategory->id), 'categoriesByParent' => $categoriesByParent])
		@endif
		</li>
	@endforeach
</ul>
