<?php

declare(strict_types=1);

namespace App\Http\Controllers\Pengirim;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('pengirim.home');
    }
}
