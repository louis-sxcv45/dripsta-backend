<?php

namespace App\Http\Controllers\API;

use App\Helpers\ResponseFormatter;
use Illuminate\Http\Request;
use App\Models\ProductCategory;
use App\Http\Controllers\Controller;

class ProductCategoryController extends Controller
{
    public function all(Request $request) {
        $id = $request->input('id');
        $name =$request->input('name');
        $limit = $request->input('limit');
        $show_product = $request->input('show_product');

        if($id) {
            $category = ProductCategory::with([
                'products'
            ])->find($id);

            if($category) {
                return ResponseFormatter::success(
                    $category,
                    'Category Data Successfully Retrieved'
                );
            } else {
                return ResponseFormatter::error(
                    null,
                    'Category Data Not Found',
                    404
                );
            }
        }

        $category = ProductCategory::query();

        if($name) {
            $category->where('name', 'like', '%' . $name . '%');
        }

        if($show_product) {
            $category->with('products');
        }

        $data = $category -> paginate($limit);

        if ($data->isEmpty()) {
            return ResponseFormatter::error([
                'data' => [],
                'message' => 'Categories Data Not Found'
            ], 404);
        }

        return ResponseFormatter::success(
            $data,
            'Category List Successfully Retrieved'
        );
    }
}
