<?php
namespace App\Services;

use App\Models\OutlookAdToken;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;


class TeamsServiceEmail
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
        $response = Http::withToken(session('graph_token'))
        ->get("https://graph.microsoft.com/v1.0/me");
        return $response->json();
    }

    public function sendMail( $from, $to, $subject, $body)
    {
        // $token = $this->getAccessToken(
        //     $company->tenant_id,
        //     $company->client_id,
        //     $company->client_secret
        // );
        $token = $this->getAccessToken();

        $pp = Http::withToken($token)
            ->post("https://graph.microsoft.com/v1.0/users/{$from}/sendMail", [
                "message" => [
                    "subject" => $subject,
                    "body" => [
                        "contentType" => "HTML",
                        "content" => $body
                    ],
                    "toRecipients" => [
                        [
                            "emailAddress" => [
                                "address" => $to
                            ]
                        ]
                    ],
                    // "internetMessageHeaders" => [
                    //     [
                    //         "name" => "X-Sparrohost-Phising",
                    //         "value" => Str::random(8)
                    //     ]
                    // ]
                    "singleValueExtendedProperties" => [
                        [
                            "id" => "String {00020386-0000-0000-C000-000000000046} Name X-Sparrohost-Phising",
                            "value" => Str::random(8)
                        ]
                    ]
                ],
                // "saveToSentItems" => true
            ]);
        dd($pp->json());
    }


    public function sendDmiMail($to, $subject, $body)
    {
       $m  = Mail::send([], [], function ($message) use ($to, $subject, $body) {
            $message->to($to)
                ->from('test@securitynotice.org', 'Security Notice')
                ->subject($subject)
                ->html($body);

            // Custom header like CanIPhish
            $message->getHeaders()->addTextHeader(
                'X-CanIPhish',
                uniqid('dmi-', true)
            );
        });
        dd($m);
    }

    public function sendMailOnBehalf($transportUser, $fromUser, $to, $subject, $body)
    {
        $token = $this->getAccessToken();

        $response = Http::withToken($token)
            ->post("https://graph.microsoft.com/v1.0/users/{$transportUser}/sendMail", [
                "message" => [
                    "subject" => $subject,
                    "body" => [
                        "contentType" => "HTML",
                        "content" => $body
                    ],
                    "from" => [
                        "emailAddress" => [
                            "address" => $fromUser
                        ]
                    ],
                    "toRecipients" => [
                        [
                            "emailAddress" => [
                                "address" => $to
                            ]
                        ]
                    ]
                ],
                "saveToSentItems" => true
            ]);
        dd($response->json());
        return $response->json();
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
        dd($abc->json());
    }


}
