<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Student</title>
</head>
<body>
    <h2>Edit Student</h2>
    <a href="{{route('students.index')}}">Back</a>

    <form action="{{route('students.update',$student->id)}}" method="POST" enctype='multipart/form-data'>
        @csrf
        @method('PUT')
        <br>
        Name <br>
        <input type="text" name="name" value="{{$student->name}}"> <br><br>
        Email <br>
        <input type="email" name="email" value="{{$student->email}}"> <br> <br>
        Course <br>
        <input type="text" name="course" value="{{$student->course}}"> <br><br>
        @if($student->image)
            <img src="{{asset('storage/'.$student->image)}}" width="100"><br><br>
        @endif 
        Image <br>
        <input type="file" name="image" > <br> <br>
        <button type="submit">Update</button>

    
    </form>
</body>
</html>