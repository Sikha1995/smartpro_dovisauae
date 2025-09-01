<?php

namespace App\Models\Dms;

use Illuminate\Database\Eloquent\Model;

class AutoPopulateDocumentData extends Model
{
     protected $table = '0_dms_autopopulate_documentdata';

    protected $fillable = [
        'relation_type_id',
        'document_type_id',
        'mappings',
    ];

    protected $casts = [
        'mappings' => 'array',
    ];
    
    public function relationType()
    {
        return $this->belongsTo(CustomerRelationshipType::class, 'relation_type_id');
    }

    public function documentType()
    {
        return $this->belongsTo(DocumentTypes::class, 'document_type_id');
    }
    
}