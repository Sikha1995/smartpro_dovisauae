<?php
/**
 * Generate a payment for a customer
 *
 * @param string $customer_id Customer ID
 * @param float $amount Payment amount
 * @param string $tran_date Transaction date
 * @param float $bank_charge Bank charge
 * @param float $rounded_difference Rounded difference
 * @param float $discount Discount amount
 * @param float $commission Commission amount
 * @param int $dim_id Dimension ID
 * @param string $bank_acc Bank account
 * @param string $payment_method Payment method
 * @param string $auth_code Authorization code
 * @param string $comment Comment for the payment
 * @param bool $confirmed Confirmation flag
 * @param bool $json_output JSON output flag
 *
 * @return void
 */
// @throws Exception

use Illuminate\Support\Arr;

$path_to_root = "../ERP";

require_once __DIR__ . "/../ERP/includes/console_session.inc";
require_once __DIR__ . "/../ERP/API/API_Call.php";

$args = parse_input();

try {
    $result = app(API_Call::class)->processPayment($args);
    
    if (array_key_exists('error', $result)) {
        write_output_and_exit($result);
    }

    $output = $args['json_output']
        ? [
            'payment_no' => $result['payment_no'],
            'msg' => "Payment generated successfully. Payment No: {$result['payment_no']}",
        ] : "Payment generated successfully. Payment No: {$result['payment_no']}\n";

    write_output_and_exit($output, false);
} catch (Exception $e) {
    write_output_and_exit($e->getMessage());
}

// ----------------------------------------------------------------------------------------

/**
 * Parse the input arguments and options
 *
 * @return array Parsed arguments
 */
function parse_input() {
    $options = getopt(
        "yj",
        [
            "customer:",
            "amount:",
            "date:",
            "bank-charge:",
            "round-of-amount:",
            "discount:",
            "commission:",
            "bank-account:",
            "dimension-id:",
            "payment-method:",
            "auth-code:",
            "comment:",
            "allocated-invoices:",
            "confirm",
            "json"
        ]
    );

    $args = [
        'customer_id' => $options['customer'] ?? null,
        'amount' => $options['amount'] ?? null,
        'tran_date' => $options['date'] ?? date(DB_DATE_FORMAT),
        'bank_charge' => $options['bank-charge'] ?? 0,
        'rounded_difference' => $options['round-of-amount'] ?? 0,
        'discount' => $options['discount'] ?? 0,
        'commission' => $options['commission'] ?? 0,
        'bank_acc' => $options['bank-account'] ?? null,
        'dim_id' => $options['dimension-id'] ?? 0,
        'payment_method' => $options['payment-method'] ?? '',
        'auth_code' => $options['auth-code'] ?? '',
        'comment' => $options['comment'] ?? '',
        'alloc_invoices' => [],
        'confirmed' => isset($options['y']) || isset($options['confirm']),
        'json_output' => isset($options['j']) || isset($options['json']),
    ];

    if (isset($options['allocated-invoices'])) {
        $args['alloc_invoices'] = json_decode($options['allocated-invoices'], true);
    }

    if (!in_array($args['payment_method'], Arr::except(array_keys(PAYMENT_METHODS), 'Split'))) {
        write_output_and_exit("Invalid payment method: {$args['payment_method']}");
    }

    $result = app(API_Call::class)->validateProcessPaymentInputs($args);

    if (array_key_exists('error', $result)) {
        write_output_and_exit($result);
    }

    if (!$args['confirmed'] && !$args['json_output']) {
        fwrite(STDOUT, "You are about to generate a payment with the following details:\n");
        $options = array_diff_key($args, array_flip(['confirmed', 'json_output', 'alloc_invoices']));
        foreach ($options as $key => $value) {
            if (!empty($value)) {
                $label = ucwords(str_replace('_', ' ', $key));
                fwrite(STDOUT, "    {$label}: {$value}\n");
            }
        }
        
        fwrite(STDOUT, "Are you sure you want to continue? (Y/N)[N]: ");
        $confirm = trim(fgets(STDIN));
        if ($confirm != "Y") {
            echo "Aborting...\n";
            exit();
        }
    }

    return $args;
}

/**
 * Write the output message and exit the script
 *
 * @param mixed $message
 * @param boolean $isError
 * @return void
 */
function write_output_and_exit($message, $isError = true) {
    $message = format_output($message, $isError);

    $exitCode = $isError ? 1 : 0;

    fwrite(STDOUT, $message);
    
    exit($exitCode);
}

/**
 * Format the output message in the required format
 *
 * @param mixed $message
 * @param boolean $isError
 * @return string
 */
function format_output($message, $isError = true) {
    global $args;
    
    if ($args['json_output']) {
        if (!is_array($message)) {
            $message = $isError ? ['error' => $message] : ['msg' => $message];
        }

        if (!isset($message['status'])) {
            $message['status'] = $isError ? 'ERROR' : 'OK';
        }
    } else {
        if (is_array($message)) {
            $o = '';
            foreach ($message as $key => $value) {
                $o .= "{$key}: {$value}\n";
            }
            $message = $o;
        } else {
            if ($isError) {
                $message = "ERROR: {$message}";
            }
        }
    }
    
    return is_array($message) ? json_encode($message) : $message;
}