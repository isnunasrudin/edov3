<?php

namespace App\Http\Controllers;

use App\Models\LetterTemplate;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LetterTemplateController extends Controller
{
    /**
     * Template admin dan template privat milik akun.
     */
    public function index(Request $request): Response
    {
        $userId = $request->user()->getKey();

        $templates = LetterTemplate::query()
            ->active()
            ->where(function ($query) use ($userId): void {
                $query->where('scope', 'ADMIN')
                    ->orWhere(function ($private) use ($userId): void {
                        $private->where('scope', 'PRIVATE')->where('owner_user_id', $userId);
                    });
            })
            ->with('indexCode:id,code,scope,category,name')
            ->orderBy('scope')
            ->orderBy('name')
            ->get()
            ->map(fn (LetterTemplate $template): array => [
                'id' => $template->getKey(),
                'name' => $template->name,
                'scope' => $template->scope,
                'is_owner' => $template->owner_user_id === $userId,
                'index_code' => $template->indexCode?->only(['id', 'code', 'scope', 'category', 'name']),
                'updated_at' => $template->updated_at?->toIso8601String(),
            ]);

        return Inertia::render('Dashboard/TemplateSurat', [
            'templates' => $templates,
        ]);
    }
}
