<?php

namespace App\Http\Controllers;

use App\Models\Question;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QuestionController extends Controller
{
    public function index(): View
    {
        $questions = Question::latest()->get();

        return view('questions.index', compact('questions'));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'max:500'],
            'answer' => ['required', 'string', 'max:5000'],
        ]);

        Question::create($data);

        return response()->json(['ok' => true], 201);
    }

    public function update(Request $request, Question $question): JsonResponse
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'max:500'],
            'answer' => ['required', 'string', 'max:5000'],
        ]);

        $question->update($data);

        return response()->json(['ok' => true]);
    }

    public function destroy(Question $question): JsonResponse
    {
        $question->delete();

        return response()->json(['ok' => true]);
    }
}
