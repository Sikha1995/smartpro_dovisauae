<?php include "header.php" ?>
<style>
    input{
        outline: 1px solid #989898;
        padding: 5px!important;
    }
    input.form-control:focus{
        border-color: #1dc9b7;
    }
    .swal2-container .swal2-html-container{
        max-height: 400px;
    }
    .swal2-container .swal2-icon-warning{
        width: 575px;
        padding: 0 5px;
    }
</style>

<div class="kt-container  kt-grid__item kt-grid__item--fluid kt-grid kt-grid--hor kt-grid--stretch">
    <div class="kt-body kt-grid__item kt-grid__item--fluid kt-grid kt-grid--hor kt-grid--stretch" id="kt_body">
        <div class="kt-content  kt-grid__item kt-grid__item--fluid kt-grid kt-grid--hor" id="kt_content">

            <div class="kt-container  kt-grid__item kt-grid__item--fluid">

                <div class="row">
                    <div class="kt-portlet">
                        <div class="kt-portlet__head d-flex justify-content-center" style="width: 100%">
                            <div class="kt-portlet__head-label">
                                <h3 class="kt-portlet__head-title">
                                    <?= trans('Bulk Service List Upload') ?>
                                </h3>
                            </div>
                        </div>

                        <form method="post" action="#" id="reconcile-form" enctype="multipart/form-data"
                              class=" kt-form kt-form--fit kt-form--label-right">

                            <div class="kt-portlet__body">

                                <div class="jumbotron" style="padding-top: 12px !important;">
                                    <div class="row">
                                        <div class="col-sm-2">
                                            <div class="form-group mb-1">
                                                <label for="statement_csv" class=""><?= trans('CSV:') ?></label>
                                                <input type="file" class="form-control"
                                                       name="statement_csv"
                                                       id="statement_csv"  required>
                                            </div>
                                        </div>
                                        <div class="col-sm-2 d-flex align-items-end">
                                            <div class="form-group mb-1">
                                                <input type="checkbox"
                                                       name="tbl_trancate"
                                                       id="tbl_trancate" >
                                                <span class=""><?= trans('CLEAR ALL EXISTING DATA') ?></span>
                                                
                                            </div>
                                        </div>
                                    </div>
                                    <hr class="mb-4">
                                    <!-- <div class="text-center mb-2"><b><u>Map the columns</u></b></div> -->
                                    <div class="row text-center align-items-end">
                                        <div class="col-sm-2 mb-4">
                                            <label for="NewStockID" class=""><?= trans('ITEM CODE:') ?></label>
                                            <input type="text" class="form-control text-center"
                                                    name="NewStockID"
                                                    id="NewStockID">
                                        </div>
                                        <div class="col-sm-2 mb-4">
                                            <label for="description" class=""><?= trans('ITEM NAME:') ?></label>
                                            <input type="text" class="form-control text-center"
                                                    name="description"
                                                    id="description">
                                        </div>
                                        <div class="col-sm-2 mb-4">
                                            <label for="long_description" class=""><?= trans('ARABIC NAME:') ?></label>
                                            <input type="text" class="form-control text-center"
                                                    name="long_description"
                                                    id="long_description">
                                        </div>
                                        <div class="col-sm-2 mb-4">
                                            <label for="category_id" class=""><?= trans('CATEGORY:') ?></label>
                                            <input type="text" class="form-control text-center"
                                                    name="category_id"
                                                    id="category_id">
                                        </div>
                                        <div class="col-sm-2 mb-4">
                                            <label for="returnable_to" class=""><?= trans('RECIEVABLE BENEFITS ACC.:') ?></label>
                                            <input type="text" class="form-control text-center"
                                                    name="returnable_to"
                                                    id="returnable_to">
                                        </div>
                                        <div class="col-sm-2 mb-4">
                                            <label for="split_govt_fee_acc" class=""><?= trans('SPLIT GOVT. FEE ACC.:') ?></label>
                                            <input type="text" class="form-control text-center"
                                                    name="split_govt_fee_acc"
                                                    id="split_govt_fee_acc">
                                        </div>
                                        <div class="col-sm-2 mb-4">
                                            <label for="receivable_commission_account" class=""><?= trans('RECEIVABLE COMMISSION ACCOUNT:') ?></label>
                                            <input type="text" class="form-control text-center"
                                                    name="receivable_commission_account"
                                                    id="receivable_commission_account">
                                        </div>
                                        <div class="col-sm-2 mb-4">
                                            <label for="extra_srv_chg" class=""><?= trans('EXTRA SERVICE CHG:') ?></label>
                                            <input type="text" class="form-control text-center"
                                                    name="extra_srv_chg"
                                                    id="extra_srv_chg">
                                        </div>
                                        <div class="col-sm-2 mb-4">
                                            <label for="price" class=""><?= trans('SERVICE CHARGE:') ?></label>
                                            <input type="text" class="form-control text-center"
                                                    name="price"
                                                    id="price">
                                        </div>
                                        <div class="col-sm-2 mb-4">
                                            <label for="govt_bank_account" class=""><?= trans('GOVT BANK ACCOUNT :') ?></label>
                                            <input type="text" class="form-control text-center"
                                                    name="govt_bank_account"
                                                    id="govt_bank_account">
                                        </div>
                                        <div class="col-sm-2 mb-4">
                                            <label for="govt_fee" class=""><?= trans('GOVT CHARGE:') ?></label>
                                            <input type="text" class="form-control text-center"
                                                    name="govt_fee"
                                                    id="govt_fee">
                                        </div>
                                        <div class="col-sm-2 mb-4">
                                            <label for="bank_service_charge" class=""><?= trans('BANK SERVICE CHARGE :') ?></label>
                                            <input type="text" class="form-control text-center"
                                                    name="bank_service_charge"
                                                    id="bank_service_charge">
                                        </div>
                                        <div class="col-sm-2 mb-4">
                                            <label for="pf_amount" class=""><?= trans('OTHER CHARGE:') ?></label>
                                            <input type="text" class="form-control text-center"
                                                    name="pf_amount"
                                                    id="pf_amount">
                                        </div>
                                        <div class="col-sm-2 mb-4">
                                            <label for="commission_loc_user" class=""><?= trans('LOCAL COMMISSION:') ?></label>
                                            <input type="text" class="form-control text-center"
                                                    name="commission_loc_user"
                                                    id="commission_loc_user">
                                        </div>
                                        <div class="col-sm-2 mb-4">
                                            <label for="returnable_amt" class=""><?= trans('RECIEVABLE BENEFITS AMT.:') ?></label>
                                            <input type="text" class="form-control text-center"
                                                    name="returnable_amt"
                                                    id="returnable_amt">
                                        </div>
                                        <div class="col-sm-2 mb-4">
                                            <label for="split_govt_fee_amt" class=""><?= trans('SPLIT GOVT. FEE AMT.:') ?></label>
                                            <input type="text" class="form-control text-center"
                                                    name="split_govt_fee_amt"
                                                    id="split_govt_fee_amt">
                                        </div>
                                        <div class="col-sm-2 mb-4">
                                            <label for="receivable_commission_amount" class=""><?= trans('RECEIVABLE COMMISSION AMT:') ?></label>
                                            <input type="text" class="form-control text-center"
                                                    name="receivable_commission_amount"
                                                    id="receivable_commission_amount">
                                        </div>
                                        <div class="col-sm-2 mb-4">
                                            <label for="commission_non_loc_user" class=""><?= trans('NON-LOCAL COMMISSION:') ?></label>
                                            <input type="text" class="form-control text-center"
                                                    name="commission_non_loc_user"
                                                    id="commission_non_loc_user">
                                        </div>
                                        <div class="col-sm-2 mb-4">
                                            <label for="tax_type_id" class=""><?= trans('ITEM TAX TYPE:') ?></label>
                                            <input type="text" class="form-control text-center"
                                                    name="tax_type_id"
                                                    id="tax_type_id">
                                        </div>
                                        <div class="col-sm-2 mb-4">
                                            <label for="costing_method" class=""><?= trans('COSTING METHOD:') ?></label>
                                            <input type="text" class="form-control text-center"
                                                    name="costing_method"
                                                    id="costing_method">
                                        </div>
                                        <div class="col-sm-2 mb-4">
                                            <label for="no_sale" class=""><?= trans('EXCLUDE FROM SALES:') ?></label>
                                            <input type="text" class="form-control text-center"
                                                    name="no_sale"
                                                    id="no_sale">
                                        </div>
                                        <div class="col-sm-2 mb-4">
                                            <label for="no_purchase" class=""><?= trans('EXCLUDE FROM PURCHASES:') ?></label>
                                            <input type="text" class="form-control text-center"
                                                    name="no_purchase"
                                                    id="no_purchase">
                                        </div>
                                        <div class="col-sm-2 mb-4">
                                            <label for="bank_service_charge_vat" class=""><?= trans('VAT FOR BANK CHARGE:') ?></label>
                                            <input type="text" class="form-control text-center"
                                                    name="bank_service_charge_vat"
                                                    id="bank_service_charge_vat">
                                        </div>
                                        <div class="col-sm-12 mb-4 mt-3">
                                            <div class="form-group">
                                                <button class="button btn btn-success" id="btn-process" type="submit">PROCESS THE FILE</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>


                            </div>
                        </form>

                    </div>
                </div>

            </div>

        </div>
    </div>
</div>


<?php include "footer.php"; ?>

<script>
     $("#reconcile-form").on('submit', function (e) {
        e.preventDefault();
        AxisPro.BlockDiv("#kt_content", "Comparing transactions. Please wait...");
        ajaxRequest({
            method: 'POST',
            url: route('API_Call', {method: 'processAutoserviceList'}),
            data: new FormData(this),
            dataType: 'json',
            contentType: false,
            cache: false,
            processData: false,
            blocking: false
        })
        .done(function (response) {
            if (response.status === 200) {
                swal.fire('Service List is Uploaded', response.msg, 'success')
                    .then(function () {
                            window.location.href = "auto_bulk_upload_service_list.php?bank=" + $("#bank").val();
                        }
                    );
            } 
            else if(response.status == 402||response.status == 403||response.status == 405||response.status == 406){
                swal.fire('Warning', response.msg, 'warning')
            }
            else {
                if (response.msg) {
                    swal.fire('Warning', response.msg, 'warning')
                } else {
                    defaultErrorHandler();
                }
            }
        })
        .fail(defaultErrorHandler)
        .always(() => AxisPro.UnBlockDiv("#kt_content"));
    });
</script>