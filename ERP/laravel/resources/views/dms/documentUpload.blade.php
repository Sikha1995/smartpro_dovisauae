@extends('dms.base');
@section('title', 'Upload Document')
@section('body')
@push('styles')
<style>
    .readonly{
        background-color: #f0f0f0;
        pointer-events: none;
    }
</style>
@endpush
    <!--begin:ContentContainer-->
    <div class="container mw-900px" id="dms-document-upload-form">       
            @php
            $isEdit = isset($document) && !empty($document->doc_id);
            @endphp
            <form action="{{ $isEdit ? route('documents.update', $document->doc_id) : route('documents.store') }}" method="POST" id="upload-form">
            @csrf
            @if($isEdit)
                @method('PUT') <!-- Use PUT or PATCH method for updates -->
            @endif
            <div class="card">
                <div class="card-header">
                    <div class="card-title">
                        <h2>Upload Document</h2>
                    </div>
                </div>
                <div class="card-body p-xxl-15 p-5">
                <input type="hidden" name="path_options" id="path_options" value="{{isset($document->PATH) ? $document->PATH:''}}">                
                <input type="hidden" name="relation_id" id="relation_id">
                <input type="hidden" name="doc_type_id" id="doc_type_id" value="{{isset($document->doc_type_id)?$document->doc_type_id:''}}">     
                <div class="form-group row mt-5">
                            <label class="col-sm-3 col-form-label" for="docRelationType">Relation Type:</label>
                            <div class="col-sm-9">
                                <select name="docRelationType" id="docRelationType" class="form-select relationshipType"  data-control="select2" required>
                                    <option value="">-- select --</option>
                                    @foreach($relationTypes as $type)
                                        <option value="{{$type->id}}" {{ isset($document->type_id) && $document->type_id == $type->id ? 'selected' : '' }}>{{$type->path}}</option>
                                    @endforeach
                                </select>
                            </div>
                    </div> 
                    <div class="form-group row mt-5" id="dropdownContainer">
                           <!-- relatable dropdowns listed here from ajax  -->
                    </div>                  
                    <div class="form-group row mt-5">
                            <label class="col-sm-3 col-form-label" for="doc_type">Document Type:</label>
                            <div class="col-sm-9">
                                <select name="doc_type" id="doc_type" class="form-select doc-type-cls" data-control="select2" required>
                                    <option value="">-- select --</option>
                                </select>
                            </div>
                    </div>                    
                    <div class="form-group row mt-5">
                            <label class="col-sm-3 col-form-label" for="name">Issued on:</label>
                            <div class="col-sm-9">
                                <input
                                    type="text"
                                    name="issued_on"
                                    data-provide="datepicker"
                                    data-date-format="d-M-yyyy"
                                    data-date-clear-btn="true"
                                    data-date-autoclose="true"
                                    data-parsley-trigger-after-failure="change"
                                    id="issued_on"
                                    class="form-control"
                                    value="{{ isset($document->issued_on) ? $document->issued_on:'' }}"
                                    required
                                    placeholder="d-M-yyyy">
                            </div>
                    </div>
                    <div class="form-group row mt-5">
                            <label class="col-sm-3 col-form-label" for="name">Expires on:</label>
                            <div class="col-sm-9">
                                <input
                                    type="text"
                                    name="expires_on"
                                    data-provide="datepicker"
                                    data-date-format="d-M-yyyy"
                                    data-date-clear-btn="true"
                                    data-date-autoclose="true"
                                    data-parsley-trigger-after-failure="change"
                                    id="expires_on"
                                    class="form-control"
                                    value="{{ isset($document->expires_on) ? $document->expires_on: '' }}"
                                    required
                                    placeholder="d-M-yyyy">
                            </div>
                    </div>
                    <div class="form-group row mt-5">
                            <label class="col-sm-3 col-form-label" for="name">Reference:</label>
                            <div class="col-sm-9">
                                <input
                                    type="text"
                                    name="reference"
                                    minlength="3"
                                    data-parsley-pattern="[a-zA-Z0-9\-_]+"
                                    data-parsley-pattern-message="Only alphabets, numbers, dash & underscore are allowed"
                                    id="reference"
                                    class="form-control"
                                    value="{{ isset($document) ? $document->reference: '' }}"
                                    required
                                    placeholder="ABC12345TD">
                            </div>
                    </div>                    
                    <div class="form-group row mt-5">
                        <div class="col">
                            <!--begin::Dropzone-->
                            <div
                                class="dropzone parsley-indicator"
                                id="attachment"
                                data-parsley-files="1"
                                data-parsley-validate-if-empty="true"
                                data-parsley-trigger-after-failure="mouseleave">
                                <!--begin::Message-->
                                <div class="dz-message justify-content-center py-5 py-xxl-15 needsclick">
                                    <!--begin::Icon-->
                                    <i class="bi bi-file-earmark-arrow-up text-primary fs-3x"></i>
                                    <!--end::Icon-->

                                    <!--begin::Info-->
                                    <div class="ms-4 dropzone-preview">
                                        <h3 class="fs-5 fw-bolder text-gray-900 mb-1">Drop file here or click to upload.</h3>
                                        <span class="fs-7 fw-bold text-gray-400">Only PDF files less than 2MB are allowed</span>
                                    </div>
                                    <!--end::Info-->
                                </div>
                            </div>
                            <!--end::Dropzone-->
                        </div>
                    </div>
                </div>
                <div class="card-footer">
                    <button type="sumbit" class="btn btn-primary float-end">
                        <span>{!! get_svg_icon('icons/duotune/general/gen043.svg', '') !!}</span>
                        Submit
                    </button>
                </div>
            </div>
        </form>
    </div>
    <!--end:ContentContainer-->
@endsection
@push('scripts')
    <script src="{{ asset('scripts/dms/customer_relationships.js') }}"></script>
    <script>
    $('#doc_type').on('change', function () {
        const notificationRequired = (parseFloat(this.options[this.selectedIndex]?.dataset?.notifyBefore) || 0) != 0;        
        $("#expires_on").prop('required', notificationRequired);
        $('label[for="expires_on"]')[notificationRequired ? 'addClass' : 'removeClass']('required');
    }) 
    
    $("#upload-form").submit(function(){
        var lastSelectedValue ='';
            $('#dropdownContainer select').each(function() {             
                lastSelectedValue = $(this).val();
            });
        $('#relation_id').val(lastSelectedValue);    
    });

    $(function() {
        var current_url = window.location.href;
        var segments = current_url.split('/');
        var id = segments.pop();
        if($.isNumeric(id)){
            $('.relationshipType').addClass('readonly');
            $('.doc-type-cls').addClass('readonly');
            if($('#docRelationType').val())
            setAndTriggerDropdown();
        }
    });
    var parentOptionsUrl = "{{ route('loadParentOptions', ['id' => '_id_']) }}";
    var subParentOptionsUrl = "{{ route('loadSubParentOptions', ['id' => '_id_']) }}";
    var docOptionsUrl       = "{{route('loadDocTypes',['id' => '_id_'])}}";
    </script>
@endpush