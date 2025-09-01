<?php

namespace App\Http\Controllers\System;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\ValidationPattern;
use App\Permissions;
use App\Rules\ValidRegex;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Yajra\DataTables\QueryDataTable;

class ValidationPatternController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index() {
        abort_unless(authUser()->hasPermission(Permissions::SA_MNGVALIDATIONPATTERNS), 403);
        
        return view('system.validationPatterns');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        abort_unless(authUser()->hasPermission(Permissions::SA_MNGVALIDATIONPATTERNS), 403);

        $inputs = $request->validate(...$this->validationArgs());

        $validationPattern = new ValidationPattern();
        $validationPattern->pattern = $inputs['pattern'];
        $validationPattern->description = $inputs['description'];
        $validationPattern->tag = $inputs['tag'];
        $validationPattern->save();

        return response()->json([
            'message' => "Validation Pattern Created Successfully",
            'data' => $validationPattern->fresh()
        ], 201);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\System\ValidationPattern $validationPattern
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, ValidationPattern $validationPattern)
    {
        abort_unless(authUser()->hasPermission(Permissions::SA_MNGVALIDATIONPATTERNS), 403);

        $inputs = $request->validate(...$this->validationArgs($validationPattern->id));

        $validationPattern->pattern = $inputs['pattern'];
        $validationPattern->description = $inputs['description'];
        $validationPattern->tag = $inputs['tag'];
        $validationPattern->save();
        
        return response()->json(['message' => "Validation Pattern Updated Successfully"]);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\System\ValidationPattern $validationPattern
     * @return \Illuminate\Http\Response
     */
    public function destroy(ValidationPattern $validationPattern)
    {
        abort_unless(authUser()->hasPermission(Permissions::SA_MNGVALIDATIONPATTERNS), 403);

        abort_if($validationPattern->is_used, 422, "This validation pattern is already in use");

        $validationPattern->delete();

        return response()->json(['message' => 'Validation Pattern Deleted Successfully']);
    }

    /**
     * Returns the dataTable api for this resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function dataTable()
    {
        abort_unless(authUser()->hasPermission(Permissions::SA_MNGVALIDATIONPATTERNS), 403);

        $builder = DB::table('0_validation_patterns as pattern')
            ->select(
                "pattern.*",
                DB::raw(ValidationPattern::isUsedQuery('pattern.id')." as is_used")
            );

        $dataTable = new QueryDataTable(DB::query()->fromSub($builder, 't'));
        
        return $dataTable->toJson();
    }

    /**
     * Returns the validation rules for adding and editing
     *
     * @param string $ignoreId The id to ignore when checking for uniqueness
     * @return array
     */
    public function validationArgs($ignoreId = null) {
        return [
            [
                'pattern' => ["bail", "required", "string", new ValidRegex],
                'description' => ["required", "string", "regex:/^[\pL\pM\pN_\- ,\.]+$/u"],
                'tag' => ["required", "regex:/^[\pL\pM\pN_\- ]+$/u", "max:50", Rule::unique('0_validation_patterns', 'tag')->ignore($ignoreId)]
            ],
            [
                'description.regex' => 'The description must only contain alphabets, numbers, dashes, underscores, comma, full stop or spaces',
                'tag.regex' => 'The description must only contain alphabets, numbers, dashes, underscores, or spaces',
            ]
        ];
    }
}