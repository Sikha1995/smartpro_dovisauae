<?php

use App\Http\Controllers\Dms\CheckApplicationStatusController;
use App\Http\Controllers\Dms\ManageDocumentsController;
use App\Http\Controllers\CustomWorkStatusController;
use App\Http\Controllers\Dms\CustomerCommissionRequestController;
use App\Http\Controllers\Dms\ManageUsersController;
use App\Http\Controllers\JobOrderCommentsController;
use App\Http\Controllers\Sales\AutofetchController;
use App\Http\Controllers\Sales\DmsRequestsController;
use App\Http\Controllers\System\AmcController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\DMSMobileApp\LoginController;
use App\Http\Controllers\DMSMobileApp\RelationshipsController;
use App\Http\Controllers\DMSMobileApp\DocumentsController;
use App\Http\Controllers\DMSMobileApp\ExportController;
use App\Http\Controllers\DMSMobileApp\ServicesController;
use App\Http\Controllers\DMSMobileApp\RequestController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FileController;
use App\Http\Controllers\DMSMobileApp\DocumentTypesController;
use App\Http\Controllers\Sales\CustomersController;
use App\Http\Controllers\Sales\SalesOrderDetailsController;
use App\Http\Controllers\NotificationController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

// Protected routes
Route::group(['middleware' => ['auth']], function() {
    Route::get('/user', [UserController::class, 'authenticatedUser']);
});

Route::group(['middleware' => ['auth:api']], function() {
    Route::get('/sidebar-menus', [LoginController::class, 'sidebarMenus']);
    Route::get('/expiry-documents', [LoginController::class, 'expiryDocuments']);
    Route::post('/change-password', [LoginController::class, 'changePassword']);
    Route::get('/app-logout', [LoginController::class, 'logout']);
    Route::post('/add-relationships', [RelationshipsController::class, 'addRelationships']);
    Route::get('/list-relationships', [RelationshipsController::class, 'listRelationships']);
    Route::get('/document-types', [DocumentsController::class, 'getDocumentTypes']);
    Route::post('/autoCompleteData', [RelationshipsController::class, 'autoCompleteData']);
    Route::get('/list-documents', [DocumentsController::class, 'listDocuments']);
    Route::post('/update-relationship', [RelationshipsController::class, 'updateRelationship']);
    Route::get('/view-relationship', [RelationshipsController::class, 'viewRelationship']);
    Route::get('/list-categories', [ServicesController::class, 'listCategories']);
    Route::post('/upload-documents', [DocumentsController::class, 'uploadDocuments']);
    Route::get('/view/{name}/{file}', [FileController::class, 'view'])->name('api.file.view')->where('file', '(.*)');
    Route::post('/update-document', [DocumentsController::class, 'updateDocument']);
    Route::get('/list-itemcodes', [ServicesController::class, 'listItemcodes']);
    Route::post('/add-service', [ServicesController::class, 'addService']);
    Route::get('/list-services', [ServicesController::class, 'listServices']);
    Route::post('/update-service', [ServicesController::class, 'updateService']);
    Route::get('/delete-service', [ServicesController::class, 'deleteService']);
    Route::get('/view-service', [ServicesController::class, 'viewService']);
    Route::post('/place-request', [RequestController::class, 'placeRequest']);
    Route::get('/list-requests', [RequestController::class, 'listRequests']);
    Route::get('/changeStatus', [RelationshipsController::class, 'changeStatus']);
    Route::get('/delete-relationship', [RelationshipsController::class, 'deleteRelationship']);
    Route::get('/delete-document', [DocumentsController::class, 'deleteDocument']);
    Route::get('/list-relationshiptypes', [RelationshipsController::class, 'listRelationTypes']);
    Route::get('/get-relationship-types', [RelationshipsController::class, 'listDmsRelationTypes']);
    Route::get('/view-request', [RequestController::class, 'viewRequest']);
    Route::get('/list-category-tags', [ServicesController::class, 'listCategoryTags']);
    Route::get('/list-category-types', [ServicesController::class, 'listCategoryTypes']);
    Route::get('/view-request-status', [RequestController::class, 'getSmartProReqStatus']);
    Route::get('/view-request-files', [DmsRequestsController::class, 'getDocuments']);
    Route::post('/save-comment', [JobOrderCommentsController::class, 'store']);
    Route::get('/list-comment', [JobOrderCommentsController::class, 'index']);
    Route::post('/cancel-request', [RequestController::class, 'cancelRequest']);
    Route::get('/request-items-list', [RequestController::class, 'listRequestItems']);
    Route::get('/get-documents-count', [DocumentsController::class, 'getDocumentsCount']);
    Route::get('/get-documents', [DocumentsController::class, 'getDocuments']);
    Route::get('/get-requests-count', [RequestController::class, 'getRequestCount']);
    Route::get('/get-users-count', [RequestController::class, 'getUsersCount']); 
    Route::get('/export-users', [ExportController::class, 'exportRelationshipsCsv']);
    Route::get('/export-documents', [ExportController::class, 'exportDocumentsCsv']);
    Route::post('/document-types/add', [DocumentTypesController::class, 'addDocumentType']);
    Route::get('/document-types/{id}/view', [DocumentTypesController::class, 'viewDocumentType']);
    Route::post('/document-types/{id}/update', [DocumentTypesController::class, 'updateDocumentType']);
    Route::delete('/document-types/{id}/delete', [DocumentTypesController::class, 'deleteDocumentType']);
    Route::get('/list-users', [ManageUsersController::class, 'listUsers']);
    Route::post('/add-user', [ManageUsersController::class, 'store']);
    Route::post('/update-user/{user}', [ManageUsersController::class, 'update']);
    Route::delete('/delete-user/{user}', [ManageUsersController::class, 'destroy']);
    Route::get('/get-access-roles', [ManageUsersController::class, 'getAccessRoles']);
    Route::post('/update-user-status', [ManageUsersController::class, 'toggleStatus']);
    Route::get('/user-related-comments', [JobOrderCommentsController::class, 'getUserRelatedComments']);
    Route::get('/latest-documents', [DocumentsController::class, 'latestDocument']);
    Route::get('/check-application', [CheckApplicationStatusController::class, 'checkStatus']);
    Route::group(['prefix' => 'joborder/details'], function() {
        Route::get('/salesreport', [SalesOrderDetailsController::class, 'salesReport']);
        Route::post('/view-document', [DmsRequestsController::class, 'viewDocuments']);
        Route::post('/updatestatus', [DmsRequestsController::class, 'updateStatus']);
        Route::post('/uploaddocuments', [SalesOrderDetailsController::class, 'uploadDocuments']);
        Route::get('/getuploaddocuments', [SalesOrderDetailsController::class, 'getUploadedFiles']);
        Route::delete('/deletedocuments/{id}', [DmsRequestsController::class, 'deleteAttachment']);
        Route::get('/get-custom-work-status', [CustomWorkStatusController::class, 'getCustomStatusOptions']);
        Route::get('/get-status-history', [DmsRequestsController::class, 'getStatusHistory']);
    }); 
    Route::post('/doc-extract-to-relation', [ManageDocumentsController::class, 'extractAndFill']);
    Route::get('/scan-document-type', [ManageDocumentsController::class, 'scanDocTypeList']);    
    Route::get('/getnotifications', [NotificationController::class, 'getNotifications']);
    Route::post('/read-all-notifications', [NotificationController::class, 'markAllAsRead']);
    Route::post('/mark-reading-status', [NotificationController::class, 'markReadingStatus']);
    Route::get('/delete-notification', [NotificationController::class, 'deleteNotification']);

    Route::group(['prefix' => 'customer'], function () {
        Route::get('/commission',[CustomersController::class, 'customerCommission']);
        Route::post('commission-report', [CustomersController::class, 'customerCommissionReport']);
    }); 

    Route::group(['prefix' => 'sales/dms_request'], function() {
        Route::get('/', [DmsRequestsController::class, 'getDmsRequests']);
        Route::post('viewrequestitems', [DmsRequestsController::class, 'viewRequestItems']);
        Route::post('viewdocument', [DmsRequestsController::class, 'viewDocuments']);
        Route::get('/statusoptions', [CustomWorkStatusController::class, 'getCustomStatusOptions']);
        Route::get('/getstatushistory', [DmsRequestsController::class, 'getStatusHistory']);
        Route::post('/updatestatus', [DmsRequestsController::class, 'updateStatus']);
        Route::get('/getuploaddocuments', [DmsRequestsController::class, 'getUploadedFiles']);
        Route::post('/uploaddocuments', [DmsRequestsController::class, 'uploadDocuments']);
        Route::delete('/deletedocuments/{id}', [DmsRequestsController::class,'deleteAttachment']);
        Route::post('/postcomments', [JobOrderCommentsController::class, 'storeSmartProRequestComments']);
        Route::get('/getcomments', [JobOrderCommentsController::class, 'index']);
    });

    Route::group(['prefix' => 'commission-request'], function () {
        Route::get('/', [CustomerCommissionRequestController::class, 'index']);
        Route::post('/', [CustomerCommissionRequestController::class, 'store']);
        Route::put('/{id}', [CustomerCommissionRequestController::class, 'update']);
        Route::delete('/{id}', [CustomerCommissionRequestController::class, 'destroy']);
        Route::get('/commission-request-report', [CustomerCommissionRequestController::class, 'commissionReport']);
        Route::get('/export-commission-request', [CustomerCommissionRequestController::class, 'exportRedeemHistory']);
    }); 
    
    Route::get('/get-sponsor-applicant-data', [RelationshipsController::class, 'getApplicantSponsorData']);
});

Route::group([
    'middleware' => ['client:use-autofetch'],
    'name' => 'api.autofetch'
], function() {
    Route::post('/autofetch/store', [AutofetchController::class, 'store'])->name('store');
    Route::match(['put', 'patch'], '/autofetch/application/{applicationId}', [AutofetchController::class, 'completed'])->where('applicationId', '[a-zA-Z0-9]+')->name('completed');
});

//API for DMS mobile app
Route::post('/app-login', [LoginController::class, 'login']);

Route::post('/amc/sync', [AmcController::class, 'fetchFromUpstream'])->name('api.amc.sync');