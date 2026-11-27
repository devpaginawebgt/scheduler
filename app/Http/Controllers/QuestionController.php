<?php

namespace App\Http\Controllers;

use App\Models\Question;
use Illuminate\View\View;

class QuestionController extends Controller
{
    public function index(): View
    {
        $questions = Question::latest()->get();

        return view('questions.index', compact('questions'));
    }
}
