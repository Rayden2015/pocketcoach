<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;

class LearnCatalogController extends Controller
{
    public function index(Tenant $tenant): RedirectResponse
    {
        return redirect()->route('learn.dashboard', $tenant)->withFragment('courses-to-enroll');
    }
}
