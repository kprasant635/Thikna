<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(
        protected OtpService $otpService
    ) {}

    /**
     * Show the login form.
     */
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('pages.login');
    }

    /**
     * Send a login OTP to a registered phone number via AJAX.
     */
    public function sendOtp(Request $request): JsonResponse
    {
        $request->validate([
            'phone' => ['required', 'string', 'regex:/^[0-9]{10}$/'],
        ], [
            'phone.required' => 'Please enter your mobile number.',
            'phone.regex' => 'Mobile number must be exactly 10 digits.',
        ]);

        $phone = $this->otpService->normalizePhone($request->phone);

        if (! User::where('phone', $phone)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'No account found with this mobile number. Please register first.',
            ], 404);
        }

        try {
            return response()->json($this->otpService->sendOtp($phone, $request->ip(), $request->userAgent()));
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Failed to send OTP due to a server error. Please try again later.',
            ], 500);
        }
    }

    /**
     * Process login submission after verifying the phone number's OTP.
     */
    public function login(Request $request): RedirectResponse|JsonResponse
    {
        $request->validate([
            'phone' => ['required', 'string', 'regex:/^[0-9]{10}$/'],
            'otp' => ['required', 'string', 'regex:/^[0-9]{6}$/'],
        ], [
            'phone.required' => 'Please enter your mobile number.',
            'phone.regex' => 'Mobile number must be exactly 10 digits.',
            'otp.required' => 'Please enter the 6-digit OTP.',
            'otp.regex' => 'OTP must be exactly 6 digits.',
        ]);

        $phone = $this->otpService->normalizePhone($request->phone);
        $user = User::where('phone', $phone)->first();

        if (! $user) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No account found with this mobile number. Please register first.',
                ], 404);
            }

            return back()->withInput()->withErrors(['phone' => 'No account found with this mobile number. Please register first.']);
        }

        $this->otpService->verifyOtp($phone, $request->otp);
        $this->otpService->markAsConsumed($phone);

        // Log the user in
        Auth::login($user);
        $request->session()->regenerate();

        $redirectUrl = $request->session()->pull('url.intended', route('dashboard'));

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Welcome back to SKOP-X!',
                'redirect_url' => $redirectUrl,
            ]);
        }

        return redirect()->to($redirectUrl)->with('success', 'Welcome back to SKOP-X!');
    }
}
