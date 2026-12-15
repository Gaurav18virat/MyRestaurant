<?php

namespace App\Http\Controllers\Owner;

use App\Models\Announcement;
use Illuminate\Http\Request;

class AnnouncementController extends OwnerController
{
    public function index()
    {
        return view('owner.announcements', ['announcements' => $this->restaurant()->announcements()->latest()->paginate(15)]);
    }

    public function store(Request $request)
    {
        $this->restaurant()->announcements()->create($this->validated($request));

        return back()->with('success', 'Announcement published.');
    }

    public function update(Request $request, Announcement $announcement)
    {
        $announcement->update($this->validated($request));

        return back()->with('success', 'Announcement updated.');
    }

    public function destroy(Announcement $announcement)
    {
        $announcement->delete();

        return back()->with('success', 'Announcement deleted.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:2000'],
        ]) + ['is_active' => $request->boolean('is_active')];
    }
}
