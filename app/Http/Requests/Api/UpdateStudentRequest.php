<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateStudentRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {   
        $studetn=new FormRequest();
        $studentId = $this->route('student')?->id;

        return [
            //'password' => 'preg_match_all('/[A-Za-z]/',$studetn->password)',
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:students,email,' . $studentId,
            'course'   => 'required|string|max:255',
            'role'     => 'required|in:admin,user',
            'status'   => 'required|in:active,inactive',
            //'password' => 'nullable|string|min:6|confirmed',

            // also do this thing using customapiRule class 
            'password' => [
                'required',
                // 'min:8',
                // 'confirmed',
                // Your custom validation logic here
                // here $attribute , $value ,$fail is given by the laravel we dont use anyothers
                // $attribute = name,email,password ||
                function (string $attribute, mixed $value, $fail) {
                    // Example: Password cannot contain the word 'student'
                    if (str_contains(strtolower($value), 'student')) {
                        $fail("The {$attribute} cannot contain the word 'student'.");
                    }

                    // Example: Must contain at least one uppercase letter
                    if (!preg_match('/[A-Z]/', $value)) {
                        $fail("Abeyyy {$attribute}  to sahi se dal beyy chutiye bada letter dal naaa");
                    }
                },
            ],
        ];
    }


    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422)
        );
    }

    // this is the override method 
    // jo ki FormRequest class ka in built method h or vo class hum yaha use kar rhe h
    // jab bhi koi validation me custom messages show karane ho toh ye method or override karke kara sakte h 
    // bina is function ko call kare bhi messages show ho jayenge kyunkii validation fail pe FormRequest
    // class me custom messages() function call hota h agar vo nhi h toh by default validation
    // messages show hote h 
    public function messages()
    {
        return [
            'password.required' => 'A password is required, please provide one.',
            'body.required' => 'The post content cannot be empty.',
            'email.required' => 'A user with this email address already exists in our system.',
        ];
    }
}