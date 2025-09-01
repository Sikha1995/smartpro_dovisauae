<?php

namespace App\Http\Controllers\Dms;
use App\Http\Controllers\Controller;
use App\Models\Dms\Category;
use App\Models\Dms\CategoryTags;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Permissions;
use Illuminate\Validation\Rule;
use Yajra\DataTables\QueryDataTable;

class CategoryController extends Controller{
 /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */

     public function index(){
        abort_unless(
            authUser()->hasPermission(Permissions::SA_DMS_CATEGORY),
            403
        );
        $categories = Category::active()->get();
        $cat_tags   = CategoryTags::active()->get();
        $type_constants = [COMPANY,INDIVIDUAL];
        return view('dms.categories',compact('categories','cat_tags','type_constants'));
    }
 
    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request){
        abort_unless(
            authUser()->hasPermission(Permissions::SA_DMS_CATEGORY),
            403
        );

        $inputs = $request->validate($this->validationArgs());     

        $category = new Category();
        $category->name = $inputs['name'];
        $category->display_name = $inputs['display_name'];
        $category->type = $inputs['type'];
        $category->tags = !empty($inputs['tags']) ? implode(',', $inputs['tags']) : null;
        $category->save();
               
        return response()->json([
            'message' => "New Category Created Successfully",
            'data' => $category->fresh()
        ], 201);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Dms\Category $category
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Category $category)
    {
        abort_unless(authUser()->hasPermission(Permissions::SA_DMS_CATEGORY), 403);

        $inputs = $request->validate($this->validationArgs($category->id));

        if (!$category->is_used) {
            $category->name = $inputs['name'];
        }
        $category->display_name = $inputs['display_name'];
        $category->type = $inputs['type'];
        $category->tags = !empty($inputs['tags']) ? implode(',', $inputs['tags']) : null;
        $category->save();

        return response()->json(['message' => "Category Updated Successfully"]);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Dms\Category $category
     * @return \Illuminate\Http\Response
     */
    public function destroy(Category $category)
    {
        abort_unless(authUser()->hasPermission(Permissions::SA_DMS_CATEGORY), 403);

        abort_if($category->is_used, 422, "This relationship type is already in use");
        if ($category->services()->exists()) {
        abort(422, "This category is already used in a service and cannot be deleted.");
        }
        $category->delete();
        return response()->json(['message' => 'Category Deleted Successfully']);
    }

     /**
     * Returns the validation rules for adding and editing
     *
     * @param string $ignoreId The id to ignore when checking for uniqueness
     * @return array
     */
    public function validationArgs($ignoreId = null) {
        return [
            'name' => ["bail", "required", "regex:/^[\pL\pM\pN_\- ]+$/u", Rule::unique('0_category', 'name')->ignore($ignoreId)],
            'display_name' => 'nullable|string',
            'tags'          => 'nullable|array|exists:0_dms_category_tags,id', 
            'type'         => 'required|string',
            [
                'name.regex' => 'The name must only contains alphabets, numbers, dashes, underscore or spaces'
            ]
        ];
    }

    /**
     * Returns the dataTable api for this resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function dataTable()
    {
        abort_unless(authUser()->hasPermission(Permissions::SA_DMS_CATEGORY), 403);

        $builder = DB::table('0_category AS cat')
        ->selectRaw("cat.name AS name, cat.id AS id, cat.display_name, cat.type, cat.tags")
       ->where('inactive',0);

        $dataTable = (new QueryDataTable(DB::query()->fromSub($builder, 't')));           
        return $dataTable->toJson();
    }

}    