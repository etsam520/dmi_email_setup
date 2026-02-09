<?php

namespace App\Http\Controllers;

use App\Services\TeamServiceMessageing;
use App\Services\TeamsService;
use Illuminate\Http\Request;
use TheNetworg\OAuth2\Client\Provider\Azure;

class TeamsController extends Controller
{
    public function redirectToProvider() {
        $provider = new Azure([
            'clientId'               => env('AZURE_CLIENT_ID'),
            'clientSecret'           => env('AZURE_CLIENT_SECRET'),
            'redirectUri'            => "http://localhost:8000/auth/get-access-token",
            'tenant'                 => env('AZURE_TENANT_ID'),
            'defaultEndPointVersion' => Azure::ENDPOINT_VERSION_2_0, // 👈 important
        ]);

        $authUrl = $provider->getAuthorizationUrl([
            // 'scope' => 'openid profile offline_access User.Read Chat.ReadWrite Chat.Create'
            'scope' => 'openid profile offline_access User.Read Chat.ReadWrite Chat.ReadWrite.All ChannelMessage.Send Chat.Create'
        ]);
        session(['oauth2state' => $provider->getState()]);
        return redirect($authUrl);
    }



    public function getAccessToken(Request $request){
        // composer require thenetworg/oauth2-azure

        $provider = new Azure([
            'clientId'               => env('AZURE_CLIENT_ID'),
            'clientSecret'           => env('AZURE_CLIENT_SECRET'),
            'redirectUri'            => "http://localhost:8000/auth/get-access-token",
            'tenant'                 => env('AZURE_TENANT_ID'),
            'defaultEndPointVersion' => Azure::ENDPOINT_VERSION_2_0, // 👈 important
        ]);

        if (!$request->has('code')) {
            return redirect('/auth/login');
        }
        $token = $provider->getAccessToken('authorization_code',[
            'code' => $request->get('code'),
            'scope' => 'Chat.ReadWrite Chat.ReadWrite.All ChannelMessage.Send User.Read'
        ]);
        // Store token in session or DB
        // echo $token->getToken();exit;
        session(['graph_token' => $token->getToken()]);
        return redirect('/dashboard');

    }

    public function getUsers(){
        $teamsService = new TeamServiceMessageing();
        return $teamsService->getUsers();
    }

    public function sendMessageTest(Request $request){
        $teamsService = new TeamsService();
        // $accessToken = $teamsService->getAccessToken();
        return $teamsService->sendMessage();
        // return $accessToken;
    }

     public function sendMessage(Request $request){
        $userId = $request->get('userId');
        $message = $request->get('message');
        // dd([$userId, $message]);
        $teamsService = new TeamServiceMessageing();

        // $accessToken = $teamsService->getAccessToken();
        if($teamsService->sendMessage($userId, $message)){

         return response()->json([
             'success' => true,
             'message' => 'Message sent successfully',
         ],200);
         }else{
            return response()->json([
                'success' => false,
                'message' => 'Message not sent',
            ],500);
         }

        // return $accessToken;
    }


}
