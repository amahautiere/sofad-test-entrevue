<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEventRequest;
use App\Http\Requests\UpdateEventRequest;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class EventController
{
    // GET /events?start=YYYY-MM-DD&end=YYYY-MM-DD
    public function index(Request $request)
    {
        $start = $request->query('start');
        $end = $request->query('end');

        $query = Event::query();

        if ($start) {
            $query->where(function ($q) use ($start) {
                $q->whereDate('start_at', '>=', $start)
                  ->orWhereDate('end_at', '>=', $start)
                  ->orWhereNull('end_at');
            });
        }

        if ($end) {
            $query->where(function ($q) use ($end) {
                $q->whereDate('start_at', '<=', $end)
                  ->orWhereDate('end_at', '<=', $end)
                  ->orWhereNull('end_at');
            });
        }

        $events = $query->orderBy('start_at')->get();

        return response()->json($events);
    }

    // POST /events
    public function store(StoreEventRequest $request)
    {
        $data = $request->validated();
        $event = Event::create($data);

        return response()->json($event, 201);
    }

    // PUT /events/{event}
    public function update(UpdateEventRequest $request, Event $event)
    {
        $event->update($request->validated());
        return response()->json($event);
    }

    // DELETE /events/{event}
    public function destroy(Request $request, Event $event)
    {
        $event->delete();
        return response()->noContent();
    }
}
