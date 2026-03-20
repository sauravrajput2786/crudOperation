<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Models\Student;


class AuthController extends Controller
{
    // AuthController controller handles only login / logut for api

    // login() function returns token
    public function login(Request $request) { // here Request is the laravel wrapper class object which convert
        
        // validate the incoming data 
       // dd("saurav");
        $request->validate([     // all incoming data from the client(json) to a array and store
                                 // in the $request variable
            'email' => 'required|email|',
            'password' => 'required',
        ]) ;    
        
        // match the data for login 
        $student =Student::where('email',$request->email)->first();
        // this will fetch the all data of email match user 
        // later we will use the fetched password for checking the password

        // if data not match with db or wrong crendential
        if(! $student || !Hash::check($request->password,$student->password)){
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid email and password check it .',
                ],401); // 401 is code for unauthorization 
        }

        // Delete Old Tokens 
        $student->tokens()->delete();

        // Generate Fresh tokens for logged in user
        $token= $student->createToken('api-token')->plainTextToken; // api-token is a token name 
        // plain text means it convert the token in plain text format 
        //this createToken() function store the generated token in the personal_token_access_table with their name

        // return token for the user so that they could use it for the futher operation 
        return response()->json([
            'success' => true,
            'message' => 'Login Successfully',
            'token' => $token,
            'user' => [
                'id' => $student->id,
                'name' => $student->name,
                'email' => $student->email,
                'role' => $student->role,
                'is_admin' => $student->isAdmin(),

            ],
        ]);

    
    }
    // Registration = create Account + return Token 
        public function register(Request $request) {
            // Request -> laravel's wrapper class object which stores the incoming data from the
            // client side to the $request variable 

            // validate the data first 
           // dd("saurav");
            $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|email|unique:students,email',
                'password' => 'required|min:6|confirmed',
                'course' => 'required|string|max:255',

            ]);

            $student = Student::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => $request->password,
                'course' => $request->course,
                'role' => 'user',
                'status' => 'active',
            ]);

            // create token for user 
            $token = $student->createToken('api-token')->plainTextToken;

            // return token to the user and client for the further activity verification uses
            return response()->json([
                'success' => true,
                'message' => 'Registration Successfully Done' ,
                'token' => $token,
                'user' => [
                    'id' => $student->id,
                    'name'=> $student->name,
                    'email' => $student->email,
                ],
            ],201);
        }

        // Logout logic => destroy the token 
        public function logout(Request $request) {
            $request->user()->currentAccessToken()->delete();

            return response()->json([
                'sucess' => true,
                'message' => 'Logged out Successfully',
            ]);
        }
}
