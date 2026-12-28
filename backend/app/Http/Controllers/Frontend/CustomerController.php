<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\CustomerRegisterRequest;
use App\Mail\UserForgotPassword;
use App\Models\Order;
use App\Models\OrderDetails;
use App\Models\User;
use Exception;
use Illuminate\Http\Request;
use Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;

class CustomerController extends Controller
{
    public function registerForm()
    {
        return view('frontend.customer.register');
    }

    public function register(CustomerRegisterRequest $request)
    {
        try{
            // if($request->file('avatar')){
            //     $avatar = time().'.'. $request->avatar->extension();
            //     $request->avatar->move(public_path('avatar'), $avatar);
            // }
            $customer = new User();
            // $customer->first_name = $request->first_name;
            // $customer->last_name = $request->last_name;
            $customer->name = $request->name;
            $customer->email = $request->email;
            $customer->address = $request->address;
            // $customer->phone = $request->phone;
            $customer->password = bcrypt($request->password);
            // $customer->avatar = url('avatar/'.$avatar);
            $customer->save();
            return redirect('/customer/login-form')->with('success', 'Your registration has been successfully done. You can login now.');
        }catch(Exception $exception){
            return redirect()->back()->with('error', $exception->getMessage());
        }
    }

    public function loginForm()
    {
        return view('frontend.customer.login');
    }

    public function login(Request $request)
    {
        $this->validate($request, [
            'email'   => 'required|email',
            'password' => 'required|min:8'
        ]);

        if (Auth::guard('web')->attempt(['email' => $request->email, 'password' => $request->password])) {

            // return redirect()->intended('/checkout');
            return redirect()->intended('/');
        }
        return redirect()->back()->with('error', 'Email or password dose not match. Please try again.');
    }

    public function dashboard()
    {
        if(auth('web')->check()){
            $orderProducts = Order::with('user', 'orderDetails')->where('user_id', auth('web')->user()->id)->get();
            return view('frontend.customer.dashboard', compact('orderProducts'));
        }else{
            return redirect()->intended('/customer/login-form');
        }


    }

    public function userProfile(){
        $customer = User::find(auth()->user()->id);
        return view('frontend.customer.profile-setting' , compact('customer'));
    }

    public function userProfileUpadet(Request $request){

        $profileUdate = User::where('id', auth()->user()->id)->first();

        if($request->hasFile('avatar')){
            if($profileUdate->avatar && file_exists('avatar/'.$profileUdate->avatar)){
                unlink('avatar/'.$profileUdate->avatar);
            }
            $image = $request->file('avatar');
            $fileName = date('YmdHi').'.'.$image->getClientOriginalExtension();
            $image->move('avatar', $fileName);
            $profileUdate->avatar = url('avatar/'.$fileName);
            $profileUdate->save();
        }

        $profileUdate->first_name = $request->first_name;

        $profileUdate->last_name = $request->last_name;

        $profileUdate->phone = $request->phone;
        $profileUdate->save();
        return redirect()->back()->with("success", "Profile has been updated");
    }

    public function passwordUpdate(Request $request)
    {
        //dd(auth()->user()->password);
        $this->validate($request,[
            'old_password' => 'required',
            'password' => 'required|min:8|confirmed'
        ]);

        $hashedPassword = Auth::user()->password;
        //dd($hashedPassword);
        if (\Hash::check($request->old_password , $hashedPassword )) {

            if (!\Hash::check($request->password , $hashedPassword)) {

                $users = User::find(Auth::user()->id);
                $users->password = bcrypt($request->password);
                User::where( 'id' , Auth::user()->id)->update( array( 'password' =>  $users->password));

                session()->flash('success','password updated successfully');
                return redirect()->back();
            }

            else{
                session()->flash('error','new password can not be the old password!');
                return redirect()->back();
            }

        }

        else{
            session()->flash('error','old password doesnt matched ');
            return redirect()->back();
        }

    }

    public function passwordForgotForm()
    {
        return view('frontend.customer.forgot');
    }

    public function passwordForgot(Request $request)
    {
        $this->validate($request, [
            'email' => 'required|email'
        ]);

        $user = User::where('email', $request->email)->first();
        if ($user) {
            $token = Password::broker('users')->createToken($user);
            Mail::to($user->email)->send(new UserForgotPassword($user, $token));
        }

        return redirect()->back()->withSuccess(
            'If that email is registered, a password reset link has been sent.'
        );
    }

    public function passwordResetForm(Request $request, $token)
    {
        return view('frontend.customer.password-reset-form', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    public function newPasswordUpdate(Request $request)
    {
        $this->validate($request, [
            'token' => 'required|string',
            'email' => 'required|email',
            'password' => 'required|confirmed|min:8|max:72',
        ]);

        $status = Password::broker('users')->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, $password) {
                $user->password = Hash::make($password);
                $user->save();
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors(['email' => __($status)])->withInput();
        }

        return redirect()->route('customer.login.form')->withSuccess('Your password has been updated.');
    }

}
