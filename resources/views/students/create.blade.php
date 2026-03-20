<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Student</title>
</head>
<body>
    <h2>Add Student </h2>

    <a href="{{route('students.index')}}">Back</a>
    @if($errors->any())
    <ul style='color:red'>
        @foreach($errors->all() as $error)
        <li>{{$error}}</li>

        @endforeach
    
    </ul>
    @endif

    <form action="{{route('students.store')}}" method="POST" enctype="multipart/form-data">
        @csrf
        <br>
        Name <br>
        <input type="text" name="name"> <br> <br>
        Email <br>
        <input type="email" name="email"> <br><br>
        Coures <br>
        <input type="text" name="course"> <br><br>
        Image <br>
        <input type="file" name="image"> <br><br>

        <button type="submit">Save</button>
    </form>
</body>
</html>