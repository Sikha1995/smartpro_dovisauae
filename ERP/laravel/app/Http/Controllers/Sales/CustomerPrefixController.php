<?php

namespace App\Http\Controllers\Sales;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Sales\Customer;
use App\Models\Sales\CustomerPrefix;


class CustomerPrefixController extends Controller
{
    public function index()
    {
        $prefixes = CustomerPrefix::all();
        return view('system.CustomerPrefix', compact('prefixes'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'prefix' => 'nullable|string|unique:0_debtors_master_prefix,prefix',
        ]);
        
        $isDuplicateNull = $request->prefix === null &&
        CustomerPrefix::whereNull('prefix')->exists();

        if ($isDuplicateNull) {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['prefix' => 'A record with a null prefix already exists.']);
        }
        $prefix = ($request->prefix === 'null' || $request->prefix === '' || $request->prefix === null) ? '' : strtoupper(trim($request->prefix));
        $value = Customer::nextRefNo($prefix);
        CustomerPrefix::create([
            'prefix' => $prefix,
            'value' => ++$value,
        ]);

        return redirect()->route('customer-prefixes.index')->with('success', 'Prefix created successfully!');
    }

    // public function update(Request $request, $id)
    // {
    //     $prefix = CustomerPrefix::findOrFail($id);

    //     $request->validate([
    //         'prefix' => 'sometimes|required|string|unique:0_debtors_master_prefix,prefix,' . $prefix->id,
    //         'value' => 'sometimes|required|integer|min:0',
    //     ]);
    //     $existing = Customer::nextRefNo($prefix->prefix);

    //     if ($existing) {
    //         return redirect()
    //             ->back()
    //             ->withInput()
    //             ->withErrors(['prefix' => 'Cannot edit: This prefix is already used by existing customers.']);
    //     }
    //     $prefix->update($request->only(['prefix', 'value']));

    //     return redirect()->route('customer-prefixes.index')->with('success', 'Prefix updated successfully!');
    // }

    public function destroy($id)
    {
        $prefix = CustomerPrefix::findOrFail($id);

        // Toggle inactive flag
        $prefix->inactive = $prefix->inactive ? 0 : 1;
        $prefix->save();

        $status = $prefix->inactive ? 'deactivated' : 'activated';

        return redirect()->route('customer-prefixes.index')
                        ->with('success', "Prefix {$status} successfully!");
    }

    
    public function checkPrefix($prefix = '')
    {
        $existing = Customer::nextRefNo($prefix);
        
        return response()->json([
            'last_value' => $existing,
            'next_value' => ++$existing
        ]);
    }
    
}
