<?php
namespace App\Services;

use App\Models\OutlookAdToken;
use Illuminate\Support\Facades\Http;

class TeamsService
{
    protected $tenantId;
    protected $clientId;
    protected $clientSecret;
    private $outlookAdToken;
    private $chatId;
    private $accessToken;




    public function __construct()
    {
        $this->tenantId = env('AZURE_TENANT_ID');
        $this->clientId = env('AZURE_CLIENT_ID');
        $this->clientSecret = env('AZURE_CLIENT_SECRET');
    }

    // Get OAuth2 token
    public function getAccessToken()
    {
        if ($this->isExpired()) {
        $response = Http::asForm()->post("https://login.microsoftonline.com/{$this->tenantId}/oauth2/v2.0/token", [
            'grant_type' => 'client_credentials',
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'scope' => 'https://graph.microsoft.com/.default',
        ]);
        // dd($response->json());
        $this->outlookAdToken = OutlookAdToken::updateOrCreate(
           ['tenant_id' => $this->tenantId] ,
            [
            'access_token' => $response->json()['access_token'],
            'refresh_token' => "ff",
            'expires_in' => now()->addSecond($response->json()['expires_in']),
            'token_type' => $response->json()['token_type'],
            'scope' => "ll",
            'tenant_id' => $this->tenantId,
        ]);
        // dd($response->json());

        return $response->json()['access_token'] ?? null;
        }
        return $this->outlookAdToken->access_token;
    }

    public function getTenantId()
    {
        return $this->tenantId;
    }



    public function isExpired(){
      $this->outlookAdToken = OutlookAdToken::where('tenant_id', $this->tenantId)->first();
      if($this->outlookAdToken == null){
        return true;
      }

      if ($this->outlookAdToken->expires_in > now()) {
        return true;
      }
      return false;

    }

    private function me(){
        // GET https://graph.microsoft.com/v1.0/me
        //GET https://graph.microsoft.com/v1.0/me Authorization: Bearer {delegated_access_token}
        $response = Http::withToken($this->getAccessToken())
        ->get("https://graph.microsoft.com/v1.0/me");
        return $response->json();
    }

    private function getChatId($userId){
        if ($this->accessToken == null) {
            $this->accessToken = $this->getAccessToken();
        }

        $chat = Http::withToken($this->accessToken)
            ->post("https://graph.microsoft.com/v1.0/chats", [
                "chatType" => "oneOnOne",
                "members" => [
                    [
                        "@odata.type" => "#microsoft.graph.aadUserConversationMember",
                        "roles" => ["owner"],
                        "user@odata.bind" =>
                            // "https://graph.microsoft.com/v1.0/users/{APP_USER_ID}"
                            // "https://graph.microsoft.com/v1.0/users/".$this->me()['id']
                            "https://graph.microsoft.com/v1.0/users/".$this->getUserId("ehtesham@sparrowhost.in")
                    ],
                    [
                        "@odata.type" => "#microsoft.graph.aadUserConversationMember",
                        "roles" => ["owner"],
                        "user@odata.bind" =>
                            "https://graph.microsoft.com/v1.0/users/$userId"
                    ]
                ]
            ]);
            $chat = $chat->json();
            // dd($chat->json());
        // $chat = $chat->json(
        $this->chatId = $chat['id'];
        return $this->chatId;
    }

    private function getUserId($email = null){
          $email = urlencode($email);
        $user = Http::withToken($this->getAccessToken())
        // ->get("https://graph.microsoft.com/v1.0/users/john.doe@company.com");
        // ->get("https://graph.microsoft.com/v1.0/users");
        ->get("https://graph.microsoft.com/v1.0/users/$email");
        // dd($user);
        $user = $user->json();
        // dd($user);
        return $user['id'];
    }

    public function sendMessage($message=null){
        $this->accessToken = $this->getAccessToken();
        // echo $this->accessToken;
// exit;
        $userId = $this->getUserId("faisal@sparrowhost.in");
        // dd($userId);


        $chatId = $this->getChatId($userId);
        // dd($chatId);

       $abc = Http::withToken(session('graph_token'))
        ->post("https://graph.microsoft.com/v1.0/chats/$chatId/messages", [
            "body" => [
                "contentType" => "html",
                "content" => "🚨 <b>Important Notice</b><br>Your report is ready."
            ]
        ]);

        dd($abc);
        dd($abc->json());
    }


}
