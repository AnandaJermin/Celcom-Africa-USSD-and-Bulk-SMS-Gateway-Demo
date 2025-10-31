<?php

class Utility
{
    //
    //DATABASE CONFIGS
    const dbname = "";
    const username = "";
    const password = "";
    const hostname = "";


    // MESSAGING CONFIGS
    const partnerID = "A PARTNER ID"; 
    const apikey = "AN API KEY";
    const senderid = "A SENDER NAME";
    const url = "https://isms.celcomafrica.com/api/services/sendsms/";


    // MPESA CONFIGS
    const PAYBILL = "********";
    const PassKey = "**************************************************************";
    const CONSUMERKEY = "*******************************";
    const CONSUMERSECRET = "***************";

    function createDBConnection(){

        //Set the pdo connection object for this class 
        $dsn = "mysql:dbname=" . self::dbname . ";host=" . self::hostname;
        $pdo = new PDO($dsn, self::username, self::password);

        return $pdo;

    }

    function saveInput($input, $sessionId)
    {
        $pdo = $this->createDBConnection();

        $insertSQL = "UPDATE ussd_inbox SET message = concat(message, '|','$input') WHERE session_id = '$sessionId' LIMIT 1";
        
        $stmt = $pdo->prepare($insertSQL);
        $stmt->execute();
    }

    function setTemplevel($sessionId, $templevel){
        $pdo = $this->createDBConnection();

        $updateSQL = "UPDATE ussd_inbox SET temp_level = '$templevel' WHERE session_id = '$sessionId'";
        //
        error_log($updateSQL);
        $stmt = $pdo->prepare($updateSQL);
        $stmt->execute();
    
    }

    function getTemplevel($sessionId){
        $pdo = $this->createDBConnection();

        $selectSQL = "SELECT temp_level FROM ussd_inbox WHERE session_id = '$sessionId'";
        //
        error_log($selectSQL);
        $stmt = $pdo->prepare($selectSQL);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_BOTH);

        return $result[0];
    }
    function createSession($sessionId, $MSISDN, $shortcode)
    {
        $pdo = $this->createDBConnection();

        $insertSQL = "INSERT INTO ussd_inbox (session_id, msisdn, shortcode, message) VALUES ('$sessionId', '$MSISDN', '$shortcode', '$shortcode')";
    
        $stmt = $pdo->prepare($insertSQL);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_BOTH);
        return $result[0];
    }


    function writeTokenToFile($paybill, $token) {
        
        $the_file = __DIR__ . "/tokens/$paybill.token";
        //create the file
        if ($fo = fopen($the_file, 'w')) {
            fwrite($fo, json_encode($token));
            fclose($fo);
        } else {
            $this->logger("ERROR", "[$paybill] failed to write to file");
        }
    }

    function getTokenFromFile($paybill) {
        $token_r = array();
        //check token in temp file
        $the_file = __DIR__ . "/tokens/$paybill.token";
        //CHECK if file exists
        if (file_exists($the_file)) {
            //read it
            if ($myFileLink = fopen($the_file, 'r')) {
                $myFileContents = fread($myFileLink, filesize($the_file));
                $token_s = $myFileContents;
                fclose($myFileLink);
                $token_r = json_decode($token_s, true);
            } else {
                $this->logger("ERROR", "[$paybill] cannot open file for reading");
            }
        }
        return $token_r;
    }

    function generateToken($paybill)
    {
        //check in file
        $token_r = $this->getTokenFromFile($paybill);
        if (!empty($token_r)) {
            $expiry_date_f = $token_r['expiry_date'];
            if ($expiry_date_f >= time()) {
                $this->logger("DEBUG", "[$paybill] file token ok... " . $token_r['access_token']);
                return $token_r['access_token'];
            }
        }

        $grant_type = 'client_credentials';
        $Authorization = 'Basic ' . base64_encode(self::CONSUMERKEY . ':' . self::CONSUMERSECRET);
        $url = "https://api.safaricom.co.ke/oauth/v1/generate?grant_type=$grant_type"; //Live

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, trim($url));

        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Accept:*/*', 'Accept-Encoding:gzip', 'Accept-Language:en-GB', 'Authorization:' . $Authorization));
        curl_setopt($ch, CURLOPT_HEADER, 0);

        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 30);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        $return = curl_exec($ch);
        //echo $return;

        curl_close($ch);

        //extract result
        if (!$return) {
            return "FALSE";
        } else {
            $return_x = json_decode($return);
            $access_token = $return_x->access_token;
            $expires_in = $return_x->expires_in;
            $expiry_date = time() + ($expires_in - '5');
            $token_r = array('access_token' => $access_token, 'expires_in' => $expires_in, 'expiry_date' => $expiry_date);
            $this->writeTokenToFile($paybill, $token_r);
            return $access_token;
        }
    }


    function createSTKPush($MSISDN, $AMOUNT, $TRANSACTIONID, $messagetocustomer = "")
    {

        $pdo = $this->createDBConnection() ;

        $gen_token_ = $this->generateToken(self::PAYBILL);
        $access_token = trim($gen_token_);

        $url = 'https://api.safaricom.co.ke/mpesa/stkpush/v1/processrequest';
        $Timestamp = date('YmdHis');

        //base64.encode(Shortcode:Passkey:Timestamp)
        $Password = base64_encode(string: self::PAYBILL . '' . self::PassKey . '' . $Timestamp);

        //TODO ADD A CALLBACK URL
        $requestBody = '{    
            "BusinessShortCode": "' . self::PAYBILL . '",    
            "Password": "' . $Password . '",    
            "Timestamp":"' . $Timestamp . '",    
            "TransactionType": "CustomerBuyGoodsOnline",    
            "Amount": "' . $AMOUNT . '",    
            "PartyA":"' . $MSISDN . '",    
            "PartyB":"' . self::PAYBILL . '",    
            "PhoneNumber":"' . $MSISDN . '",    
            "CallBackURL": "https://path/payments/",    
            "AccountReference":"' . $TRANSACTIONID . '",    
            "TransactionDesc":"Payment for Transaction ' . $TRANSACTIONID . '"
         }';

        $URL = "https://api.safaricom.co.ke/mpesa/stkpush/v1/processrequest";

        $ch = curl_init($URL);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type:application/json', 'Authorization:Bearer ' . $access_token));
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_ENCODING, 'UTF-8');
        curl_setopt($ch, CURLOPT_POSTFIELDS, "$requestBody");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        $output = curl_exec($ch);
        curl_close($ch);

        // Decode the JSON data
        $data = json_decode($output, true);

        // Extract the CheckoutRequestID
        $checkoutRequestId = $data['CheckoutRequestID'];


        if (isset($checkoutRequestId)) {

            //update TRANSACTIONID

            $stmt = $pdo->prepare("UPDATE `transaction` SET payment_request_id = :checkoutRequestId WHERE id = :transactionId");
            $stmt->bindParam(":checkoutRequestId", $checkoutRequestId, PDO::PARAM_STR);
            $stmt->bindParam(":transactionId", $TRANSACTIONID, PDO::PARAM_INT);

            if ($stmt->execute()) {
                // Return true to indicate successful update
                $this->logger("DEBUG", "Success update transaction $TRANSACTIONID with Payment Request ID $checkoutRequestId: " . $output);
                return true;
            } else {
                // Log the error and return false on update failure
                $this->logger("ERROR", "Failed to update transaction $TRANSACTIONID with Payment Request ID $checkoutRequestId: " . implode(", ", $stmt->errorInfo()));
                return false;
            }
        } else {
            //alert customer
            $this->logger("ERROR", "Failed to update transaction $TRANSACTIONID with: " . $output);
            $messagetocustomer = "Mpesa is currently facing delays. Please pay Ksh. $AMOUNT to MPESA Till 4111502 to confirm your purchase.";
            $this->sendSMS($MSISDN, $messagetocustomer);
        }
    }

    function createTransaction($msisdn, $amount, $description)
    {
        $pdo = $this->createDBConnection();

        $insertSQL = "INSERT INTO `transaction` (msisdn, amount, description) 
                        VALUES 
                      ('$msisdn', '$amount', '$description')
                      ";
    
        $stmt = $pdo->prepare($insertSQL);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_BOTH);
        return $result[0];
    }

    function sendSMS($msisdn,  $message)
    {

        $message = urlencode($message);

        $reqUrl = self::url . "?apikey=" . self::apikey . "&partnerID=" . self::partnerID . "&shortcode=" . self::senderid . "&mobile=$msisdn&message=$message";

        return file_get_contents($reqUrl);

    }

    function logger($type, $message)
    {
        $error_message = "$type:" . $message;
        error_log('[' . date("F j, Y, g:i a e O") . ']' . $error_message . "<br /> \n");
    }
}
