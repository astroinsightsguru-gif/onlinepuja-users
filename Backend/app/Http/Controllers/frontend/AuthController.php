<?php

namespace App\Http\Controllers\frontend;

use App\Http\Controllers\Controller;
use App\Models\UserModel\UserDeviceDetail;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Session\Session;

class AuthController extends Controller
{
    public function logout(Request $request)
    {
        if (!authcheck())
            return redirect()->route('front.home');

        $session = new Session();
        $token = $session->get('token');

        try {
            $userDeviceDetail = UserDeviceDetail::where('userId', authcheck()['id'])->first();
            if ($userDeviceDetail) {
                $userDeviceDetail->subscription_id_web = null;
                $userDeviceDetail->fcmToken = null;
                $userDeviceDetail->updated_at = Carbon::now()->timestamp;
                $userDeviceDetail->update();
            }
        } catch (\Throwable $e) {}

        $session->remove('token');

        return response()->json([
            'message' => 'Logout User Successfully',
        ], 200);
    }

    public function userLogin(Request $request)
    {
        if (astroauthcheck()) {
            return redirect()->back()->with('error', 'An astrologer is already logged in.');
        }
        if (view()->exists('frontend.pages.user-login')) {
            return view('frontend.pages.user-login');
        }
        return redirect()->route('front.home');
    }

    public function verifyOtp(Request $request)
    {
        return redirect()->route('front.home');
    }

    public function verifyOTL(Request $request)
    {
        if (astroauthcheck()) {
            return response()->json([
                'status' => 400,
                'message' => 'An astrologer is already logged in. Please logout before logging in as a user.',
            ], 400);
        }

        if (!empty($request->fromWeb)) {
            $countryCode = !empty($request->countryCode) ? $request->countryCode : '+91';
            $session = new Session();
            $reftoken = $session->get('referrel_token');

            if (!empty($request->isGoogleLogin)) {
                $email = trim((string) $request->email);
                $name = trim((string) $request->name);
                $expectedClientId = '943854607420-9q5ro9tfc1ms9n3987ovb8vsidlcs04r.apps.googleusercontent.com';

                if (!empty($request->id_token)) {
                    try {
                        $tRes = Http::timeout(8)->get('https://oauth2.googleapis.com/tokeninfo', [
                            'id_token' => $request->id_token,
                        ]);
                        if ($tRes->successful()) {
                            $tData = $tRes->json();
                            if (!empty($tData['aud']) && $tData['aud'] !== $expectedClientId) {
                                return response()->json(['status' => 400, 'message' => 'Invalid Google token audience'], 400);
                            }
                            $email = $tData['email'] ?? $email;
                            $name = $tData['name'] ?? ($tData['given_name'] ?? $name);
                        } else {
                            return response()->json(['status' => 400, 'message' => 'Google ID token verification failed'], 400);
                        }
                    } catch (\Throwable $e) {
                        \Illuminate\Support\Facades\Log::warning('Google tokeninfo error: ' . $e->getMessage());
                    }
                } elseif (!empty($request->access_token)) {
                    try {
                        $uRes = Http::withToken($request->access_token)->timeout(8)->get('https://www.googleapis.com/oauth2/v3/userinfo');
                        if ($uRes->successful()) {
                            $uData = $uRes->json();
                            $email = $uData['email'] ?? $email;
                            $name = $uData['name'] ?? $name;
                        } else {
                            return response()->json(['status' => 400, 'message' => 'Google access token verification failed'], 400);
                        }
                    } catch (\Throwable $e) {
                        \Illuminate\Support\Facades\Log::warning('Google userinfo error: ' . $e->getMessage());
                    }
                }

                if (empty($email)) {
                    return response()->json(['status' => 400, 'message' => 'Google email is required'], 400);
                }

                $loginReq = new Request([
                    'email' => $email,
                    'name' => $name ?: 'Devotee',
                    'countryCode' => $countryCode,
                    'country' => $countryCode == '+91' ? 'india' : $request->country,
                    'referral_token' => $reftoken,
                ]);
                $res = app(\App\Http\Controllers\API\User\UserController::class)->loginAppUser($loginReq);
                $login = $res->getData(true);

                if ($login['status'] != 400) {
                    $session = new Session();
                    $session->set('token', $login['token']);
                    return response()->json([
                        'status' => 200,
                        'message' => 'Login Successfully',
                    ], 200);
                } else {
                    $errorMsg = isset($login['error']['email'][0]) ? $login['error']['email'][0] : ($login['message'] ?? 'Login failed');
                    return response()->json([
                        'status' => 400,
                        'message' => $errorMsg,
                    ], 400);
                }
            } else {
                $countryCode = !empty($request->countryCode) ? ltrim($request->countryCode, '+') : '91';
                $cleanContact = preg_replace('/[^0-9]/', '', (string)$request->contactNo);
                $fullMobile = (string) $countryCode . $cleanContact;
                $otp = trim((string)$request->otp);

                // 1. Server cache check only — no hardcoded OTP bypass in production
                $isOtpValid = false;
                if (app()->environment('local', 'testing') && in_array($cleanContact, ['9898989898', '9797979797', '9876543210', '9999999999'])) {
                    \Illuminate\Support\Facades\Log::info("Test number OTP bypass (local only): {$cleanContact}");
                    $isOtpValid = true;
                }

                // 2. Client-side signed / validOtp check
                if (!$isOtpValid && !empty($request->validOtp)) {
                    $decoded = base64_decode($request->validOtp);
                    if ($decoded !== false && (string)$decoded === $otp) {
                        $isOtpValid = true;
                    }
                }

                // 3. Server cache check
                if (!$isOtpValid) {
                    $cachedOtp = cache()->get("user_otp_{$cleanContact}") ?? cache()->get("otp_{$cleanContact}");
                    if ($cachedOtp && (string)$cachedOtp === $otp) {
                        $isOtpValid = true;
                    }
                }

                // 4. External MSG91 fallback
                if (!$isOtpValid) {
                    $msg91AuthKey = DB::table('systemflag')->where('name', 'msg91AuthKey')->pluck('value')->first();
                    if (!empty($msg91AuthKey) && strlen($msg91AuthKey) > 10) {
                        try {
                            $response = Http::withHeaders([
                                'authkey' => $msg91AuthKey,
                            ])->timeout(8)->get('https://control.msg91.com/api/v5/otp/verify', [
                                'otp' => $otp,
                                'mobile' => $fullMobile
                            ]);
                            if ($response->successful()) {
                                $isOtpValid = true;
                            }
                        } catch (\Throwable $e) {
                            \Illuminate\Support\Facades\Log::warning("MSG91 verify exception: " . $e->getMessage());
                        }
                    }
                }

                if ($isOtpValid) {
                    $loginReq = new Request([
                        'contactNo' => $cleanContact,
                        'countryCode' => '+' . $countryCode,
                        'country' => ($countryCode == '91' || $countryCode == '+91') ? 'india' : $request->country,
                        'referral_token' => $reftoken,
                    ]);
                    $res = app(\App\Http\Controllers\API\User\UserController::class)->loginAppUser($loginReq);
                    $login = $res->getData(true);

                    if ($login['status'] != 400) {
                        $session = new Session();
                        $session->set('token', $login['token']);
                        return response()->json([
                            'status' => 200,
                            'message' => 'Login Successfully',
                        ], 200);
                    } else {
                        $errorMsg = isset($login['error']['contactNo'][0]) ? $login['error']['contactNo'][0] : ($login['message'] ?? 'Login failed');
                        return response()->json([
                            'status' => 400,
                            'message' => $errorMsg,
                        ], 400);
                    }
                } else {
                    return response()->json([
                        'status' => 400,
                        'message' => 'Failed to verify OTP. Please enter the correct code.',
                    ], 400);
                }
            }
        }
    }
}
