<?php

namespace App\Http\Controllers;

use App\Base\BaseController as Controller;
use Illuminate\Http\Request;

class ProfileUpdateController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->auth;

        $this->setView('Backend/Profile/Edit');
        $this->setMessage('Profile updated successfully!');

        return $this->successResponse($user);
    }
}
