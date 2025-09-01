$(document).ready(function() {
    
    $("#docRelationType,#relationshipType,#userRelationshipType").on("change", function(){   
        
        var selectedVal  = $(this).val();
        var selectedText = $(".relationshipType option:selected"). text();
        var selectedID   = $(this).attr('id');
        const types = selectedText.split('-').map(type => type.trim());
        if (types.length > 0 && selectedID == 'relationshipType') {
            types.pop(); 
        }else if(selectedID == 'docRelationType'){
            
            listRelatedDocTypes(selectedVal);
        }
        
        const dropdownContainer = document.getElementById('dropdownContainer'); 
        dropdownContainer.innerHTML = '';
        let isFirstIteration = true;
        types.forEach(type => {
                if (type) {
                    type =  type.replace(/\s+/g, ''); 
                    createDropdown(selectedVal,type,dropdownContainer,isFirstIteration);
                    isFirstIteration = false;
                }
        });
    });
});

function listRelatedDocTypes(Selectedval){
    
    ajaxRequest({
        method: 'get',
        url: docOptionsUrl.replace('_id_', Selectedval),
         
        processData: false,
        contentType: false,
        dataType: "json",
        success: function(response, textStatus, xhr) {
            toastr.success(response.message);
            var result = response.data;
            $.each(result, function(i, type) {                                 
             $('#doc_type').append(new Option(type.name,type.id));
            });
            if(docID = $('#doc_type_id').val())
            $('#doc_type').val(docID);
                       
            
        },
        error: function(xhr, desc, err) {
            if (xhr.status == 422) {
                toastr.error('Invalid data');
            } else {
                defaultErrorHandler()
            }
        },
    });

}
function createDropdown(Selectedval, placeholder,dropdownContainer,isFirstIteration){
                       
    html = `
    <div class="form-group row mt-5">
        <label class="col-sm-3 col-form-label" for="${placeholder}Dropdown">Select ${placeholder}:</label>
        <div class="col-sm-9">
            <select name="${placeholder}Dropdown" id="${placeholder}Dropdown" class="form-select common-select-cls" data-attr="${Selectedval}" required>
                
            </select>
        </div>
    </div>
`;  
dropdownContainer.innerHTML += html;  
if(isFirstIteration)
loadParentOptions(Selectedval,dropdownContainer);

}

function loadParentOptions(Selectedval,dropdownContainer){

    
    ajaxRequest({
        method: 'get',
        
        url: parentOptionsUrl.replace('_id_', Selectedval),
         
        processData: false,
        contentType: false,
        dataType: "json",
        success: function(response, textStatus, xhr) {
            
            toastr.success(response.message);
            var dropdown = $(dropdownContainer).find('select').attr('id');
            dropdown = dropdown.replace(/\s+/g, '');
            $('#'+dropdown).html('');
            $('#'+dropdown).append('<option value="">-- select --</option>');
            var result = response.data;

            $.each(result.dropdown_entities, function(i, entity) {                                 
             $('#'+dropdown).append(new Option(entity.name,entity.id));
            });
            var path_options = $('#path_options').val(); //get the traversel id from query and populate in to dropdowns            
            path_options     = path_options.split('-');
            $('#'+dropdown).val(path_options[0]);
            
            findNextDropDown(dropdown);
            
            
        },
        error: function(xhr, desc, err) {
            if (xhr.status == 422) {
                toastr.error('Invalid data');
            } else {
                defaultErrorHandler()
            }
        },
    });

    
}

function fillRecursiveDropdowns(dropdown,subDropdown){
    var path_options = $('#path_options').val();
    var valuesToSelect = path_options.split('-');
    if (path_options) {        
        $('#'+dropdown).trigger("change");
    }

        
    $('#'+dropdown).on('change',function(){
        
        var Selectedval = $(this).val();
        ajaxRequest({
        method: 'get',        
        url: subParentOptionsUrl.replace('_id_', Selectedval),
        processData: false,
        contentType: false,
        dataType: "json",
        success: function(response, textStatus, xhr) {

            $('#'+subDropdown).html('');
            $('#'+subDropdown).append('<option value="">-- select --</option>');
            $.each(response.data, function(i, entity) {                                 
             $('#'+subDropdown).append(new Option(entity.name,entity.id));
            });
                        
            $.each(valuesToSelect, function(i, value) {
                $('#' + subDropdown).find('option[value="' + value + '"]').prop('selected', true);
            });

            findNextDropDown(subDropdown);
            
        },
        error: function(xhr, desc, err) {
            if (xhr.status == 422) {
                toastr.error('Invalid data');
            } else {
                defaultErrorHandler()
            }
        },
    });

    });

    if (path_options) {
        $('#' + dropdown).trigger('change');
    }

}

function findNextDropDown(CurrentDropdown){
    var isSubDropdown = $('#'+CurrentDropdown).closest('.form-group').nextAll('.form-group').find('select.form-select');
    if(isSubDropdown.length>0){
    var subDropdown   = $('#'+CurrentDropdown).closest('.form-group').nextAll('.form-group').find('select.form-select').attr('id');    
    var sanitizedSubDropdown = subDropdown.replace(/\s+/g, '');  
    
    fillRecursiveDropdowns(CurrentDropdown,sanitizedSubDropdown);
    }else{
        return;
    }
}

function setAndTriggerDropdown(){

    $('#docRelationType,#relationshipType').trigger("change");
     
}

