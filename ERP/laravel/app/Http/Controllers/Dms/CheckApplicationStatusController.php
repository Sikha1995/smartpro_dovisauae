<?php

namespace App\Http\Controllers\Dms;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use GuzzleHttp\Client;
use GuzzleHttp\Cookie\CookieJar;


class CheckApplicationStatusController extends Controller
{
    public function index(){
        return view('sales.checkstatus.index');
    }
    

    public function checkStatus(Request $request)
    {
        $inputData = $request->input('inputData');
        $inquiryCode = request('inquiryCode');
        $jar = new CookieJar();
        $client = new Client([
            'cookies' => $jar,  // Enable cookies handling
            'headers' => [
                 'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome Safari',
                 'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                 'Accept-Language' => 'en-US,en;q=0.5',
            ]
        ]);

        try {
            // Step 1: GET request to fetch initial form & tokens
            $response = $client->get('https://inquiry.mohre.gov.ae/');
            $body = (string) $response->getBody();

            // Step 2: Parse tokens from HTML body
            $tokens = $this->parseTokens($body);

            if (!$tokens['__RequestVerificationToken'] || !$tokens['OTP'] || !$tokens['OTPURL']) {
                return response()->json(['error' => 'Failed to extract tokens from MOHRE page'], 500);
            }

            // Step 3: POST request with tokens + inputData
            $postResponse = $client->post('https://inquiry.mohre.gov.ae/TransactionInquiry/OnProtectData', [
                'form_params' => [
                    'inquiryCode' => $inquiryCode,
                    'InputData' => $inputData,
                    'OTP' => $tokens['OTP'],
                    'OTPURL' => $tokens['OTPURL'],
                    '__RequestVerificationToken' => $tokens['__RequestVerificationToken'],
                    'InputOTP' => $tokens['OTP'],
                    'InputLanguge' => 'en',
                    'Emirates' => '000000001',
                ],
                'headers' => [
                    'Referer' => 'https://inquiry.mohre.gov.ae/TransactionInquiry',
                ]
            ]);

            $result = (string) $postResponse->getBody();

            // Step 4: Return raw HTML to frontend
            return response($result, 200)->header('Content-Type', 'text/html');

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Request failed',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    private function parseTokens(string $html)
    {
        libxml_use_internal_errors(true);
        $dom = new \DOMDocument();
        $dom->loadHTML($html);
        libxml_clear_errors();

        $xpath = new \DOMXPath($dom);

        $getInputValue = function ($name) use ($xpath) {
            $input = $xpath->query("//input[@name='$name']");
            return $input->length ? $input->item(0)->getAttribute('value') : null;
        };

        return [
            '__RequestVerificationToken' => $getInputValue('__RequestVerificationToken'),
            'OTP' => $getInputValue('OTP'),
            'OTPURL' => $getInputValue('OTPURL'),
        ];
    }


}

