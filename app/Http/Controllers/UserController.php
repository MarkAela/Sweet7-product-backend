<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request)
    {
        // Check admin access
        if ($request->user()->role !== 'admin') {
            return response()->json([
                'message' => 'Unauthorized. Admin access required.'
            ], 403);
        }

        // Retrieve registered customers
        $customers = User::select(
            'id',
            'name',
            'email',
            'role',
            'created_at'
        )
        ->where('role', 'user')
        ->latest()
        ->get();

        return response()->json([
            'message' => 'Customers retrieved successfully.',
            'data' => $customers
        ]);
    }
}
