<?php

namespace App\Http\Controllers;

use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class StudentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
       $students= Student::latest()->get(); // which means select * from student table order by create_at DESC;
        return view('students.index',compact('students')); // view->route ,student.index ->route ,
         //compact ->students variable ko array banane k liye 

    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('students.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:students,email',
            'course' => 'required|string|max:255',
            'image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048'
        ]);

        $imagepath= $request->hasFile('image') ? $request->file('image')->store('students','public') 
                    : null ;  // store('folder_name', 'disk_name')

        Student::create([
            'name' => $request->name,
            'email' => $request->email,
            'course' => $request->course,
            'image' => $imagepath,

        ]);
        return redirect()->route('students.index')->with('success','Student created succesfully ');
    }

    /**
     * Display the specified resource.
     */
    public function show(Student $student)
    {
        // $student=Student::findOrFail($id); // here Student is model class 
        return view('students.show',compact('student'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Student $student)
    {
        return view('students.edit',compact('student'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Student $student)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:students,email,' . $student->id,
            'course' => 'required|string|max:255',
            'image' => 'nullable|image|mimes:jpg,png,jpeg|max:2048'
        ]);

        $imagepath = $student->image;
        if($request->hasFile('image')) {
            if($student->image && Storage::disk('public')->exists($student->image)) {
                Storage::disk('public')->delete($student->image); // here students is variable 
            }
            $imagepath=$request->file('image')->store('students','public'); // here students is folder 
        }
        $student->update([ // this update method is not above update() method
                            // this is similar to this UPDATE students
                                // SET name=?, email=?, course=?, image=?
                                // WHERE id = ?
            'name' =>$request->name,
            'email' =>$request->email,
            'course' => $request->course,
            'image' => $imagepath,

        ]);
        return redirect()->route('students.index')->with('success','student Updated Successfully');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Student $student)
    {
        if($student->image && Storage::disk('public')->exists($student->image)) {
            Storage::disk('public')->delete($student->image);
        }
        $student->delete();
        return redirect()->route('students.index')->with('success','Student Deleted Successfully');
        // here with()-> means it created sessions internally like this
        // session()->flash('success','Student Deleted Successfully');
        // so laravel stores temporary sessions variable named success.
    }

    
}
