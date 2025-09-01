<?php
namespace App\Http\Controllers\DMSMobileApp;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Dms\CustomerRelationships;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use App\Permissions;
use Exception;
use App\Models\Dms\CustomerRelationshipType;
use App\Models\Dms\Documents;
use App\Models\Entity;
use App\Models\System\User;
use Illuminate\Support\Facades\Hash;

class LoginController extends Controller
{

    public function login(Request $request){

        try
        {
            $validator = Validator::make($request->all(), [
                'password' => 'required',
                'user_id' => 'required',
            ]);

            if ($validator->fails()) {
                return response(['errors' => $validator->errors()->all()], 422);
            }
            $credentials = $request->only(['user_id', 'password']);

            if(!Auth::attempt($credentials)) {
                return response(['errors' => ['Invalid UserId or Password!']], 422);
            } else {
                $user = Auth::user();
                if($user->type == Entity::RELATIONSHIP || $user->type == Entity::SALESMAN){
                    $relation_ship = CustomerRelationships::select('type','name')->where('id',$user->entity_id,)->first();
                    if($user->inactive ==1)
                    return response(['errors' => ['Cant Login. User is Inactive!']], 422);
                    $filteredUserData = [
                        'id' => $user->entity_id,
                        'smart_pro_user_id' => $user->id,
                        'user_id' => $user->user_id,
                        'real_name' => $user->real_name?$user->real_name:'Super Admin',
                        'role_id' => $user->role_id,
                        'access_type' => $relation_ship['type']??'',
                        'user_type'    => $user->type,
                        'access_type_name' => $relation_ship['name']??'',
                        'enable_price' => $user->enable_smartpro_price,
                    ];
                    $accessToken = $user->createToken('AuthToken')->accessToken;
                    $user['token'] = $accessToken;
                    $user->update(['token' => $accessToken]);
                    $response =  array('success' => true, 'data' => $filteredUserData,'token' => $accessToken,'messgae' => "Login success");
                    return response()->json($response, 200);
                }else{
                    return response(['errors' => ['Invalid User']], 422);
                }
                

            }
        }catch(Exception $e) {
            return response()->json(['error' => 'An error occurred while fetching data.'], 500);
        }

    }

    public function sidebarMenus(){
        try{
            $user = Auth::user();
            if(!$user->hasPermission(Permissions::SA_MANAGE_CUSTOMER_RELATIONSHIP_TYPES))
            return response()->json(['errors' =>'No permission for Menus'], 403);
            $relationshipTypes = CustomerRelationshipType::all()->keyBy('id');
            $relationshipArray = $relationshipTypes->toArray(); 
            
            foreach($relationshipArray as $key=> $arr){
                $relationshipArray[$key]['form_field_type'] = RELATION_TYPE; //this pass for handling front end functionality
                $field_attributes = $this->customizeInputType(json_decode($arr['field_attributes']));
                $parents = $this->getParentHierarchy($arr, $relationshipTypes);
                $field_attr = [];
                foreach ($parents as $entity) {
                    $filed_attributes_chd = [
                        "field_name" => $entity->name,
                        "type" => RELATION_TYPE,
                        "placeholder" => $entity->name,
                        "order" => 0, //for relationship menu set order always zero
                        "keyword" => "rel_{$entity->id}",
                        "show_in_table" => "1",
                        "type_label" => "select",
                        "parent_id" => "rel_{$entity->parent}"
                    ];
                    $field_attr[] = $filed_attributes_chd;
                }
                $field_attributes = json_encode($field_attributes);
                $relationshipArray[$key]['field_attributes'] = array_merge($field_attr,json_decode($field_attributes,true));

            }

            $currentRel = null;
            if (authUser()->type == Entity::RELATIONSHIP) {
                $currentRel = authUser()->entity_id;
            }

            $tree = $this->buildTree(
                $relationshipArray,
                0,
                CustomerRelationships::whereId($currentRel)->value('type'),
                []
            );
            //Define permissions
            $permissions = [
                'addService'     => Permissions::SA_DMS_SERVICE_CREATE,
                'addRequest'     => Permissions::SA_PLACE_UPDATE_CANCEL_REQUESTS,
                'addDocuments'   => Permissions::SA_ADD_UPDATE_DELETE_DOCUMENTS,
                'listService'    => Permissions::SA_DMS_MANAGE_SERVICE,
                'listRequest'    => Permissions::SA_DMS_LIST_REQUEST,
                'listDocuments'  => Permissions::SA_DMS_DOCUMENTS,
                'jobOrderDetails'    => Permissions::SA_JOB_ORDER_DETAILS_ON_SMARTPRO,
                'applicationStatusCheck' => Permissions::SA_MANAGE_SMARTPRO_GOVT_APPLICATION_STATUS_CHECK,
                'reports'    => Permissions::SA_REPORTS_ON_SMARTPRO,
                'settings'  => Permissions::SA_SETTINGS_ON_SMARTPRO,
                'estimatedTimeHeader'    => Permissions::SA_ESTIMATED_SERVICE_TIME,
                'estimatedTimeItem'    => Permissions::SA_ESTIMATED_ITEM_TIME
            ];
            
            $userPermissions = [];
                foreach ($permissions as $key => $perm) {
                    $userPermissions[$key] = $user->hasPermission($perm) ? 1 : 0;
            }
            $static_array1 = [
                [
                    'name' => 'Dashboard',
                    'to' => '/dashboard',
                    'icon' => 'LuLayoutDashboard',
                    'permissions' => [
                        'menu' => 1
                    ],
                    'is_show_mobile' => true
                ]
            ];
            $static_array2 = [
                ['name'=>'Documents','to'=>'/documents','icon'=>'LuLayoutDashboard',
                'permissions' => [
                        'menu' => $userPermissions['listDocuments'],
                        'add'  => $userPermissions['addDocuments'],
                    ],
                    'is_show_mobile' => $this->mobileFlag([
                        'menu' => $userPermissions['listDocuments']
                    ])
                ]
            ];
            $static_array3 = [
                ['name'=>'Services','to'=>'/services','icon'=>'LuLayoutDashboard',
                  'permissions' => [
                        'menu' => $userPermissions['listService'],
                        'add'  => $userPermissions['addService'],
                        'estimated_time_header' => $userPermissions['estimatedTimeHeader'],
                        'estimated_time_item'  => $userPermissions['estimatedTimeItem'],
                  ],
                  'is_show_mobile' => $this->mobileFlag([
                        'menu' => $userPermissions['listService']
                    ])
                ]
            ];
            $static_array4 = [
                ['name'=>'Request','to'=>'/request','icon'=>'LuLayoutDashboard',
                  'permissions' => [
                        'menu' => $userPermissions['listRequest'],
                        'add'  => $userPermissions['addRequest'],
                  ],
                   'is_show_mobile' => $this->mobileFlag([
                        'menu' => $userPermissions['listRequest']
                    ])
                ]
            ];
            $static_array5 = [
                ['name'=>'Job Order Details','to'=>'/job-order-line-item','icon'=>'LuLayoutDashboard',
                  'permissions' => [
                        'menu' => $userPermissions['jobOrderDetails']
                  ],
                  'is_show_mobile' => false
                ]
            ];
            $static_array6 = [
                ['name'=>'Reports','to'=>'/reports','icon'=>'LuLayoutDashboard',
                  'permissions' => [
                        'menu' => $userPermissions['reports']
                  ],
                  'is_show_mobile' => false
                ]
            ];
            $static_array7 = [
                ['name'=>'Service Inquiry','to'=>'/list-applications','icon'=>'LuLayoutDashboard',
                  'permissions' => [
                        'menu' => $userPermissions['applicationStatusCheck']
                  ],
                  'is_show_mobile' => false
                ]
            ];
            $static_array8 = [
                ['name'=>'Settings','to'=>'/settings','icon'=>'IoSettingsSharp',
                  'permissions' => [
                        'menu' => $userPermissions['settings']
                  ],
                  'is_show_mobile' => false
                ]
            ];

            $sidebar_menus = array_merge($static_array1,$tree,$static_array2,$static_array3,$static_array4,$static_array5,$static_array6,$static_array7,$static_array8);
            return response()->json(['data'=>$sidebar_menus,'success' => true], 200);
        }catch(Exception $e){
            return response()->json(['error' => 'An error occurred while fetching data.'], 500);
        }

    }

    function mobileFlag($permissions) {
        return isset($permissions['menu']) && $permissions['menu'] === 1;
    }

    //Hierarchi function customer relation types
    function getParentHierarchy($rType, $rTypes)
    {
        $parents = [];

        $parent = (object)$rType;
        while (
            $parent = $parent->parent ? $rTypes->get($parent->parent) : null
            && !in_array($parent->id, array_column($parents, 'id'))
        ) {
            $parents[] = $parent;
        }

        return array_reverse($parents);
    }

    public function expiryDocuments(){
        try{
            $user = Auth::user();
            if(!$user->hasPermission(Permissions::SA_DMS_DOC_EXPIRY_REPORT_DASHBOARD))
            return response()->json(['errors' =>'No permission for Menus'], 403);
            $expiry_docs_builder = Documents::getExpiredDocuments();
            $docs_expired_count   = $expiry_docs_builder->count();
            $listAllrelations     = CustomerRelationshipType::getAllRelationshipTypes()->toArray();
            $listAllrelations     = array_values($listAllrelations);
            $response =  array('success' => true, 'data' => $listAllrelations,'doc_expiry_count'=>$docs_expired_count);
            return response()->json($response, 200);
        }catch(Exception $e){
            return response()->json(['error' => 'An error occurred while fetching data.'], 500);
        }
    }

    private function buildTree(
        $elements,
        $parentId = 0,
        $currentRelType = null,
        $authorizedRelTypes = []
    )
    {
        if (!in_array($currentRelType, $authorizedRelTypes)) {
            $authorizedRelTypes[] = $currentRelType;
        }

        $branch = [];
        foreach ($elements as $element) {
            $element['icon'] = 'PiBuildingOffice';

            if ($element['parent'] == $parentId ) {
                if (
                    $currentRelType
                    && authUser()->hasPermission(Permissions::SA_DMS_MANAGE_DEP)
                    && in_array($element['parent'], $authorizedRelTypes)
                ) {
                    $authorizedRelTypes[] = $element['id'];
                }

                $hasAccess = intval(
                    authUser()->hasPermission(Permissions::SA_DMS_MANAGE_ALL)
                    || (
                        authUser()->hasAnyPermission(
                            Permissions::SA_DMS_MANAGE_DEP,
                            Permissions::SA_DMS_MANAGE_OWN
                        )
                        && in_array($element['id'], $authorizedRelTypes)
                    )
                );

                $element['permissions'] = [
                    'menu' => $hasAccess,
                    'add' => $hasAccess,
                    'view' => $hasAccess
                ];
                $element['is_show_mobile'] =  $hasAccess === 1;
                if ($children = $this->buildTree($elements, $element['id'], $currentRelType, $authorizedRelTypes)) {
                    $element['children'] = $children;
                }

                $branch[] = $element;
            }
        }

        return $branch;
    }

    public function customizeInputType($data){

        foreach($data as  $row){
            switch($row->type){
                case  CHECKBOX:
                    $row->type_label =  'checkbox';
                    break;
                case DATE:
                    $row->type_label = 'date';
                    break;
                case EMAIL:
                    $row->type_label = 'email';
                    break;
                case PROFILE_IMAGE:
                    $row->type_label = 'profile_image';
                break;
                case NUMBER:
                    $row->type_label = 'number';
                break;
                case PASSWORD:
                    $row->type_label = 'password';
                break;
                case MOBILE:
                case TEXT:
                    $row->type_label = 'text';
                break;
                default:
                $pattern = '/^(\d+)-(\d+)$/';
                if(preg_match($pattern, $row->type,$matches)){
                $row->type = $matches[2];
                $row->type_label = 'select';
                }
                break;

            }

        }
        return $data;
    }

    public function changePassword(Request $request){
        try{
            $validator = Validator::make($request->all(), [
                'user_id' => 'required|exists:0_users,id',
                'old_password' => 'required',
                'new_password' => 'required',
                'confirm_password' => 'required|same:new_password',
            ]);
            if ($validator->fails()) {
                return response(['errors' => $validator->errors()->all()], 422);
            }
            
            $user = User::where('id', $request->user_id)->first();

            if (!$user) {
                return response(['error' => 'User not found.'], 403);
            }

            // Check if old password matches
            if (!Hash::check($request->old_password, $user->password)) {
                return response(['error' => 'Old password does not match.'], 422);
            }

            User::where('id', $request->user_id)->update([
                'password' => Hash::make($request->new_password)
            ]);

            $user->tokens()->delete();
            
            return response(['message' => 'Password changed successfully.'], 200);
        }catch(Exception $e){
            return response()->json(['error' => 'An error occurred while fetching data.'], 500);
        }
    }

   public function logout(Request $request)
    {
        $user = Auth::user();
        if ($user) {
            $request->user()->token()->revoke(); // revoke current access token
        }
        return response()->json(['message' => 'Successfully logged out.'], 200);
    }



}