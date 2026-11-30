<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Resources\Student\StudentResource;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    public function me(Request $request): StudentResource
    {
        return new StudentResource($request->user()->load('trustedAdults'));
    }
}
