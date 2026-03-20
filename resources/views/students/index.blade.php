    <!DOCTYPE html>
    <html>
    <head>
        <title>Students List</title>

    </head>
    <body>
        <h2>Student List </h2>
        @if(session('success'))
            <p style="color:green ">{{session('success')}}</p>
        @endif  

        <a href="{{route('students.create') }}">ADD Student </a>
        <br><br>

        <table border="1" cellpadding="10">
        <tr>
        <th>ID</th>
        <th>Name</th>
        <th>Email</th>
        <th>Course</th>
        <th>Image</th>
        <th>Action</th>
        </tr>

        @foreach($students as $student)

        <tr>
        <td>{{$student->id}}</td>
        <td>{{$student->name}}</td>
        <td>{{$student->email}}</td>
        <td>{{$student->course}}</td>
        <td>
            @if($student->image)
                <img src="{{ asset('storage/'.$student->image) }}" width="80">
            @endif
        </td>
            
        <td>
            <a href="{{ route('students.show',$student->id) }}">View</a>
            <a href="{{ route('students.edit',$student->id) }}">Edit</a>
           <form action="{{ route('students.destroy', $student->id)}}" method="POST" style="display:inline;"> <!-- yaha students.destroy se controller ka destroy function call hoga-->
                @csrf
                @method('DELETE')
                <button type="submit">Delete</button>
           
            </form>
        
        </td>
        </tr>
        
            @endforeach 
        </table>


    </body>
    </html>
