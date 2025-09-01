@extends('layout.app')

@section('title', 'DMS PORTAL')

@php
    use App\Permissions as P;
    $reports = array_filter(
        
        [ 
            ['link' => route('customer-relationship-types.index'),
                    'name' => "Customer Relationship Types",
                    'canAccess' => auth()->user()->hasPermission(P::SA_MANAGE_CUSTOMER_RELATIONSHIP_TYPES),
                    'icon' => 'fas fa-user-friends'],
           
            [
                'link' => route('document_types.index'),
                'name' => "Document Types",
                'canAccess' => auth()->user()->hasPermission(P::SA_DMS_DOCUMENT_TYPES),
                'icon'      => 'far fa-file-alt'  
            ],

            [
                'link' => route('categories.index'),
                'name' => "Manage Category",
                'canAccess' => auth()->user()->hasPermission(P::SA_DMS_CATEGORY),
                'icon'     => 'fa fa-boxes fa-1x'
            ],

            [
                'link' => route('users.index'),
                'name' => "Manage Users",
                'canAccess' => auth()->user()->hasPermission(P::SA_DMS_MANAGE_USERS),
                'icon'     => 'fa fa-users'
            ],
            [
                'link' => route('smart-pro.doc-data-populate.view'),
                'name' => "Auto Populate Data Document",
                'canAccess' => auth()->user()->hasPermission(P::SA_MANAGE_DOC_RELATION_DATA_MAPPING),
                'icon'     => 'fa fa-boxes fa-1x'
            ],
            [
                'link' => route('smart-pro.import-data.view'),
                'name' => "Data Import",
                'canAccess' => auth()->user()->hasPermission(P::SA_DMS_IMPORT_RELATION_DATA_TOOL),
                'icon'     => 'fa fa-boxes fa-1x'
            ],

        ],
        function ($r) { return $r['canAccess']; }
    );
    
    $currentUrl = url()->current();
@endphp

@push('styles')
<style>
    #reports-nav li.active {
        border-left: 5px solid var(--bs-primary);
    }
    .dms-head{
        margin: -90px 0;
    }
</style>
@endpush

@section('page')
<!--begin:ContentContainer-->
<div id="kt_content_container" class="w-100 position-relative offset-content-padding dms-head">
    <div class="position-absolute h-100 d-inline-block p-3 ps-0 bg-body w-300">
        <ul class="list-unstyled ps-0" id="reports-nav">
            @foreach ($reports as $report)
            <li class="{{
                class_names([
                    'mb-3',
                    'border-bottom' => !$loop->last,
                    'active' => $currentUrl == $report['link']
                ])
            }}">
                <a
                    href="{{ $report['link'] }}"
                    class="btn btn-toggle rounded">
                    <span class="{{ $report['icon'] }}"></span>&nbsp;&nbsp;{{ $report['name'] }}
                </a>
            </li>
            @endforeach
        </ul>
    </div>
    <div class="p-10" style="margin-left: 300px;">
        @yield('body')
    </div>
</div>
<!--end:ContentContainer-->
@endsection

