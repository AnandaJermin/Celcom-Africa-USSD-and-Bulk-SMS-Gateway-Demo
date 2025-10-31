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
$lastInput = $inputArray [sizeof($inputArray) - 1]; //if on a shared ussd, the initial input will be the identifier of the shared code. e.g *415*33# .. this input will be 33

//this is the entry point
if ($lastInput == "815#" || $lastInput == "00") { 
    $response = "CON Welcome to Green Fields Investment Services. Please select an option\n1.Register\n2.Support"; //note the NEW LINE \n
    $templevel = "MainMenuResponse";
    $utility->setTemplevel($SESSIONID, $templevel);
} else {

    //Manage all other sub menues
    $CurrentLevel = $utility->getTemplevel($SESSIONID);

    switch ($CurrentLevel){
        case "MainMenuResponse":
            
            if ($lastInput == "1") {
                //Register option
                //Input validation and business logic can go here
                $response = "CON Please enter your name below\n\n00: Back to Main Menu";
                $templevel = "RegisterResponse";
                $utility->setTemplevel($SESSIONID, $templevel);
            } elseif ($lastInput == "2") {
                //Support contact request
                $response = "END Contact our support on the following numbers 254712345678, 254023456789.";
            }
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

?>
