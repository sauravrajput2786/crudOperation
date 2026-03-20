<?php

namespace App\Http\Controllers;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin() {
        if(Auth::check()) {
            return $this->redirectByRole(); ////Ye controller ka custom function hai.
                                             //Laravel ka built-in function nahi hai.
        }
        return view('auth.login');
    }

    // Login form submit 
    public function login(Request $request) {
        // Laravel me Request $request ka matlab hai HTTP request object jo
        // browser se aayi hui sari information ko represent karta hai.
        // form input , cookies url parameters , headers , files 
        // Laravel in Sabko Request object me store karta h jo browser se aaii hoti h
        
        // jo data aaya h uspe validation lagao
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        // credential check 
        $credential = $request->only('email','password');
        $remember=$request->boolean('remember');
        // Use case: It is used in a login system for the “Remember Me” feature.
        // agar user login karne k bas browser close bhi karde phir aake  khole 
        //to use login hi milega is remember vale variable se 

        if(Auth::attempt($credential,$remember)) {
            $request->session()->regenerate(); // security k liye 
            return $this->redirectByRole();
        }

        // wrong credential 
        return back()->withInput($request->only('email'))->withErrors(['email'=>'check your email and password might be it is wrong']);
        // back() → Redirects the user to the previous page.
        //withInput($request->only('email')) → Keeps the entered email in the form.
        //withErrors([...]) → Sends an error message to the view.
    }

    // Logout Function 
    public function logout(Request $request) {
        Auth::logout(); // Logs the user out of the system.
        $request->session()->invalidate(); // Destroys the current session so all session data is removed.
        $request->session()->regenerateToken(); // CSRF Token refresh 
        return redirect()->route('login')->with('success','Succesfully logged out');
    }
    
    // role k hisab se redirect  ho jaye
    public function redirectByRole() {
        if(Auth::user()->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }
        return redirect()->route('students.index');
    }

    public function showRegistration(){
        if(Auth::check()) {
            return $this->redirectByRole();
        }
        return view('auth.registration');
    }

    public function registration(Request $request) {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:students ,email',
            'course' => 'required|string|max:255',
            'password' => 'required|string|min:6|confirmed',
            'image' => 'nullable|image|mimes:jpg,png,jpeg|max:2048'
        ]);
        $imagepath= $request->hasFile('image') ? $request->file('image')->store('students','public'):null; 
        // students is a db table and public is a folder where image going to store

        $student=Student::create([
            'name' => $request->name,
            'email' => $request->email,
            'course' => $request->course,
            'password' => $request->password,
            'image' => $imagepath,
            'role' => 'user',
            'status' => 'active',

        ]);
        // Auto login after registration no need of login manuallly 
        Auth::login('$student');

        return redirect()->route('user.dashboard')->with('success','Welcome'
        .$student->name.'Your Profile has been Successfully built');
    }
}
