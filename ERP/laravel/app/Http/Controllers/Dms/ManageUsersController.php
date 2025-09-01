<?php

namespace App\Http\Controllers\Dms;
use App\Http\Controllers\Controller;
use App\Http\Controllers\System\UsersController;
use App\Models\Dms\CustomerRelationships;
use App\Models\System\User;
use App\Models\System\AccessRole;
use App\Models\Dms\CustomerRelationshipType;
use App\Models\Dms\Requests;
use App\Models\Dms\Services;
use App\Models\Entity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Permissions;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\QueryDataTable;

class ManageUsersController extends Controller{

      /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(){
        abort_unless(
            authUser()->hasPermission(Permissions::SA_DMS_MANAGE_USERS),
            403
        );
        $dmsUsers = User::active()->get();
        $relationTypes = CustomerRelationshipType::relationshipTypes();
        $accessRoles   = AccessRole::where('inactive',0)->get();        
        return view('dms.users',compact('dmsUsers','relationTypes','accessRoles'));
    }


    public function store(Request $request){
        abort_unless(
            authUser()->hasPermission(Permissions::SA_DMS_MANAGE_USERS),
            403
        );
        $inputs = $this->validationArgs($request->all(),'store');

        $users = new User();
        $users->user_id  = $inputs['user_id'];
        $users->type     = Entity::RELATIONSHIP; //Pass it as hidden
        $users->password = app('hash')->make($inputs['password']);
        $users->entity_id = isset($inputs['relation_id'])?$inputs['relation_id']:$request['relation_id'];
        $entity_name        = CustomerRelationships::where('id',$users->entity_id)->first();
        $users->real_name   = $entity_name['name']??$users->user_id;
        $users->role_id     = $inputs['role_id'];
        $users->enable_smartpro_price     = $inputs['enable_price'];
        $users->save();
        return response()->json([
            'message' => "New User Created Successfully",
            'data' => $users->fresh()
        ], 201);
    }

         /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \use App\Models\System\User;
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, User $user){
        
        abort_unless(
            authUser()->hasPermission(Permissions::SA_DMS_MANAGE_USERS),
            403
        );
        $inputs = $this->validationArgs($request->all(),'update');
        $user->user_id  = $inputs['user_id'];
        if (!empty($inputs['password'])) {
            $user->password = app('hash')->make($inputs['password']);
        }
        $user->role_id     = $inputs['role_id'];
        $user->enable_smartpro_price     = $inputs['enable_price'];
        $user->save();
        return response()->json([
            'message' => "User Updated Successfully",
            'data' => $user->fresh()
        ], 201);
    }

        /**
     * Returns the validation rules for adding and editing
     *
     * @param string $ignoreId The id to ignore when checking for uniqueness
     * @return array
     */
    public function validationArgs($inputs = [],$method) {       
        
        if($method == 'store'){
            $rules = 
            [
                'userRelationshipType' => "nullable|integer",
                'user_id'              =>  "required|string|unique:0_users,user_id",
                'password' =>  'required|string|min:4',
                'role_id' =>   'required|integer',
                'enable_price' => 'required|boolean'
            ];
        }else{
            $rules = 
            [
                'user_id'  =>  "required|string",
                'password' =>  'nullable|string|min:4',
                'role_id' =>   'required|integer',
                'enable_price' => 'required|boolean'
            ];
        }    
      
        $validator=  Validator::make($inputs, $rules);    
        $validator->after(function ($validator) use ($inputs) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
    
            $parentExists = CustomerRelationshipType::where('parent', '!=', 0)->where('id',$inputs['userRelationshipType'])->exists();
            if ($parentExists && empty($inputs['relation_id'])) {
                $validator->errors()->add('relation_id', 'This field is required');
            }
        });

        return $validator->validate();
        
    }
    
        /**
     * Returns the dataTable api for this resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function dataTable()
    {
        abort_unless(authUser()->hasPermission(Permissions::SA_DMS_MANAGE_USERS), 403);

        $builder = DB::table('0_users as usr')->select('usr.user_id','usr.real_name','sr.role','usr.id','usr.role_id','usr.entity_id','ct.full_name','usr.enable_smartpro_price','usr.inactive')
                    ->leftJoin('0_security_roles as sr','sr.id','usr.role_id')
                    ->leftJoin('0_customer_relationships as cr','cr.id','usr.entity_id')
                    ->leftJoin('0_customer_relationship_types as ct','ct.id','cr.type')
                    ->where('usr.type',Entity::RELATIONSHIP);
                            
        $dataTable = (new QueryDataTable(DB::query()->fromSub($builder, 't')));
        
        
        // Return the data as JSON
        return $dataTable->toJson();

        

    }

    public function listUsers(Request $request)
    {
        $authEntityId = auth()->user()->entity_id;
        $query = $this->buildUserQuery();
        
        if ($request->has('relation_type')) {
            $query->where('ct.id', $request->relation_type);
        }

        if ($request->has('status')) {  
            $query->where('usr.inactive', $request->status);
        }
        if (!is_null($authEntityId)) {
            $childEntityIds = DB::table('0_customer_relationships')
                ->where('relation_id', $authEntityId)
                ->pluck('id');

            if ($childEntityIds->isEmpty()) {
                return response()->json([
                    'message' => 'No related users found',
                    'data' => []
                ]);
            }
            $query->whereIn('usr.entity_id', $childEntityIds);
        }
        if ($request->has('relation_id')) {
            $query->where('usr.entity_id', $request->relation_id);
        }
        return response()->json([
            'data' => $query->paginate()
        ]);
    }

    private function buildUserQuery()
    {
        return DB::table('0_users as usr')
            ->select(
                'usr.user_id',
                'usr.real_name',
                'sr.role',
                'usr.id',
                'usr.role_id',
                'usr.entity_id',
                'ct.full_name as relationship_type',
                'usr.enable_smartpro_price',
                'usr.inactive',
                'cr.name as entity_name',
                'ct.name as relation_type_name',
                'ct.id as relation_type'

            )
            ->leftJoin('0_security_roles as sr', 'sr.id', 'usr.role_id')
            ->leftJoin('0_customer_relationships as cr', 'cr.id', 'usr.entity_id')
            ->leftJoin('0_customer_relationship_types as ct', 'ct.id', 'cr.type')
            ->where('usr.type', Entity::RELATIONSHIP);
    }

    public function getAccessRoles(){
        $accessRoles = AccessRole::where('inactive',0)->paginate();
        return response()->json([
            'data' => $accessRoles
        ]);
    }
    
    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\System\User $user
     * @return \Illuminate\Http\Response
     */
    public function destroy(User $user)
    {
        abort_unless(authUser()->hasPermission(Permissions::SA_DMS_MANAGE_USERS), 403);
        
        $relationExist = CustomerRelationships::where('created_by', $user->id)->exists();
        $serviceExist = Services::where('created_by', $user->id)->exists();
        $requestExist = Requests::where('created_by', $user->id)->exists();

        if ($relationExist || $serviceExist || $requestExist) {
            return response()->json([
                'status' => 'has_dependencies',
                'message' => 'This user has created relations, requests, or services and cannot be deleted.',
            ], 200);
        }

        $user->delete();

        return response()->json(['status' => 'success', 'message' => 'User Deleted Successfully']);
    }

    public function toggleStatus(Request $request){
        $request->validate([
            'id' => 'required|integer|exists:0_users,id',
            'inactive' => 'required|boolean',
        ]);
        $user = User::findOrFail($request->id);
        $user->inactive = $request->inactive;
        $user->save();
    
        return response()->json(['status' => 'success','message' => 'User status updated successfully'],200);
    }
}