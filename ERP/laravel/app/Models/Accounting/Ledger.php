<?php

namespace App\Models\Accounting;

use App\Models\Hr\PayElement;
use App\Traits\InactiveModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class Ledger extends Model
{
    use InactiveModel;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = '0_chart_master';

    /**
     * The attributes that are guarded from mass assigning.
     *
     * @var array
     */
    protected $guarded = [];

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'account_code';

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * Indicates if the IDs are auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = false;

    /** 
     * Checks if this is a noqudi account
     * 
     * @var bool
     */
    public static function isNoqudiAccount($account)
    {
        return false;
    }

    public function getFormattedNameAttribute()
    {
        return $this->account_code . ' - ' . $this->account_name;
    }

    /**
     * Check if this ledger is a subledger
     *
     * @return int The type of subledger if it is one else 0
     */
    public function isSubLedger()
    {
        if (!$this->account_code) {
            return 0;
        }
    
        if ($this->account_code == pref('hr.default_salary_payable_account')) {
            return SLT_EMP_SALARY_PAY;
        }
    
        if ($this->account_code == pref('axispro.emp_commission_payable_act')) {
            return SLT_USR_COMMISSION;
        }
        
        if ($this->account_code == pref('axispro.customer_commission_payable_act')) {
            return SLT_CUST_COMMISSION;
        }
    
        if ($this->account_code == pref('axispro.supp_comm_receivable_acc')) {
            return SLT_SUPP_COMMISSION;
        }
    
        if ($this->account_code == pref('hr.leave_accrual_payable_account')) {
            return SLT_LEAVE_ACCRUAL;
        }
    
        if ($this->account_code == pref('hr.gratuity_payable_account')) {
            return SLT_GRATUITY_PAY;
        }
        
        if ($this->account_code == pref('axispro.sales_commission_payable_act')) {
            return SLT_SALESMAN_COMMISSION;
        }
        $employeeSubledgerElements = array_filter(Arr::only(pref('hr'), Arr::except(subledger_elements(), ['commission_el'])));
        $employeeSubledgerAccounts = array_filter(PayElement::whereIn('id', $employeeSubledgerElements)->pluck('account_code', 'id')->toArray());
        if (($subledgerElement = array_search($this->account_code, $employeeSubledgerAccounts))) {
            $subledgerTypes = [
                'staff_mistake_el' => SLT_STAFF_MISTAKE,
                'pension_el' => SLT_EMP_PENSION,
                'violations_el' => SLT_VIOLATION_DED,
                'advance_recovery_el' => SLT_SALARY_ADVANCE,
                'loan_recovery_el' => SLT_EMP_LOAN,
                'rewards_bonus_el' => SLT_EMP_REWARDS
            ];
    
            $element_key = array_search($subledgerElement, $employeeSubledgerElements);
            return $subledgerTypes[$element_key];
        }
    
        $result = DB::table('0_cust_branch')
            ->select(DB::raw(SLT_ACCOUNTS_REC.' as subledger_type'))
            ->where('receivables_account', $this->account_code)
            ->union(
                DB::table('0_suppliers')
                    ->select(DB::raw(SLT_ACCOUNTS_PAY.' as subledger_type'))
                    ->where('payable_account', $this->account_code)
            )
            ->union(
                DB::table('0_sub_ledgers')
                    ->select(DB::raw(SLT_AXISPRO_SUBLEDGER.' as subledger_type'))
                    ->where('ledger_id', $this->account_code)
            )
            ->first();
    
        return data_get($result, 'subledger_type', 0);
    }

    /**
     * Get the person type of the subledger
     *
     * @param int $subLedgerType
     * @return int
     */
    public static function getSubLedgerPersonType($subLedgerType)
    {
        $personTypes = [
            SLT_ACCOUNTS_REC => PT_CUSTOMER,
            SLT_ACCOUNTS_PAY => PT_SUPPLIER,
            SLT_USR_COMMISSION => PT_USER,
            SLT_STAFF_MISTAKE => PT_EMPLOYEE,
            SLT_EMP_PENSION => PT_EMPLOYEE,
            SLT_VIOLATION_DED => PT_EMPLOYEE,
            SLT_SALARY_ADVANCE => PT_EMPLOYEE,
            SLT_EMP_LOAN => PT_EMPLOYEE,
            SLT_EMP_SALARY_PAY => PT_EMPLOYEE,
            SLT_CUST_COMMISSION => PT_CUSTOMER,
            SLT_AXISPRO_SUBLEDGER => PT_SUBLEDGER,
            SLT_LEAVE_ACCRUAL => PT_EMPLOYEE,
            SLT_GRATUITY_PAY => PT_EMPLOYEE,
            SLT_SUPP_COMMISSION => PT_SUPPLIER,
            SLT_EMP_REWARDS => PT_EMPLOYEE,
            SLT_SALESMAN_COMMISSION => PT_SALESMAN
        ];
    
        return $personTypes[$subLedgerType] ?? null;
    }

    /**
     * Returns the subaccount data
     *
     * @param string $personId
     * @param int $personType
     * @return array
     */
    public function getSubAccountData($personId, $personType = null)
    {
        if (!($slType = $this->isSubLedger())) {
            return ['name' => '', 'id' => ''];
        }
        
        if (is_null($personType)) {
            $personType = static::getSubLedgerPersonType($slType);
        }
    
        switch ($personType) {
            case PT_CUSTOMER:
                $query = DB::table('0_cust_branch as branch')
                    ->leftJoin('0_debtors_master as d', 'branch.debtor_no', '=', 'd.debtor_no')
                    ->select(
                        DB::raw("concat(debtor_ref, IF(`name` = '', '', concat(' - ', `name`))) as `name`"),
                        'branch.branch_code as id'
                    )
                    ->where('d.debtor_no', $personId);

                if ($slType != SLT_CUST_COMMISSION) {
                    $query->where('branch.receivables_account', $this->account_code);
                }

                $result = $query->first();
                break;
            case PT_SUPPLIER:
                $result = DB::table('0_suppliers as supp')
                    ->select(
                        DB::raw("concat(supp_ref, IF(`supp_name` = '', '', concat(' - ', `supp_name`))) as `name`"),
                        DB::raw("'' as id")
                    )
                    ->where('payable_account', $this->account_code)
                    ->where('supplier_id', $personId)
                    ->first();
                break;
            case PT_EMPLOYEE:
                $result = DB::table('0_employees')
                    ->select(
                        DB::raw("concat(emp_ref, ' - ', `name`) as `name`"),
                        DB::raw("'' as id")
                    )
                    ->where('id', $personId)
                    ->first();
                break;
            case PT_USER:
                $result = DB::table('0_users')
                    ->select(
                        DB::raw("concat(user_id, if(real_name = '', '', concat(' - ', `real_name`))) as `name`"),
                        DB::raw("'' as id")
                    )
                    ->where('id', $personId)
                    ->first();
                break;
            case PT_SUBLEDGER:
                $result = DB::table('0_sub_ledgers')
                    ->select(
                        DB::raw("concat(code, ' - ', `name`) as `name`"),
                        DB::raw("'' as id")
                    )
                    ->where('code', $personId)
                    ->first();
                break;
            case PT_SALESMAN:
                $result = DB::table('0_salesman')
                    ->select('salesman_name as name', DB::raw("'' as id"))
                    ->where('salesman_code', $personId)
                    ->first();
                break;
            case PT_MISC:
                $result = (object)['name' => $personId, 'id' => ''];
                break;
        }

        return $result ? (array) $result : ['name' => '', 'id' => ''];
    }

    /**
     * Get the subaccount name
     *
     * @param string $personId
     * @param int $personType
     * @return string
     */
    public function getSubAccountName($personId, $personType = null)
    {
        return $this->getSubAccountData($personId, $personType)['name'];
    }

    /**
     * Get the list of all subledger accounts
     *
     * @return array
     */
    public static function getSubLedgers()
    {
        $cachedResult = Cache::store('array')->rememberForever('get_subledger_accounts', function () {
            $subledger_accounts = [
                pref('hr.default_salary_payable_account'),
                pref('axispro.emp_commission_payable_act'),
                pref('axispro.customer_commission_payable_act'),
                pref('axispro.supp_comm_receivable_acc'),
                pref('hr.leave_accrual_payable_account'),
                pref('hr.gratuity_payable_account'),
                pref('axispro.sales_commission_payable_act'),
            ];
    
            $emp_sl_accounts = PayElement::whereIn(
                'id',
                array_filter(Arr::only(pref('hr'), Arr::except(subledger_elements(), ['commission_el'])))
            )
                ->pluck('account_code')
                ->filter()
                ->toArray();
    
            $other_accounts = DB::table('0_cust_branch')
                ->select('receivables_account as account')
                ->distinct()
                ->union(
                    DB::table('0_suppliers')
                        ->select('payable_account as account')
                        ->distinct()
                )
                ->union(
                    DB::table('0_sub_ledgers')
                        ->select('ledger_id as account')
                        ->distinct()
                )
                ->pluck('account')
                ->filter()
                ->toArray();
    
            return array_unique(array_merge([], $subledger_accounts, $emp_sl_accounts, $other_accounts));
    
            // Or actual subledger accounts based on actual transactions. But tremendously slow
            // return DB::table('0_gl_trans')
            //     ->select('account')
            //     ->distinct()
            //     ->whereNotNull('personType_id')
            //     ->pluck('account')
            //     ->toArray();
        });
    
        return $cachedResult ?: [];
    }
}