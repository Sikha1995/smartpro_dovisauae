<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;

class StoreCustomerCommissionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'relation_id' => [
                'required',
                'integer',
                function ($attribute, $value, $fail) {
                    $relation = DB::table('0_customer_relationships')
                        ->where('id', $value)
                        ->where('relation_id', 0) // must be a customer
                        ->first();

                    if (!$relation) {
                        $fail('The selected relation ID is not a valid customer.');
                    }
                },
            ],
            'commission' => 'required|numeric|gt:0',
        ];
    }
}
