<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Student</title>
</head>
<body>
    <h2>View Student </h2>
    <a href="{{route('students.index')}}">Back</a>
    <br><br>

    ID : {{$student->id}} <br><br>
    Name : {{$student->name}} <br> <br> 
    Email : {{$student->email}} <br><br>
    Course :{{$student->course}} <br><br>
    Image : @if($student->image)
            <img src="{{asset('storage/'.$student->image)}}" width="100">
            @endif <br>
</body>
</html>