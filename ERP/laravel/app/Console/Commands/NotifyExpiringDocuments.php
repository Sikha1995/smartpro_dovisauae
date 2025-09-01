<?php

namespace App\Console\Commands;
use App\Models\Dms\CustomerRelationships;
use App\Notifications\SmartProNotification;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class NotifyExpiringDocuments extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'schedule:notify_expiry_documents';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'saving notification for expiry documents';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        $today = Carbon::today()->toDateString();

        $documents = DB::table('0_dms_documents as docs')
            ->join('0_dms_document_types as dt', 'dt.id', '=', 'docs.doc_type')
            ->select('docs.*', 'dt.notify_before', 'dt.notify_before_unit','dt.name as doc_type_name')
            ->whereDate('docs.expires_on', '>=', $today)
            ->whereRaw("
                CASE 
                    WHEN dt.notify_before_unit = 'day' THEN docs.expires_on < DATE_ADD(?, INTERVAL dt.notify_before DAY)
                    WHEN dt.notify_before_unit = 'week' THEN docs.expires_on < DATE_ADD(?, INTERVAL dt.notify_before WEEK)
                    WHEN dt.notify_before_unit = 'month' THEN docs.expires_on < DATE_ADD(?, INTERVAL dt.notify_before MONTH)
                    ELSE FALSE
                END
            ", [$today, $today, $today])
            ->get();
            
        foreach ($documents as $doc) {
            $customer = CustomerRelationships::find($doc->relation_id);
            if ($customer) {
                $this->sendExpiryNotification($customer, $doc, $customer);
                // Notify hierarchical parents
                $parentIds = array_filter(explode(',', $customer->hierarchy_parent_ids));
                foreach ($parentIds as $parentId) {
                    $parentCustomer = CustomerRelationships::find(trim($parentId));
                    if ($parentCustomer) {
                        $this->sendExpiryNotification($parentCustomer, $doc, $customer);
                    }
                } 
            }
        }
    } 
    private function sendExpiryNotification($customer, $doc, $originalCustomer)
    {
        $title = 'Document Expiry Alert';
        $desc = "Document '{$doc->reference}' is expiring on {$doc->expires_on}";

        $customer->notify(new SmartProNotification(
            $title,
            $desc,
            $doc->reference,
            [
                'expires_on' => $doc->expires_on,
                'doc_id' => $doc->id,
                'doc_type_id' => $doc->doc_type,
                'document_type' => $doc->doc_type_name,
                'relation_id'     => $originalCustomer->id,
                'relation_name'   => $originalCustomer->name
            ],
            'DocumentExpiry'
        ));
    }  
}
