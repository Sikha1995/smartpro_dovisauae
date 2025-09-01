@extends('dms.base');
@section('title', 'Dcouments Expired Report')
@section('body')
<div class="container">
    <div>
        <h1 class="d-inline-block my-10">Documents Expired</h1>       
    </div>
    <div class="card mt-10">
        <div class="card-body">
            <div class="w-100 table-responsive">
                <table id="documents-expired-reports-table" class="table-striped table w-100 table-row-bordered g-3 text-nowrap thead-strong">
                    <thead>
                        <tr>
                            <th>Document Type</th>
                            <th>Entity Name</th>
                            <th>Relationship Type</th>
                            <th>Relationships</th>
                            <th>Expiry Date</th>
                            <th></th>
                        </tr>
                    <thead>
                </table>
            </div>
        </div>
    </div>


</div>
@endsection
@push('scripts')
<script>
route.push('customer-relationship-types.store', "{{ route('customer-relationship-types.store') }}");
route.push('customer-relationship-types.update', "{{ rawRoute('customer-relationship-types.update') }}");
route.push('customer-relationship-types.destroy', "{{ rawRoute('customer-relationship-types.destroy') }}");

      
    $(function() {

       
        const table = $('#documents-expired-reports-table').DataTable({
            ajax: ajaxRequest({
                url: "{{ route('api.dataTable.documents_expired') }}",
                method: 'post',
                eject: true,
            }),
            processing: true,
            serverSide: true,
            paging: true,
            ordering: true,
            rowId: 'id',
            columns: [
                {
                    data: 'entity_name',
                    title: 'Entity Name',
                    class: 'text-nowrap'
                },
                {
                    data: 'document_type_name',
                    title: 'Document Type',
                    class: 'text-nowrap'
                },                
                {
                    data: 'entity_type',
                    title: 'Relationship Type',
                    class: 'text-nowrap'
                },                
                {
                    data: 'expires_on',
                    title: 'Expiry Date',
                    class: 'text-nowrap'
                },
                
                {
                    data: null,
                    defaultContent: '',
                    title: '',
                    width: '20px',
                    searchable: false,
                    orderable: false,
                    render: (data, type, row) => { console.log(data.file);
                        if (type != 'display') {
                            return null;
                        }
                        let baseUrl = "{{ route('file.view', ['type' => 'document', 'file' => '']) }}";
                        let actions = '<a target="_blank" href="' + baseUrl +'/'+ data.file + '" class="btn btn-sm btn-info btn-view" data-id=""><span class="fas fa-eye"></span></a>';
                        return actions;
                    }
                },
            ]
        })
    });
</script>        
@endpush