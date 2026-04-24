<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductIndexRequest;
use App\Models\Product;
use OpenApi\Attributes as OA;

class ProductController extends Controller
{
    #[OA\Get(
        path: '/api/products',
        operationId: 'products.index',
        description: 'Поиск по товарам с фильтрами.',
        summary: 'Полчить товары',
        tags: ['Products'],
        parameters: [
            new OA\Parameter(
                name: 'q',
                description: 'поиск по подстроке в name.',
                in: 'query',
                schema: new OA\Schema(type: 'string', example: 'iphone'),
            ),
            new OA\Parameter(
                name: 'price_from',
                description: 'price от',
                in: 'query',
                schema: new OA\Schema(type: 'number', format: 'float', minimum: 0, example: 100),
            ),
            new OA\Parameter(
                name: 'price_to',
                description: 'price до',
                in: 'query',
                schema: new OA\Schema(type: 'number', format: 'float', minimum: 0, example: 1000),
            ),
            new OA\Parameter(
                name: 'category_id',
                description: 'Product category id.',
                in: 'query',
                schema: new OA\Schema(type: 'integer', example: 1),
            ),
            new OA\Parameter(
                name: 'in_stock',
                description: 'В наличии (bool)',
                in: 'query',
                schema: new OA\Schema(type: 'string', enum: ['true', 'false', '1', '0'], example: 'true'),
            ),
            new OA\Parameter(
                name: 'rating_from',
                description: 'rating from 0 to 5.',
                in: 'query',
                schema: new OA\Schema(type: 'number', format: 'float', minimum: 0, maximum: 5, example: 4.5),
            ),
            new OA\Parameter(
                name: 'sort',
                description: 'Сортировка товаров',
                in: 'query',
                schema: new OA\Schema(type: 'string', enum: ['price_asc', 'price_desc', 'rating_desc', 'newest'], default: 'newest'),
            ),
            new OA\Parameter(
                name: 'per_page',
                description: '',
                in: 'query',
                schema: new OA\Schema(type: 'integer', default: 15, maximum: 100, minimum: 1),
            ),
            new OA\Parameter(
                name: 'page',
                description: '',
                in: 'query',
                schema: new OA\Schema(type: 'integer', default: 1, minimum: 1),
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Paginated product list.',
                content: new OA\JsonContent(ref: '#/components/schemas/ProductPagination'),
            ),
            new OA\Response(
                response: 422,
                description: 'Validation error.',
                content: new OA\JsonContent(ref: '#/components/schemas/ValidationError'),
            ),
        ],
    )]
    public function index(ProductIndexRequest $request)
    {
        $validated = $request->validated();

        $products = Product::query()
            ->when($request->filled('q'), fn ($query) =>
                $query->where('name', 'like', '%' . addcslashes($request->input('q'), '%_\\') . '%')
            )
            ->when($request->filled('price_from'), fn ($query) =>
                $query->where('price', '>=', $request->input('price_from'))
            )
            ->when($request->filled('price_to'), fn ($query) =>
                $query->where('price', '<=', $request->input('price_to'))
            )
            ->when($request->filled('category_id'), fn ($query) =>
                $query->where('category_id', $request->input('category_id'))
            )
            ->when($request->has('in_stock') && $request->input('in_stock') !== null, fn ($query) =>
                $query->where('in_stock', filter_var($request->input('in_stock'), FILTER_VALIDATE_BOOLEAN))
            )
            ->when($request->filled('rating_from'), fn ($query) =>
                $query->where('rating', '>=', $request->input('rating_from'))
            );

        match ($validated['sort'] ?? 'newest') {
            'price_asc' => $products->orderBy('price')->orderBy('id'),
            'price_desc' => $products->orderByDesc('price')->orderByDesc('id'),
            'rating_desc' => $products->orderByDesc('rating')->orderByDesc('id'),
            default => $products->latest()->orderByDesc('id'),
        };

        return $products
            ->paginate((int) ($validated['per_page'] ?? 15))
            ->withQueryString();
    }
}
