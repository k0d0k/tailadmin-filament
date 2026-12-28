<?php

namespace App\Modules\Example\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class ExampleController extends Controller
{
    public function __invoke(): View
    {
        return view('example::index');
    }
}
