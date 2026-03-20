<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Student;
use App\Http\Resources\StudentResource;
use App\Http\Requests\Api\StoreStudentRequest;
use App\Http\Requests\Api\UpdateStudentRequest;

class StudentController extends Controller
{
    // get api/students
    public function index(Request $request) {
        // ── GET /api/students 
        $query = Student::select('id','name','email','course','role','status','created_at')->orderBy('id','desc');

        // for search filter query
        if($request->filled('search')) {
            $search=$request->search;  //$q query builder instance used for further action of same query
            $query->where(function ($q) use ($search) {
                $q->where('name','like',"%{$search}%")
                ->orWhere('email','like',"%{$search}%")
                ->orWhere('course','like',"%{$search}%");
            });
        }

        // Role filter 
        if($request->filled('role')) {
            $role=$request->role;
            $query->where('role',$request->role);
        }
        
        // status filete 
        if($request->filled('status')) {
            $query->where('status',$request->status);
        }

        // cursor paginationtion is best for api's
        $perPage= min($request->integer('per_page',15),100) ;// 100 is limit of min ,15 is bydefault value of get()
        //min(a,b) min method is used to set the limit if a=99 so a will be consider
        // if a>b so b is consider b is max limit
        // here get('per_page',15) means if user send a post api request with per_page=25 so 
        // value=25 if he does not send anything it will take by default value=15 

        // again extend query :-
        $students= $query->cursorPaginate($perPage);

        return StudentResource::collection($students); //collection() => here collection 
        // collection() => means StudntResource can take multiple records at the same time and it iterates the loop on the whole data

    }

    // GET /api/students/{students}
    public function show(Student $student) {
        //Route::get('/students/{student}', [StudentController::class, 'show']);-->
        ///api/students/5 --->
        // What Laravel Does Automatically
        //Instead of you writing:
        //$id = $request->id;
        //$student = Student::find($id);

        // at the it return the whole json data to the Resource/StudentResource
        return response()->json([
            'success' => true,
            'data' => new StudentResource($student),// particular student k data k liye instance 
            // banana padega but whole students data k liye StudentResource::collecton($student);
        ]);

    }

    // for storing the student using api
    // Post api/students
    public function store(StoreStudentRequest $request) {
        // insert the data to DB ($request)
       $student= Student::create($request->validated());
        return response()->json([
            'success' => true,
            'message' => 'Student Created Successfully',
            'data' => new StudentResource($student), 
        ],201); // process is done jo kaam the ho chuka h specially
                // return after create process has been done.
    }

    // for Update student Request
    // PUT api/students/{studen} :-

    // but update k liye data db se fetch bhi karna hoga to Model use hoge or update kar rhe h toh 
    // UpdateStudentRequest se data valid hoke request aayegii

    public function update(UpdateStudentRequest $request, Student $student) {
        // show() + store() 

        // this is an array 
       $data= $request->validated();

       if(empty($data['password'])) {
         unset($data['password']);
       }

       // update data using Eloquent update method($data) which takes only one paramete
       $student->update($data);

       return response()->json([
        'success' => true,
        'message' => 'Student Updated Successfully',
        'data' => new StudentResource($student),
       ]);
    }

    
}
