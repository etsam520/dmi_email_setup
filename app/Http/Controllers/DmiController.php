<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DmiController extends Controller
{

    
    public function sendMailTest(){
        $mailService = app(\App\Services\TeamsServiceEmail::class);

        // $to = "testing@Simuphish.com";
        $to = "mdehtesham520@gmail.com";
        $from = "test@securitynotice.org";
        // $mailService->sendMail(
        //     $from,
        //     $to,
        //     'Tenant Email',
        //     '<h1>Multi Tenant Mail</h1>'
        // );
        $mailService->sendDmiMail(
            $to,
            'Tenant Email',
            '<h1>Multi Tenant Mail</h1>'
        );

        // $mailService->sendMailOnBehalf(
        //     'faisal@sparrowhost.in',   // transport mailbox
        //     'ehtesham@sparrowhost.in',    // visible From
        //     'mdehtesham520@gmail.com',
        //     'Test Subject',
        //     '<h1>Test Body</h1>'
        // );
    }
}
