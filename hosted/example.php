<?php

require_once("../utility.php");

$utility = new Utility();

//Get the variables from the USSD gateway
$SESSIONID = $_GET["SESSIONID"];
$USSDCODE = rawurldecode($_GET["USSDCODE"]);
$MSISDN = $_GET["MSISDN"];
$INPUT = rawurldecode($_GET["INPUT"]);

//INPUT can be 33 or 33*2*Jermin etc depending on level where the user is in the session
//Note that this can be used together with the session id to know which level the user is so that you can display a different menu

$inputArray = explode("*", $INPUT); //the last value after * is what the user entered last
$lastInput = $inputArray[sizeof($inputArray) - 1]; //if on a shared ussd, the initial input will be the identifier of the shared code. e.g *415*33# .. this input will be 33

//this is the entry point
if ($lastInput == "265#" || $lastInput == "00") {
    if ($lastInput != "00") {
        $utility->createSession($SESSIONID, $MSISDN, $USSDCODE);
    }
    //Entry Main Menu
    $response = "CON Welcome to SmartPhone Lipa Pole Pole Services. Please select an option\n1.Register and Buy\n2.Support"; //note the NEW LINE \n
    $templevel = "MainMenuResponse";
    $utility->setTemplevel($SESSIONID, $templevel);
} else {

    //Manage all other sub menues
    $CurrentLevel = $utility->getTemplevel($SESSIONID);

    switch ($CurrentLevel) {
        case "MainMenuResponse":

            if ($lastInput == "1") {
                //Register option
                //Input validation and business logic can go here
                $response = "CON Please enter your name below\n\n00: Back to Main Menu";
                $templevel = "RegisterNameResponse";
                $utility->saveInput($lastInput, $SESSIONID);
                $utility->setTemplevel($SESSIONID, $templevel);
            } elseif ($lastInput == "2") {
                //Support contact request
                $utility->saveInput($lastInput, $SESSIONID);
                $response = "END Contact our support on the following numbers 2547xxxxxxx, 25402xxxxx.";
            }
            break;
        case "RegisterNameResponse":
            //Register option
            //Input validation and business logic can go here
            $response = "CON Please enter your National ID below\n\n00: Back to Main Menu";
            $templevel = "RegisterNationalIDResponse";
            $utility->saveInput($lastInput, $SESSIONID);
            $utility->setTemplevel($SESSIONID, $templevel);
            break;
        case "RegisterNationalIDResponse":
            //Register option
            //Input validation and business logic can go here
            $response = "CON Please select your company below\n\n1. Ukeli Security\n2. ABC Solutions\n3. XYZ Corp\n\n00: Back to Main Menu";
            $templevel = "RegisterCompanyResponse";
            $utility->saveInput($lastInput, $SESSIONID);
            $utility->setTemplevel($SESSIONID, $templevel);
            break;
        case "RegisterCompanyResponse":
            //Register option
            //Input validation and business logic can go here
            $response = "CON Please select the device to buy below\n\n1. Samsung A23\n2. Infinix Hot 9\n3. Tecno Camon 4\n\n00: Back to Main Menu";
            $templevel = "RegisterDeviceResponse";
            $utility->saveInput($lastInput, $SESSIONID);
            $utility->setTemplevel($SESSIONID, $templevel);
            break;
        case "RegisterDeviceResponse":
            $amount = 500;
            $DeviceName = "";
            switch ($lastInput) {
                case "1": 
                    // Samsung A23 selected
                    $amount = 800;
                    $DeviceName = "Samsung A23";
                    break;
                case "2":
                    // Infinix Hot 9 selected
                    $amount = 400;
                    $DeviceName = "Infinix Hot 9";
                    break;
                case "3":
                    // Tecno Camon 4 selected
                    $amount = 500;
                    $DeviceName = "Tecno Camon 4";
                    break;
            }
            //Register option
            //Input validation and business logic can go here
            $response = "END You have selected $DeviceName. Please pay Ksh $amount on Mpesa STK to complete your purchase.";
            $templevel = "RegisterPurchaseResponse";
            $utility->saveInput($lastInput, $SESSIONID);
            $utility->setTemplevel($SESSIONID, $templevel);
            //create transaction
            $transactionID = $utility->createTransaction($MSISDN, $amount, $DeviceName);
            //initiate Mpesa STK Push
            $utility->createSTKPush($amount, $MSISDN, $transactionID);
            break;
        case "RegisterResponse":
            $response = "END Thank you for registering. We shall call you back for further information.\n\nWe value you!";
            break;
        default:
            $response = "END This option has not been implemented yet. Please try again later.";
    }
}

//print out the response
header('Content-type: text/plain');
echo $response;
