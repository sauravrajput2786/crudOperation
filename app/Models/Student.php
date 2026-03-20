<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\softDeletes;
use Illuminate\Foundation\Auth\User as Authenticable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens; // import laravel hasapi-tokens functinality 

class Student extends Authenticable
{   
    use HasFactory ,Notifiable,softDeletes ,HasApiTokens; // these are the traits use these
    // for enables these functionality in your code 
    protected $fillable=[
        'name', 'email','course','image','role','status','password',
    ];

    protected $hidden=[
        'password','remember_token' ,
    ];

    // cast the latest delte_at
    protected $cast = [
        'password' => 'hashed',
        'delete_at' => 'datetime',
    ];

    protected function casts() : array
        {
            return [
                'password' => 'hashed' ,
            ];
        }
    public function isAdmin(): bool 
    {
        return $this->role ==='admin';
    }
    public function isUser(): bool
    {
        return $this->role ==='user';
    }
}
