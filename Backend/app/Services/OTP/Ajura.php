<?php

namespace App\Services\OTP;

use App\Contracts\SendSms;

class Ajura implements SendSms{
    public function send($to, $from, $text, $template_id)
    {

       $api_key =  'fb92685116aac8b9'; //env("AJURA_KEY"); //put ssl provided api_token here
        $api_secret = 'e61afd2c';
        $callerID = '1234'; //env("AJURA_SECRET"); // put ssl provided sid here
        $text = $text; // put your message content here
        $to = $to; // put the recipient's mobile number here

        $url = "https://smpp.revesms.com:7790/sendtext?apikey=" . urlencode($api_key) .
            "&secretkey=" . urlencode($api_secret) .
            "&callerID=" . urlencode($callerID) .
            "&toUser=" . urlencode($to) .
            "&messageContent=" . urlencode($text);

        $ch = curl_init(); // Initialize cURL
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_SSL_CIPHER_LIST, 'ECDHE+AESGCM:ECDHE+CHACHA20:DH+AESGCM:DH+CHACHA20');
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "GET");
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            'accept:application/json'
        ));
        $response = curl_exec($ch);
        curl_close($ch);

        return $response;



    }
}
