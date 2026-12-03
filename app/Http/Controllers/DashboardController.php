<?php

namespace App\Http\Controllers;

use App\Jobs\RefreshBelowStockProducts;
use Illuminate\Http\Request;


use \App\Models\ActivityLog;
use \App\Models\Album;
use \App\Models\Article;
use \App\Models\Page;
use \App\Models\User;


use Auth;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
    	if(Auth::user()->role_id == '6'){
    		Auth::logout();
    		return back()->with('error','Restricted access');
    	}

        $logs = ActivityLog::with('admin:id,firstname,lastname')
            ->where('log_by', auth()->id())
            ->latest('id')
            ->paginate(15);

        // Calculate dashboard metrics once instead of repeatedly from Blade.
        $pages = Page::withTrashed()->selectRaw(
            "COUNT(*) as total,
            SUM(CASE WHEN deleted_at IS NULL THEN 1 ELSE 0 END) as active,
            SUM(CASE WHEN deleted_at IS NULL AND status = 'PUBLISHED' THEN 1 ELSE 0 END) as published,
            SUM(CASE WHEN deleted_at IS NULL AND status = 'PRIVATE' THEN 1 ELSE 0 END) as private,
            SUM(CASE WHEN deleted_at IS NOT NULL THEN 1 ELSE 0 END) as deleted"
        )->first();

        $albums = Album::withTrashed()->where('type', 'sub_banner')->selectRaw(
            "SUM(CASE WHEN deleted_at IS NULL THEN 1 ELSE 0 END) as active,
            SUM(CASE WHEN deleted_at IS NOT NULL THEN 1 ELSE 0 END) as deleted"
        )->first();

        $articles = Article::withTrashed()->selectRaw(
            "COUNT(*) as total,
            SUM(CASE WHEN deleted_at IS NULL AND status = 'Published' THEN 1 ELSE 0 END) as published,
            SUM(CASE WHEN deleted_at IS NULL AND status = 'Private' THEN 1 ELSE 0 END) as private,
            SUM(CASE WHEN deleted_at IS NOT NULL THEN 1 ELSE 0 END) as deleted"
        )->first();

        $users = User::withTrashed()->selectRaw(
            "SUM(CASE WHEN deleted_at IS NULL AND role_id <> 6 AND is_active = 1 THEN 1 ELSE 0 END) as active,
            SUM(CASE WHEN deleted_at IS NOT NULL AND role_id <> 6 THEN 1 ELSE 0 END) as inactive"
        )->first();

        return view('admin.dashboard.index', compact('logs', 'pages', 'albums', 'articles', 'users'));
    }
}
