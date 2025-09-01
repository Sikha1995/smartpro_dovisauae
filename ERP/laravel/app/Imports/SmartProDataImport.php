<?php

namespace App\Imports;

use App\Models\Dms\CustomerRelationships;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;

class SmartProDataImport implements ToModel, WithHeadingRow, WithValidation, SkipsOnFailure
{
    use SkipsFailures;

    protected $relationshipType;
    protected $relation_id;
    protected $rowCount = 0;

    public function __construct($relationshipType,$relationId,$hierarchy)
    {
        $this->relationshipType = $relationshipType;
        $this->relationId = $relationId;
        $this->hierarchy= $hierarchy;
    }

    public function model(array $row)
    {
        $this->rowCount++;
        $entityData = $this->convertRemainingColumnsToJson($row);
        return new CustomerRelationships([
            'reference' => $row['reference'] ?? null,
            'name' => $row['name'] ?? null,
            'type' => $this->relationshipType,
            'entity_data' => json_encode($entityData),
            'relation_id' => $this->relationId,
            'hierarchy_parent_ids' => $this->hierarchy,
//            'created_at' => now(),
//            'updated_at' => now(),
        ]);
    }

    protected function convertRemainingColumnsToJson(array $row): ?array
    {
        $entityData = [];
        $fixedColumns = ['']; // Columns to exclude from JSON

        foreach ($row as $key => $value) {
            // Skip empty values and fixed columns
            if (!in_array($key, $fixedColumns) && !empty($value)) {
                $entityData[$key] = (string) $value;;
            }
        }
        return $entityData;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|max:100',
            'reference' => 'nullable|max:100',
        ];
    }

    public function getRowCount()
    {
        return $this->rowCount;
    }
}
