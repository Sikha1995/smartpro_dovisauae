<?php

namespace App\Models\Accounting;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class LedgerTransaction extends Model
{
   /**
    * The table associated with the model.
    *
    * @var string
    */
   protected $table = '0_gl_trans';

   /**
    * The attributes that are guarded from mass assigning.
    *
    * @var array
    */
   protected $guarded = [];

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * Build the query for posting a single GL transaction
     *
     * @param int $type
     * @param int $trans_no
     * @param string $date
     * @param string $account
     * @param int $dimension
     * @param int $dimension2
     * @param string $memo_
     * @param float $amount_in_home_currency
     * @param int|null $person_type_id
     * @param int|null $person_id
     * @param string $transaction_id
     * @param int|null $created_by
     * @param string|null $color_code
     * @param string|null $sub_ledger_code
     * @param int|null $maid_id
     * @param string|null $line_reference
     * @param string $application_id
     * @return array{query: string, bindings: array}
     */
    public static function buildInsertQuery(
        $type,
        $trans_no,
        $date,
        $account,
        $dimension,
        $dimension2,
        $memo_,
        $amount_in_home_currency,
        $person_type_id = null,
        $person_id = null,
        $transaction_id = "",
        $created_by = null,
        $color_code = null,
        $sub_ledger_code = null,
        $maid_id = null,
        $line_reference = null,
        $application_id = ""
    )
    {
        if ($dimension == null || $dimension < 0)
            $dimension = 0;

        if ($dimension2 == null || $dimension2 < 0)
            $dimension2 = 0;

        if (pref('default.use_audit_trail', false)) {
            $memo_ = authUser()->user_id . ($memo_ ? " - $memo_" : '');
        }

        if (
            !(($dt = \DateTime::createFromFormat(DB_DATE_FORMAT, $date)) && $dt->format(DB_DATE_FORMAT) === $date)
            && !(($dt = \DateTime::createFromFormat(dateformat(), $date)) && $dt->format(dateformat()) === $date)
        ) {
            throw new \InvalidArgumentException("Invalid date format: $date");
        }

        $date = $dt->format(DB_DATE_FORMAT);
        $ledger = Cache::store('array')->rememberForever("ledger.$account", fn() => Ledger::find($account));
        if (!$ledger) {
            throw new \Exception("The ledger account with id '$account' does not exist.");
        }

        if (
            !($sl_type = $ledger->isSubLedger())
            || $ledger->getSubLedgerPersonType($sl_type) != $person_type_id
            || $account == pref('gl.purchase.grn_clearing_act')
        ) {
            $person_id = $person_type_id = null;
        } else {
            $person_name = $ledger->getSubAccountName($person_id, $person_type_id);
        }
        
        if (!$created_by) {
            $created_by = authUser()->id;
        }

        $amount = round2($amount_in_home_currency, user_price_dec());

        $insert = [
            'type' => $type,
            'type_no' => $trans_no,
            'tran_date' => $date,
            'account' => $account,
            'dimension_id' => $dimension,
            'dimension2_id' => $dimension2,
            'memo_' => $memo_,
            'amount' => $amount,
            'transaction_id' => $transaction_id,
            'application_id' => $application_id,
            'maid_id' => $maid_id,
            'created_by' => $created_by,
            'axispro_subledger_code' => $sub_ledger_code ?? '0'
        ];

        if ($line_reference) {
            $insert['line_reference'] = $line_reference;
        }

        if ($color_code) {
            $insert['color_code'] = $color_code;
        }

        if ($person_type_id !== null) {
            $insert['person_type_id'] = $person_type_id;
            $insert['person_id'] = $person_id;
            $insert['person_name'] = $person_name;
        }

        $columns = [];
        $values = [];
        $bindings = [];

        foreach ($insert as $column => $value) {
            $columns[] = $column;
            $values[] = "?";
            $bindings[] = $value;
        }

        $builder = [
            'query' => 'INSERT INTO 0_gl_trans ('.implode(', ', $columns).') VALUES ('.implode(', ', $values).')',
            'bindings' => $bindings
        ];

        return $builder;
    }
}
