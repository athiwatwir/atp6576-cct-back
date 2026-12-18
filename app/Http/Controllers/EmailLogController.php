<?php

namespace App\Http\Controllers;

use App\Enums\EmailLogStatus;
use App\Enums\MailAudience;
use App\Models\EmailLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailLogController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();
        $status = $request->string('status')->trim()->toString();
        $audience = $request->string('audience')->trim()->toString();

        $logs = EmailLog::query()
            ->with('user:id,name,email')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('to_email', 'like', "%{$search}%")
                        ->orWhere('to_name', 'like', "%{$search}%")
                        ->orWhere('subject', 'like', "%{$search}%")
                        ->orWhere('view', 'like', "%{$search}%")
                        ->orWhere('error', 'like', "%{$search}%");
                });
            })
            ->when(
                $status !== '' && EmailLogStatus::tryFrom($status),
                fn ($query) => $query->where('status', $status),
            )
            ->when(
                $audience !== '' && MailAudience::tryFrom($audience),
                fn ($query) => $query->where('audience', $audience),
            )
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('pages.email-logs.index', [
            'title' => 'Email Log',
            'logs' => $logs,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'audience' => $audience,
            ],
            'statuses' => EmailLogStatus::cases(),
            'audiences' => MailAudience::cases(),
        ]);
    }

    public function show(EmailLog $emailLog): View
    {
        $emailLog->load('user:id,name,email');

        return view('pages.email-logs.show', [
            'title' => 'รายละเอียดอีเมล #'.$emailLog->id,
            'log' => $emailLog,
        ]);
    }
}
